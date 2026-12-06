<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Admin only: departments, doctors, schedules, leave and patients. */
class AdminController
{
    public function index()
    {
        return view('pages.admin', [
            'departments' => Department::withCount('doctors')->orderBy('name')->get(),
            'doctors' => Doctor::with('user', 'department', 'leaves')->get(),
            'patients' => User::where('role', 'patient')->withCount('appointments')->orderBy('name')->get(),
        ]);
    }

    public function saveDepartment(Request $request, ?Department $department = null)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60', Rule::unique('departments')->ignore($department)]]);
        $department ? $department->update($data) : Department::create($data);
        AuditLog::record("Saved department {$data['name']}");

        return back()->with('ok', 'Department saved.');
    }

    public function deleteDepartment(Department $department)
    {
        if ($department->doctors()->exists()) {
            return back()->withErrors(['admin' => 'Move or delete its doctors first.']);
        }
        $department->delete();
        AuditLog::record("Deleted department {$department->name}");

        return back()->with('ok', 'Department deleted.');
    }

    public function saveDoctor(Request $request, ?Doctor $doctor = null)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', Rule::unique('users')->ignore($doctor?->user_id)],
            'password' => [$doctor ? 'nullable' : 'required', 'min:8'],
            'department_id' => 'required|exists:departments,id',
            'prefix' => 'required|alpha|max:3',
            'title' => 'nullable|string|max:50',
            'license_number' => 'nullable|string|max:100',
            'photo' => 'nullable|string|max:255',
            'fee' => 'required|integer|min:0',
            'work_days' => 'required|array|min:1',
            'work_days.*' => 'integer|between:1,7',
            'shift_start' => 'required|date_format:H:i',
            'shift_end' => 'required|date_format:H:i|after:shift_start',
            'minutes_per_patient' => 'required|integer|between:5,240',
        ]);

        DB::transaction(function () use ($data, &$doctor) {
            $user = $doctor?->user ?? new User;
            $user->fill(['name' => $data['name'], 'email' => $data['email']]);
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            $user->role = 'doctor';
            $user->save();

            $fields = collect($data)->except('name', 'email', 'password')->all();
            $fields['work_days'] = array_map('intval', $fields['work_days']);
            $doctor ? $doctor->update($fields) : $doctor = $user->doctor()->create($fields);
        });
        AuditLog::record("Saved doctor #{$doctor->id}");

        return back()->with('ok', 'Doctor saved.');
    }

    public function deleteDoctor(Doctor $doctor)
    {
        if ($doctor->appointments()->exists()) {
            return back()->withErrors(['admin' => 'This doctor has appointments and cannot be deleted.']);
        }
        $doctor->user->delete();
        AuditLog::record("Deleted doctor #{$doctor->id}");

        return back()->with('ok', 'Doctor deleted.');
    }

    public function addLeave(Request $request, Doctor $doctor)
    {
        $date = $request->validate(['date' => 'required|date|after_or_equal:today'])['date'];
        if (! $doctor->leaves()->whereDate('date', $date)->exists()) {
            $doctor->leaves()->create(['date' => $date]);
        }
        AuditLog::record("Leave for doctor #{$doctor->id} on {$date}");
        $affected = $doctor->appointments()->whereDate('date', $date)->where('status', 'booked')->count();

        return back()->with('ok', "Leave saved. {$affected} existing booking(s) on that date need to be cancelled or moved at the desk.");
    }

    public function savePatient(Request $request, User $user)
    {
        abort_unless($user->role === 'patient', 404);
        if ($request->filled('phone')) {
            $request->merge(['phone' => Phone::normalize($request->input('phone'))]);
        }
        $user->update($request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'regex:/^62[0-9]{8,13}$/', Rule::unique('users', 'phone')->ignore($user)],
        ]));
        AuditLog::record("Updated patient #{$user->id}");

        return back()->with('ok', 'Patient saved.');
    }

    public function deletePatient(User $user)
    {
        abort_unless($user->role === 'patient', 404);
        if ($user->appointments()->exists()) {
            return back()->withErrors(['admin' => 'This patient has appointment history and cannot be deleted.']);
        }
        $user->delete();
        AuditLog::record("Deleted patient #{$user->id}");

        return back()->with('ok', 'Patient deleted.');
    }
}
