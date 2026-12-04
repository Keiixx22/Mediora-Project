<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS_PER_ACCOUNT = 5;   // wrong passwords per account
    private const MAX_ATTEMPTS_PER_IP = 20;       // wrong passwords per IP
    private const LOCK_SECONDS = 900;             // 15 minutes

    public function register(Request $request): RedirectResponse
    {
        if ($request->filled('phone')) {
            $request->merge(['phone' => Phone::normalize($request->input('phone'))]);
        }
        if ($request->filled('email')) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $data = $request->validateWithBag('register', [
            'name'       => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'gender'     => ['required', Rule::in(['male', 'female'])],
            'address'    => ['required', 'string', 'max:500'],
            'phone'      => ['required', 'regex:/^62[0-9]{8,13}$/', 'unique:users,phone'],
            'email'      => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'password'   => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'phone.regex' => 'Enter a valid Indonesian phone number, e.g. 08123456789.',
        ]);

        // role is NOT in $fillable, so it always defaults to "patient".
        $user = User::create($data);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->homeRoute());
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validateWithBag('login', [
            'identifier' => ['required', 'string', 'max:255'],
            'password'   => ['required', 'string', 'max:255'],
        ]);

        $identifier = trim($request->input('identifier'));

        if (str_contains($identifier, '@')) {
            $field = 'email';
            $identifier = Str::lower($identifier);
        } else {
            $field = 'phone';
            $identifier = Phone::normalize($identifier);
        }

        $accountKey = 'login:account:'.sha1($identifier);
        $ipKey      = 'login:ip:'.$request->ip();

        if (RateLimiter::tooManyAttempts($accountKey, self::MAX_ATTEMPTS_PER_ACCOUNT)
            || RateLimiter::tooManyAttempts($ipKey, self::MAX_ATTEMPTS_PER_IP)) {
            $seconds = max(
                RateLimiter::availableIn($accountKey),
                RateLimiter::availableIn($ipKey)
            );
            $minutes = (int) ceil($seconds / 60);

            return back()
                ->withErrors(['identifier' => "Too many failed attempts. Try again in {$minutes} minute(s)."], 'login')
                ->onlyInput('identifier');
        }

        $credentials = [$field => $identifier, 'password' => $request->input('password')];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($accountKey, self::LOCK_SECONDS);
            RateLimiter::hit($ipKey, self::LOCK_SECONDS);

            return back()
                ->withErrors(['identifier' => 'Email/phone or password is incorrect.'], 'login')
                ->onlyInput('identifier');
        }

        RateLimiter::clear($accountKey);
        $request->session()->regenerate();

        return redirect()->intended(route($request->user()->homeRoute()));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }
}
