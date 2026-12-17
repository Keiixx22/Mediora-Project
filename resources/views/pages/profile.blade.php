@extends('layouts.panel')
@section('title', 'My Profile')
@section('content')
<h1>My Profile</h1>

<div class="grid gap-6 md:grid-cols-3 items-start">
    {{-- Profile picture --}}
    <section class="card flex flex-col items-center text-center gap-4">
        <div class="w-32 h-32 rounded-full overflow-hidden border border-light-outline-variant bg-teal-tint text-teal-ink flex items-center justify-center">
            @if ($user->avatarUrl())
                <img id="avatar-preview" src="{{ $user->avatarUrl() }}" alt="Profile picture" class="w-full h-full object-cover">
            @else
                <img id="avatar-preview" src="" alt="Profile picture" class="w-full h-full object-cover hidden">
                <svg id="avatar-fallback" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-16 h-16" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"/></svg>
            @endif
        </div>
        <div>
            <p class="font-headline text-title-md">{{ $user->name }}</p>
            <p class="text-body-sm">{{ $user->email }}</p>
        </div>

        <form method="post" action="{{ route('profile.avatar') }}" enctype="multipart/form-data" class="flex flex-col gap-2 w-full items-center">
            @csrf
            <input id="avatar-input" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="hidden" required>
            <label for="avatar-input" class="btn-alt cursor-pointer !flex-row">Choose picture</label>
            <p class="text-body-sm" id="avatar-name">JPG, PNG or WEBP, max 2 MB</p>
            <button id="avatar-save" class="btn" hidden>Save picture</button>
        </form>

        @if ($user->avatar)
            <form method="post" action="{{ route('profile.avatar.delete') }}" onsubmit="return confirm('Remove your profile picture?')">
                @csrf @method('DELETE')
                <button class="text-body-sm text-crimson underline">Remove picture</button>
            </form>
        @endif
    </section>

    <div class="md:col-span-2 grid gap-6">
        {{-- Personal details --}}
        <section class="card">
            <h2 class="!mt-0">Personal details</h2>
            <form method="post" action="{{ route('profile.update') }}" class="grid gap-4 md:grid-cols-2">
                @csrf
                <label>Full name<input class="field" name="name" required maxlength="100" value="{{ old('name', $user->name) }}"></label>
                <label>Email<input class="field" type="email" name="email" required maxlength="255" value="{{ old('email', $user->email) }}"></label>
                <label>Phone<input class="field" name="phone" required placeholder="08123456789" value="{{ old('phone', $user->phone ? '0'.substr($user->phone, 2) : '') }}"></label>
                <label>Date of birth<input class="field" type="date" name="birth_date" required max="{{ now()->subDay()->toDateString() }}" value="{{ old('birth_date', $user->birth_date?->toDateString()) }}"></label>
                <label>Gender
                    <select class="field" name="gender" required>
                        <option value="male" @selected(old('gender', $user->gender) === 'male')>Male</option>
                        <option value="female" @selected(old('gender', $user->gender) === 'female')>Female</option>
                    </select>
                </label>
                <label class="md:col-span-2">Address<textarea class="field" name="address" rows="3" required maxlength="500">{{ old('address', $user->address) }}</textarea></label>
                <div class="md:col-span-2"><button class="btn">Save changes</button></div>
            </form>
        </section>

        {{-- Password --}}
        <section class="card">
            <h2 class="!mt-0">Change password</h2>
            <form method="post" action="{{ route('profile.password') }}" class="grid gap-4 md:grid-cols-3">
                @csrf
                <label>Current password<input class="field" type="password" name="current_password" required autocomplete="current-password"></label>
                <label>New password<input class="field" type="password" name="password" required minlength="8" autocomplete="new-password"></label>
                <label>Confirm new password<input class="field" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
                <div class="md:col-span-3"><button class="btn">Change password</button></div>
            </form>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Live preview of the chosen picture before it is uploaded.
    const input = document.getElementById('avatar-input');
    input.addEventListener('change', () => {
        const file = input.files[0];
        if (!file) return;
        if (file.size > 2 * 1024 * 1024) {
            alert('The picture may not be larger than 2 MB.');
            input.value = '';
            return;
        }
        const img = document.getElementById('avatar-preview');
        img.src = URL.createObjectURL(file);
        img.classList.remove('hidden');
        document.getElementById('avatar-fallback')?.classList.add('hidden');
        document.getElementById('avatar-name').textContent = file.name;
        document.getElementById('avatar-save').hidden = false;
    });
</script>
@endpush
