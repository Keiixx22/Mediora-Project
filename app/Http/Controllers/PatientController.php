<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\Doctor;
use App\Services\QueueService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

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
        return view('pages.book', ['doctor' => $doctor, 'date' => $doctor->nextAvailableDate()]);
    }

    public function book(Request $request, Doctor $doctor, QueueService $queue)
    {
        $data = $request->validate(['date' => 'required|date_format:Y-m-d|after_or_equal:today|before:+60 days']);
        $date = Carbon::parse($data['date']);

        if ($date->isToday() && now()->format('H:i') >= $doctor->shift_end) {
            return back()->withErrors(['booking' => 'The shift for today has ended.']);
        }

        $appointment = $queue->book($doctor, $request->user(), $date);

        return redirect()->route('queue')->with('ok', "Booked. Your number is {$appointment->code()}.");
    }

    public function queue(Request $request)
    {
        $all = $request->user()->appointments()->with('doctor.user', 'doctor.department')
            ->orderByDesc('date')->orderByDesc('id')->get();

        $active = $all->filter(fn ($a) => in_array($a->status, [...Appointment::WAITING, 'in_consultation']) && $a->date->gte(today()))
            ->sortBy('date')->values();

        return view('pages.queue', ['active' => $active, 'history' => $all]);
    }

    public function status(Request $request, Appointment $appointment)
    {
        abort_unless($appointment->patient_id === $request->user()->id, 403);

        $isToday = $appointment->date->isToday();
        $serving = $appointment->doctor->appointments()->whereDate('date', $appointment->date)
            ->where('status', 'in_consultation')->first();
        $ahead = $appointment->patientsAhead();

        return response()->json([
            'status' => $appointment->label(),
            'serving' => $isToday && $serving ? $serving->code() : '-',
            'ahead' => $ahead,
            'wait' => $ahead * $appointment->doctor->minutes_per_patient,
        ]);
    }

    public function cancel(Request $request, Appointment $appointment, QueueService $queue)
    {
        abort_unless($appointment->patient_id === $request->user()->id, 403);

        if (! $appointment->cancellable()) {
            return back()->withErrors(['booking' => 'Too late to cancel online. Please contact the hospital.']);
        }

        $queue->cancel($appointment);

        return back()->with('ok', 'Booking cancelled.');
    }
}
