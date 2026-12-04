<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Services\QueueService;
use Illuminate\Http\Request;

class DoctorController
{
    public function index(Request $request)
    {
        $doctor = $request->user()->doctor()->firstOrFail();

        return view('pages.doctor', [
            'doctor' => $doctor,
            'today' => $doctor->appointments()->with('patient', 'doctor')->whereDate('date', today())->orderBy('number')->get(),
            'upcoming' => $doctor->appointments()->with('patient', 'doctor')->whereDate('date', '>', today())
                ->where('status', 'booked')->orderBy('date')->orderBy('number')->get(),
        ]);
    }

    public function next(Request $request, QueueService $queue)
    {
        $next = $queue->callNext($request->user()->doctor()->firstOrFail());

        if ($next) {
            AuditLog::record("Called appointment #{$next->id}");
        }

        return back()->with('ok', $next ? "Now serving {$next->code()}." : 'No patients waiting.');
    }

    public function update(Request $request, Appointment $appointment, QueueService $queue)
    {
        abort_unless($appointment->doctor_id === $request->user()->doctor?->id, 403);
        $status = $request->validate(['status' => 'required|in:completed,no_show'])['status'];

        $allowed = $status === 'completed' ? ['in_consultation'] : [...Appointment::WAITING, 'in_consultation'];
        abort_unless($appointment->date->isToday() && in_array($appointment->status, $allowed), 422);

        $appointment->update(['status' => $status]);
        AuditLog::record("Appointment #{$appointment->id} set to {$status}");
        $queue->sendAlerts($appointment->doctor);

        return back()->with('ok', "{$appointment->code()}: {$appointment->label()}.");
    }
}
