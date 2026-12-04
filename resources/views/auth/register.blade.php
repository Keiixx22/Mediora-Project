@extends('layouts.panel')
@section('title', 'Register')
@section('content')
<form method="post" action="{{ route('register') }}" class="card max-w-md mx-auto flex flex-col gap-4">
    @csrf
    <h1>Patient registration</h1>
    <label>Full name<input class="field" type="text" name="name" value="{{ old('name') }}" required></label>
    <label>Date of birth<input class="field" type="date" name="dob" value="{{ old('dob') }}" required></label>
    <label>Gender<select class="field" name="gender"><option value="female">Female</option><option value="male">Male</option></select></label>
    <label>Phone<input class="field" type="tel" name="phone" value="{{ old('phone') }}" required></label>
    <label>Email<input class="field" type="email" name="email" value="{{ old('email') }}" required></label>
    <label>Password (8 characters or more)<input class="field" type="password" name="password" required minlength="8"></label>
    <label>Repeat password<input class="field" type="password" name="password_confirmation" required></label>
    <button class="btn">Create account</button>
</form>
@endsection
