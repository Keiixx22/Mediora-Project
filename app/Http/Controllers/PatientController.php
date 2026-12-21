<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Appointment;
use App\Models\Department;
use App\Models\Doctor;
use App\Services\QueueService;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PatientController
{
    public function landing()
    {
        return view('pages.landing', [
            'departments' => Department::orderBy('name')->get(),
            'doctors' => Doctor::with('user', 'department')->get(),
        ]);
    }

    public function showDoctor(Doctor $doctor)
    {
        $doctor->load('user', 'department');

        return view('pages.doctor-profile', [
            'doctor' => $doctor,
            'nextDate' => $doctor->nextAvailableDate(),
        ]);
    }

    public function confirm(Doctor $doctor)
    {
        return view('pages.book', [
            'doctor' => $doctor,
            'date' => $doctor->nextAvailableDate(),
            'patient' => auth()->user(),
        ]);
    }

    public function book(Request $request, Doctor $doctor, QueueService $queue)
    {
        Phone::normalizeInput($request);

        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d|after_or_equal:today|before:+60 days',
            // Contact details: prefilled from the account, saved back to it below.
            'phone' => ['required', Phone::RULE, Rule::unique('users', 'phone')->ignore($request->user()->id)],
            'address' => 'required|string|max:500',
            'whatsapp' => 'sometimes|boolean',
            // Intake form for the doctor.
            'complaint' => 'required|string|min:5|max:2000',
            'symptom_duration' => 'nullable|string|max:50',
            'medical_history' => 'nullable|string|max:2000',
            'allergies' => 'nullable|string|max:255',
            'current_medications' => 'nullable|string|max:2000',
        ], [
            'phone.regex' => 'Enter a valid Indonesian phone number, e.g. 0812xxxxxxx.',
            'complaint.required' => 'Please describe the symptoms you are feeling.',
        ]);
        $date = Carbon::parse($data['date']);

        if ($date->isToday() && now()->format('H:i') >= $doctor->shift_end) {
            return back()->withErrors(['booking' => 'The shift for today has ended.']);
        }

        // Commit the confirmed contact details before notification workers read them.
        $appointment = DB::transaction(function () use ($queue, $doctor, $request, $data, $date) {
            $patient = $request->user();
            $patient->update(['phone' => $data['phone'], 'address' => $data['address']]);

            return $queue->book($doctor, $patient, $date, intake: [
                'whatsapp_phone' => filled(config('mediora.fonnte_token')) && $request->boolean('whatsapp')
                    ? $data['phone'] : null,
                'complaint' => $data['complaint'],
                'symptom_duration' => $data['symptom_duration'] ?? null,
                'medical_history' => $data['medical_history'] ?? null,
                'allergies' => $data['allergies'] ?? null,
                'current_medications' => $data['current_medications'] ?? null,
            ]);
        });

        return redirect()->route('queue')->with('ok', "Booked. Your number is {$appointment->code()}.");
    }

    public function queue(Request $request, QueueService $queue)
    {
        $all = $request->user()->appointments()->with('doctor.user')
            ->orderByDesc('date')->orderByDesc('id')->get();

        $active = $all->filter(fn ($a) => in_array($a->status, [...Appointment::WAITING, 'in_consultation']) && $a->date->gte(today()))
            ->sortBy('date')->values();

        return view('pages.queue', ['active' => $active, 'history' => $all, 'positions' => $queue->positions($active)]);
    }

    public function status(Request $request, Appointment $appointment, QueueService $queue)
    {
        abort_unless($appointment->patient_id === $request->user()->id, 403);

        return response()->json($queue->positions(collect([$appointment]))->first());
    }

    /** Printable queue ticket as a PDF download. */
    public function ticket(Request $request, Appointment $appointment)
    {
        abort_unless($appointment->patient_id === $request->user()->id, 403);
        abort_if($appointment->status === 'cancelled', 404);

        $appointment->load('patient', 'doctor.user', 'doctor.department');

        return Pdf::loadView('pdf.ticket', ['a' => $appointment])
            ->setPaper('a5', 'portrait')
            ->download("mediora-ticket-{$appointment->code()}.pdf");
    }

    /** Consultation result as a PDF download (same file that is emailed). */
    public function result(Request $request, Appointment $appointment)
    {
        abort_unless($appointment->patient_id === $request->user()->id, 403);
        abort_unless($appointment->resultReady(), 404);

        $appointment->load('patient', 'doctor.user', 'doctor.department');

        return Pdf::loadView('pdf.result', ['a' => $appointment])
            ->setPaper('a4', 'portrait')
            ->download("mediora-result-{$appointment->code()}.pdf");
    }

    public function cancel(Request $request, Appointment $appointment, QueueService $queue)
    {
        abort_unless($appointment->patient_id === $request->user()->id, 403);

        if (! $appointment->cancellable()) {
            $callCentre = config('mediora.contact.call_centre');
            $message = $callCentre
                ? "Too late to cancel online. Please contact the hospital call centre at {$callCentre}."
                : 'Too late to cancel online. Please contact the hospital.';

            return back()->withErrors(['booking' => $message]);
        }

        $queue->cancel($appointment);

        return back()->with('ok', 'Booking cancelled.');
    }
}
