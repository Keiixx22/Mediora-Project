<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\DoctorLeave;
use App\Models\User;
use App\Rules\UniqueEmail;
use App\Services\QueueService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class DoctorController
{
    public function index(Request $request)
    {
        $doctor = $request->user()->doctor()->with('department')->firstOrFail();
        $doctor->setRelation('user', $request->user());

        return view('pages.doctor', [
            'doctor' => $doctor,
            'today' => $doctor->appointments()->with('patient')->whereDate('date', today())->orderBy('number')->get(),
            'upcoming' => $doctor->appointments()->with('patient')->whereDate('date', '>', today())
                ->where('status', 'booked')->orderBy('date')->orderBy('number')->get(),
        ]);
    }

    public function queueData(Request $request)
    {
        $doctor = $request->user()->doctor()->firstOrFail();
        $today = $doctor->appointments()->with('patient:id,name,birth_date,gender,phone')
            ->whereDate('date', today())->orderBy('number')->get();

        return response()->json([
            'appointments' => $today->map(fn (Appointment $a) => [
                'id' => $a->id,
                'code' => $a->code(),
                'patient_id' => $a->patient_id,
                'patient_name' => $a->patient->name,
                'patient_age' => $a->patient->birth_date?->age,
                'patient_gender' => $a->patient->gender,
                'patient_phone' => $a->patient->phone,
                'complaint' => $a->complaint,
                'symptom_duration' => $a->symptom_duration,
                'medical_history' => $a->medical_history,
                'allergies' => $a->allergies,
                'current_medications' => $a->current_medications,
                'status' => $a->status,
                'label' => $a->label(),
                'consultation_notes' => $a->consultation_notes,
                'diagnosis' => $a->diagnosis,
                'prescription' => $a->prescription,
                'patient_url' => route('doctor.patient', $a->patient_id),
                'update_url' => route('doctor.update', $a),
                'notes_url' => route('doctor.notes', $a),
            ]),
        ]);
    }

    public function next(Request $request, QueueService $queue)
    {
        $next = $queue->callNext($request->user()->doctor()->firstOrFail());

        if ($next) {
            AuditLog::record("Called appointment #{$next->id}");
        }

        $message = $next ? "Now serving {$next->code()}." : 'No patients waiting.';

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'called' => $next?->code()]);
        }

        return back()->with('ok', $message);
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

        if ($status === 'completed') {
            $queue->sendResult($appointment); // emails the PDF if the doctor already saved a record
        }

        $message = "{$appointment->code()}: {$appointment->label()}.";

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return back()->with('ok', $message);
    }

    public function saveNotes(Request $request, Appointment $appointment, QueueService $queue)
    {
        abort_unless($appointment->doctor_id === $request->user()->doctor?->id, 403);

        $data = $request->validate([
            'consultation_notes' => 'nullable|string|max:5000',
            'diagnosis' => 'nullable|string|max:2000',
            'prescription' => 'nullable|string|max:5000',
        ]);

        $appointment->update($data);
        AuditLog::record("Saved medical notes for appointment #{$appointment->id}");

        $emailed = $appointment->resultReady();
        if ($emailed) {
            $queue->sendResult($appointment);
        }

        return back()->with('ok', "Medical record saved for {$appointment->code()}.".($emailed ? ' The result was emailed to the patient.' : ''));
    }

    public function patientHistory(Request $request, User $user)
    {
        abort_unless($user->role === 'patient', 404);

        $doctor = $request->user()->doctor()->firstOrFail();
        abort_unless($doctor->appointments()->where('patient_id', $user->id)
            ->whereNotIn('status', ['cancelled', 'no_show'])->exists(), 403);

        $history = Appointment::with('doctor.user', 'doctor.department')
            ->where('patient_id', $user->id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        return view('pages.doctor-patient', [
            'patient' => $user,
            'history' => $history,
        ]);
    }

    public function settings(Request $request)
    {
        $doctor = $request->user()->doctor()->firstOrFail();
        $doctor->setRelation('user', $request->user());

        return view('pages.doctor-settings', [
            'doctor' => $doctor,
            'leaves' => $doctor->leaves()->whereDate('date', '>=', today())->orderBy('date')->get(),
        ]);
    }

    public function saveSchedule(Request $request)
    {
        $doctor = $request->user()->doctor()->firstOrFail();

        $data = $request->validate([
            'work_days' => 'required|array|min:1',
            'work_days.*' => 'integer|between:1,7',
            'shift_start' => 'required|date_format:H:i',
            'shift_end' => 'required|date_format:H:i|after:shift_start',
            'minutes_per_patient' => 'required|integer|between:5,240',
        ]);

        $data['work_days'] = array_map('intval', $data['work_days']);
        $doctor->update($data);
        AuditLog::record("Doctor #{$doctor->id} updated own schedule");

        return back()->with('ok', 'Schedule updated.');
    }

    public function addLeave(Request $request)
    {
        $doctor = $request->user()->doctor()->firstOrFail();

        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'reason' => 'nullable|string|max:255',
        ]);

        $leave = $doctor->leaves()->whereDate('date', $data['date'])->first();
        if ($leave) {
            $leave->update(['reason' => $data['reason'] ?? null]);
        } else {
            $doctor->leaves()->create($data);
        }
        AuditLog::record("Doctor #{$doctor->id} added leave on {$data['date']}");

        return back()->with('ok', 'Leave added.');
    }

    public function deleteLeave(Request $request, DoctorLeave $leave)
    {
        abort_unless($leave->doctor_id === $request->user()->doctor?->id, 403);
        $leave->delete();

        return back()->with('ok', 'Leave removed.');
    }

    public function saveProfile(Request $request)
    {
        $user = $request->user();
        $doctor = $user->doctor()->firstOrFail();

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', new UniqueEmail($user->id)],
            'title' => 'nullable|string|max:50',
            'license_number' => 'nullable|string|max:100',
            'photo' => 'nullable|string|max:255',
        ]);

        $user->update(['name' => $data['name'], 'email' => $data['email']]);
        $doctor->update([
            'title' => $data['title'] ?? null,
            'license_number' => $data['license_number'] ?? null,
            'photo' => $data['photo'] ?? null,
        ]);

        AuditLog::record("Doctor #{$doctor->id} updated profile");

        return back()->with('ok', 'Profile updated.');
    }

    public function savePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|min:8|confirmed',
        ]);

        $request->user()->update(['password' => Hash::make($data['password'])]);

        return back()->with('ok', 'Password changed.');
    }
}
