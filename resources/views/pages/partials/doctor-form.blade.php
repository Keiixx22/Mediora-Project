<form method="post" action="{{ route('admin.doctor', $doctor) }}" class="grid gap-3 md:grid-cols-3 mt-3">
    @csrf
    <label>Name<input class="field" name="name" value="{{ $doctor?->user->name }}" required></label>
    <label>Email<input class="field" type="email" name="email" value="{{ $doctor?->user->email }}" required></label>
    <label>Password{{ $doctor ? ' (blank keeps current)' : '' }}<input class="field" type="password" name="password" @required(! $doctor)></label>
    <label>Department<select class="field" name="department_id">@foreach ($departments as $dep)<option value="{{ $dep->id }}" @selected($doctor?->department_id === $dep->id)>{{ $dep->name }}</option>@endforeach</select></label>
    <label>Title / Gelar<input class="field" name="title" maxlength="50" placeholder="e.g. Sp.PD" value="{{ $doctor?->title }}"></label>
    <label>License Number (SIP)<input class="field" name="license_number" maxlength="100" placeholder="e.g. SIP. 446/1234/2026" value="{{ $doctor?->license_number }}"></label>
    <label>Photo URL<input class="field" name="photo" maxlength="255" placeholder="https://..." value="{{ $doctor?->photo }}"></label>
    <label>Queue letter<input class="field" name="prefix" maxlength="3" value="{{ $doctor?->prefix }}" required></label>
    <label>Fee (Rp)<input class="field" type="number" name="fee" min="0" value="{{ $doctor?->fee }}" required></label>
    <label>Shift start<input class="field" type="time" name="shift_start" value="{{ $doctor?->shift_start ?? '09:00' }}" required></label>
    <label>Shift end<input class="field" type="time" name="shift_end" value="{{ $doctor?->shift_end ?? '16:00' }}" required></label>
    <label>Minutes per patient<input class="field" type="number" name="minutes_per_patient" value="{{ $doctor?->minutes_per_patient ?? 60 }}" required></label>
    <fieldset class="md:col-span-3 flex flex-wrap gap-3 text-body-md"><legend class="text-label-sm">Work days</legend>
        @foreach (\App\Models\Doctor::DAYS as $n => $day)<label class="!flex-row items-center"><input type="checkbox" name="work_days[]" value="{{ $n }}" @checked(in_array($n, $doctor?->work_days ?? []))> {{ $day }}</label>@endforeach
    </fieldset>
    <button class="btn md:col-span-3">Save doctor</button>
</form>
