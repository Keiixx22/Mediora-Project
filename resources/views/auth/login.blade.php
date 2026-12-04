@extends('layouts.panel')
@section('title', 'Log in')
@section('content')
<form method="post" action="{{ route('login') }}" class="card max-w-sm mx-auto flex flex-col gap-4">
    @csrf
    <h1>Log in</h1>
    <label>Email<input class="field" type="email" name="email" value="{{ old('email') }}" required></label>
    <label>Password<input class="field" type="password" name="password" required></label>
    <button class="btn">Log in</button>
    <a href="{{ route('register') }}" class="text-body-md underline">New patient? Register</a>
</form>
@endsection
