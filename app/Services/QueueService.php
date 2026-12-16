<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use App\Notifications\ConsultationResult;
use App\Notifications\QueueMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QueueService
{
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
                'note' => $overrideReason,
            ]);
        });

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
            $next?->update(['status' => 'in_consultation']);

            return $next;
        });

        $this->sendAlerts($doctor);

        return $next;
    }

    /** Email patients who are close to their turn. Each alert is sent once. */
    public function sendAlerts(Doctor $doctor): void
    {
        $today = $doctor->appointments()->with('patient', 'doctor')->whereDate('date', today());
        $serving = (clone $today)->where('status', 'in_consultation')->count();
        $waiting = (clone $today)->whereIn('status', Appointment::WAITING)->orderBy('number')->get();

        foreach ($waiting->values() as $index => $a) {
            $ahead = $index + $serving;

            if ($index === 0 && ! $a->next_alerted_at) {
                $a->patient->notify(new QueueMessage("You're next", "Queue number {$a->code()}: please be ready."));
                $a->update(['next_alerted_at' => now(), 'alerted_at' => $a->alerted_at ?? now()]);
            } elseif ($ahead <= config('mediora.alert_threshold') && ! $a->alerted_at) {
                $a->patient->notify(new QueueMessage('Your turn is near', "Queue number {$a->code()}: {$ahead} patients ahead of you."));
                $a->update(['alerted_at' => now()]);
            }
        }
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
