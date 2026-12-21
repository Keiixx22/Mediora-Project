<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\User;
use App\Rules\UniqueEmail;
use App\Support\Phone;
use App\Support\CheckInCode;
use App\Services\QueueService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Staff and admin: dashboard, walk-ins, appointment status and billing. */
class DeskController
{
    public function scanner()
    {
        return view('pages.check-in');
    }

    public function checkIn(Request $request)
    {
        $data = $request->validate(['token' => 'required|string|max:100']);
        $appointment = CheckInCode::resolve($data['token']);

        if (! $appointment || ! $appointment->date->isToday()) {
            return back()->withErrors(['token' => 'Invalid ticket or appointment is not scheduled for today.']);
        }

        $changed = Appointment::whereKey($appointment->id)->whereDate('date', today())->where('status', 'booked')
            ->update(['status' => 'checked_in', 'checked_in_at' => now()]);

        if ($changed) {
            AuditLog::record("QR check-in for appointment #{$appointment->id}");
            return back()->with('ok', "{$appointment->code()} checked in successfully.");
        }

        if ($appointment->refresh()->status === 'checked_in') {
            return back()->with('ok', "{$appointment->code()} is already checked in.");
        }

        return back()->withErrors(['token' => 'This appointment is no longer eligible for check-in.']);
    }
    public function index(Request $request)
    {
        $filters = $request->validate(['date' => 'nullable|date', 'doctor_id' => 'nullable|integer']);
        $date = Carbon::parse($filters['date'] ?? today());

        $appointments = Appointment::with('patient', 'doctor.user', 'doctor.department')->whereDate('date', $date)
            ->when($filters['doctor_id'] ?? null, fn ($q, $id) => $q->where('doctor_id', $id))
            ->orderBy('doctor_id')->orderBy('number')->get();
        $counts = $appointments->countBy('status');

        return view('pages.desk', [
            'date' => $date,
            'appointments' => $appointments,
            'doctors' => Doctor::with('user')->get(),
            'patients' => User::where('role', 'patient')->orderBy('name')->get(),
            'stats' => [
                'Appointments' => $appointments->count() - $counts->get('cancelled', 0),
                'Completed' => $counts->get('completed', 0),
                'Cancelled' => $counts->get('cancelled', 0),
                'No-show' => $counts->get('no_show', 0),
                'Revenue' => 'Rp '.number_format($appointments->where('payment_status', 'paid')->sum('fee'), 0, ',', '.'),
            ],
            'byDepartment' => $appointments->where('status', '!=', 'cancelled')->countBy(fn ($a) => $a->doctor->department->name),
        ]);
    }

    public function walkIn(Request $request, QueueService $queue)
    {
        Phone::normalizeInput($request);
        $data = $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'patient_id' => 'nullable|exists:users,id',
            'name' => 'required_without:patient_id|nullable|string|max:100',
            'email' => ['required_without:patient_id', 'nullable', 'email', 'max:255', new UniqueEmail],
            'phone' => ['nullable', Phone::RULE, 'unique:users,phone'],
            'date' => 'required|date|after_or_equal:today',
            'override_reason' => 'nullable|string|max:200',
        ]);

        $appointment = DB::transaction(function () use ($data, $queue) {
            $patient = ! empty($data['patient_id'])
                ? User::where('role', 'patient')->findOrFail($data['patient_id'])
                : User::create(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'password' => Str::random(32)]);

            return $queue->book(Doctor::findOrFail($data['doctor_id']), $patient, Carbon::parse($data['date']), true, $data['override_reason'] ?? null);
        });
        AuditLog::record("Walk-in appointment #{$appointment->id}, cash recorded");

        return back()->with('ok', "Walk-in added: {$appointment->code()}.");
    }

    public function update(Request $request, Appointment $appointment, QueueService $queue)
    {
        $data = $request->validate([
            // "in_consultation" is only accepted when it is already the current status; only a doctor can start one.
            'status' => 'required|in:booked,checked_in,completed,cancelled,no_show'.($appointment->status === 'in_consultation' ? ',in_consultation' : ''),
            'payment_status' => 'required|in:pending,paid,refunded',
        ]);

        $cancelling = $data['status'] === 'cancelled' && $appointment->status !== 'cancelled';
        $completing = $data['status'] === 'completed' && $appointment->status !== 'completed';
        if ($data['status'] === 'checked_in' && $appointment->date->isToday() && ! $appointment->checked_in_at) {
            $data['checked_in_at'] = now();
        }
        $appointment->update($data);
        AuditLog::record("Appointment #{$appointment->id}: {$data['status']}, {$data['payment_status']}");

        if ($cancelling) {
            $queue->cancel($appointment);
        } else {
            $queue->sendAlerts($appointment->doctor);
            if ($completing) {
                $queue->sendResult($appointment);
            }
        }

        return back()->with('ok', 'Appointment updated.');
    }
}
