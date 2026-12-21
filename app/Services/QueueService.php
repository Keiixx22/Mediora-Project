<?php

namespace App\Services;

use App\Jobs\SendWhatsAppAlert;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use App\Notifications\ConsultationResult;
use App\Notifications\QueueMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QueueService
{
    /** Calculate the same queue snapshot for the initial page and live updates. */
    public function positions(Collection $appointments): Collection
    {
        if ($appointments->isEmpty()) {
            return collect();
        }

        // Each ticket counts earlier waiting patients plus the current consultation.
        $counts = DB::table('appointments as ticket')
            ->join('appointments as other', 'other.doctor_id', '=', 'ticket.doctor_id')
            ->whereIn('ticket.id', $appointments->pluck('id'))
            ->whereRaw('DATE(other.date) = DATE(ticket.date)')
            ->where(fn ($q) => $q->where('other.status', 'in_consultation')
                ->orWhere(fn ($w) => $w->whereIn('other.status', Appointment::WAITING)
                    ->whereColumn('other.number', '<', 'ticket.number')))
            ->groupBy('ticket.id')
            ->selectRaw('ticket.id, COUNT(*) as ahead, MAX(CASE WHEN other.status = ? THEN other.number END) as serving', ['in_consultation'])
            ->get()->keyBy('id');

        return $appointments->mapWithKeys(function (Appointment $ticket) use ($counts) {
            $row = $counts->get($ticket->id);
            $ahead = in_array($ticket->status, Appointment::WAITING, true) ? (int) ($row->ahead ?? 0) : 0;

            return [$ticket->id => [
                'status' => $ticket->label(),
                'state' => $ticket->status,
                'serving' => $ticket->date->isToday() && $row?->serving
                    ? $ticket->doctor->queueCode($row->serving) : '-',
                'ahead' => $ahead,
                'wait' => $ahead * $ticket->doctor->minutes_per_patient,
            ]];
        });
    }

    /**
     * Take the next number. The doctor row is locked first, so two requests
     * for the same doctor run one after the other and cannot both take the last slot.
     */
    public function book(Doctor $doctor, User $patient, Carbon $date, bool $walkIn = false, ?string $overrideReason = null, array $intake = []): Appointment
    {
        $appointment = DB::transaction(function () use ($doctor, $patient, $date, $walkIn, $overrideReason, $intake) {
            $doctor = Doctor::lockForUpdate()->findOrFail($doctor->id);
            $sameDay = $doctor->appointments()->whereDate('date', $date);

            if ((clone $sameDay)->where('patient_id', $patient->id)->where('status', '!=', 'cancelled')->exists()) {
                $this->fail('This patient already has a booking with this doctor on that date.');
            }

            if (! $overrideReason) {
                if (! $doctor->worksOn($date)) {
                    $this->fail('The doctor is not available on that date.');
                }
                if ($doctor->isFull($date)) {
                    $this->fail('That day is now full. Please confirm the next available date.');
                }
            }

            return $doctor->appointments()->create($intake + [
                'patient_id' => $patient->id,
                'date' => $date->toDateString(),
                'number' => (int) (clone $sameDay)->max('number') + 1,
                'status' => $walkIn ? 'checked_in' : 'booked',
                'payment_status' => 'paid',
                'fee' => $doctor->fee,
                'walk_in' => $walkIn,
                'checked_in_at' => $walkIn && $date->isToday() ? now() : null,
                'note' => $overrideReason,
            ]);
        });

        SendWhatsAppAlert::enqueue($appointment, 'confirmed');
        $patient->notify(new QueueMessage('Booking confirmed',
            "Your queue number is {$appointment->code()} on {$appointment->date->format('d M Y')}."));
        $this->sendAlerts($appointment->doctor);

        return $appointment;
    }

    public function cancel(Appointment $appointment): void
    {
        $appointment->update([
            'status' => 'cancelled',
            'payment_status' => $appointment->payment_status === 'paid' ? 'refunded' : $appointment->payment_status,
        ]);
        SendWhatsAppAlert::enqueue($appointment, 'cancelled');
        $appointment->patient->notify(new QueueMessage('Booking cancelled', "Queue number {$appointment->code()} was cancelled."));
        $this->sendAlerts($appointment->doctor);
    }

    public function callNext(Doctor $doctor): ?Appointment
    {
        $next = DB::transaction(function () use ($doctor) {
            Doctor::lockForUpdate()->findOrFail($doctor->id);
            $today = $doctor->appointments()->whereDate('date', today());

            if ((clone $today)->where('status', 'in_consultation')->exists()) {
                $this->fail('Mark the current patient as done first.');
            }

            $next = (clone $today)->whereIn('status', Appointment::WAITING)->orderBy('number')->first();
            $next?->update(['status' => 'in_consultation', 'called_at' => now()]);

            return $next;
        });

        if ($next) {
            SendWhatsAppAlert::enqueue($next, 'called');
        }
        $this->sendAlerts($doctor);

        return $next;
    }

    /** Notify patients who are close to their turn. */
    public function sendAlerts(Doctor $doctor): void
    {
        $time = now()->format('H:i');
        if ($time < $doctor->shift_start || $time >= $doctor->shift_end) {
            return;
        }

        $today = $doctor->appointments()->whereDate('date', today());
        $serving = (clone $today)->where('status', 'in_consultation')->count();
        $threshold = config('mediora.alert_threshold');
        $limit = filled(config('mediora.fonnte_token')) ? max($threshold, SendWhatsAppAlert::NEAR_THRESHOLD) : $threshold;
        // The first person always gets the next-up alert, even with a zero threshold.
        $waiting = $today->with('patient')->whereIn('status', Appointment::WAITING)
            ->orderBy('number')->limit(max(1, $limit - $serving + 1))->get();

        foreach ($waiting as $index => $a) {
            $ahead = $index + $serving;

            if ($index === 0 && ! $a->next_alerted_at) {
                if (! Appointment::whereKey($a->id)->whereIn('status', Appointment::WAITING)->whereNull('next_alerted_at')
                    ->update(['next_alerted_at' => now(), 'alerted_at' => $a->alerted_at ?? now()])) {
                    continue;
                }
                SendWhatsAppAlert::enqueue($a, 'next');
                $a->patient->notify(new QueueMessage("You're next", "Queue number {$a->code()}: please be ready."));
            } elseif ($ahead <= $threshold && ! $a->alerted_at
                && Appointment::whereKey($a->id)->whereIn('status', Appointment::WAITING)->whereNull('alerted_at')->update(['alerted_at' => now()])) {
                $a->patient->notify(new QueueMessage('Your turn is near', "Queue number {$a->code()}: {$ahead} patients ahead of you."));
            }

            if ($index > 0 && $ahead <= SendWhatsAppAlert::NEAR_THRESHOLD && $a->whatsapp_phone
                && ! $a->whatsapp_near_at && filled(config('mediora.fonnte_token'))
                && Appointment::whereKey($a->id)->whereIn('status', Appointment::WAITING)->whereNull('whatsapp_near_at')->whereNull('next_alerted_at')
                    ->update(['whatsapp_near_at' => now()])) {
                SendWhatsAppAlert::enqueue($a, 'near');
            }
        }
    }

    /** Check waiting queues when shifts open, even if no one has taken an action yet. */
    public function sendOpenShiftAlerts(): void
    {
        $time = now()->format('H:i');
        Doctor::where('shift_start', '<=', $time)->where('shift_end', '>', $time)
            ->whereHas('appointments', fn ($query) => $query->whereDate('date', today())
                ->whereIn('status', Appointment::WAITING))
            ->each(fn (Doctor $doctor) => $this->sendAlerts($doctor));
    }

    /**
     * Email the consultation result (PDF) to the patient. Does nothing until the visit is completed
     * and the doctor has written a record. Later edits are sent again as an "updated" result.
     */
    public function sendResult(Appointment $appointment): void
    {
        if (! $appointment->resultReady()) {
            return;
        }

        $appointment->patient->notify(new ConsultationResult($appointment, $appointment->result_sent_at !== null));
        $appointment->update(['result_sent_at' => now()]);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['booking' => $message]);
    }
}
