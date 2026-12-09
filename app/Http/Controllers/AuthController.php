<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\OtpService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Throwable;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS_PER_ACCOUNT = 5;   // wrong passwords per account
    private const MAX_ATTEMPTS_PER_IP = 20;       // wrong passwords per IP
    private const LOCK_SECONDS = 900;             // 15 minutes
    private const PENDING_MINUTES = 30;           // how long the "enter your code" step stays open

    public function __construct(private OtpService $otp) {}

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

        if (config('mediora.otp.enabled')) {
            // Nothing is saved yet: the account is created only after the email code is confirmed.
            $data['password'] = Hash::make($data['password']);
            unset($data['password_confirmation']);

            return $this->startOtp($request, 'register', $data['email'], $data['name'], [
                'data' => $data,
            ], 'register');
        }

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

        $provider = Auth::getProvider();
        $user = $provider->retrieveByCredentials($credentials);

        if (! $user || ! $provider->validateCredentials($user, $credentials)) {
            RateLimiter::hit($accountKey, self::LOCK_SECONDS);
            RateLimiter::hit($ipKey, self::LOCK_SECONDS);

            return back()
                ->withErrors(['identifier' => 'Email/phone or password is incorrect.'], 'login')
                ->onlyInput('identifier');
        }

        RateLimiter::clear($accountKey);

        if (config('mediora.otp.enabled')) {
            // Password is right; now prove access to the mailbox.
            return $this->startOtp($request, 'login', $user->email, $user->name, [
                'user_id'  => $user->id,
                'remember' => $request->boolean('remember'),
            ], 'login');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route($user->homeRoute()));
    }

    /** Page where the person types the 6-digit code from their email. */
    public function showOtp(Request $request)
    {
        $pending = $this->pending($request);
        if (! $pending) {
            return redirect()->route('landing', ['login' => 1]);
        }

        return view('auth.otp', [
            'purpose'  => $pending['purpose'],
            'email'    => $this->maskEmail($pending['email']),
            'length'   => (int) config('mediora.otp.length'),
            'cooldown' => $this->otp->cooldown($pending['email'], $pending['purpose']),
            'minutes'  => (int) config('mediora.otp.ttl_minutes'),
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $pending = $this->pending($request);
        if (! $pending) {
            return redirect()->route('landing', ['login' => 1]);
        }

        $length = (int) config('mediora.otp.length');
        $request->validate(
            ['code' => ['required', 'regex:/^[0-9]{'.$length.'}$/']],
            ['code.required' => 'Enter the code from your email.', 'code.regex' => "The code is {$length} digits."]
        );

        $result = $this->otp->verify($pending['email'], $pending['purpose'], $request->input('code'));

        if ($result !== OtpService::OK) {
            $message = match ($result) {
                OtpService::EXPIRED => 'This code has expired. Request a new one.',
                OtpService::LOCKED  => 'Too many wrong codes. Request a new one.',
                default             => 'That code is not correct. Check your email and try again.',
            };

            return back()->withErrors(['code' => $message]);
        }

        if ($pending['purpose'] === 'register') {
            $data = $pending['data'];

            if (User::where('email', $data['email'])->orWhere('phone', $data['phone'])->exists()) {
                $request->session()->forget('otp.pending');

                return redirect()->route('landing', ['login' => 1])
                    ->withErrors(['identifier' => 'This email or phone number is already registered. Please sign in.'], 'login');
            }

            // role is NOT in $fillable, so it always defaults to "patient".
            $user = User::create($data);
            $remember = false;
        } else {
            $user = User::find($pending['user_id']);
            $remember = (bool) ($pending['remember'] ?? false);

            if (! $user) {
                $request->session()->forget('otp.pending');

                return redirect()->route('landing', ['login' => 1]);
            }
        }

        $request->session()->forget('otp.pending');
        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route($user->homeRoute()));
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $pending = $this->pending($request);
        if (! $pending) {
            return redirect()->route('landing', ['login' => 1]);
        }

        $wait = $this->otp->cooldown($pending['email'], $pending['purpose']);
        if ($wait > 0) {
            return back()->withErrors(['code' => "Please wait {$wait} second(s) before requesting another code."]);
        }

        if (! $this->sendCode($pending['email'], $pending['purpose'], $pending['name'])) {
            return back()->withErrors(['code' => 'We could not send the email. Please try again in a moment.']);
        }

        return back()->with('ok', 'A new code has been sent.');
    }

    /** "Use a different account": drop the pending step. */
    public function cancelOtp(Request $request): RedirectResponse
    {
        if ($pending = $this->pending($request)) {
            $this->otp->forget($pending['email'], $pending['purpose']);
        }
        $request->session()->forget('otp.pending');

        return redirect()->route('landing', ['login' => 1]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }

    /** Remember who is waiting for a code, email the code, and show the code page. */
    private function startOtp(Request $request, string $purpose, string $email, string $name, array $extra, string $bag): RedirectResponse
    {
        $request->session()->put('otp.pending', array_merge($extra, [
            'purpose' => $purpose,
            'email'   => $email,
            'name'    => $name,
            'until'   => now()->addMinutes(self::PENDING_MINUTES)->timestamp,
        ]));

        // Logging in again right away reuses the code already sent instead of emailing again.
        if ($this->otp->cooldown($email, $purpose) === 0 && ! $this->sendCode($email, $purpose, $name)) {
            $request->session()->forget('otp.pending');

            return back()
                ->withErrors([$purpose === 'register' ? 'email' : 'identifier' => 'We could not send the verification email. Please try again in a moment.'], $bag)
                ->onlyInput($purpose === 'register' ? 'email' : 'identifier');
        }

        return redirect()->route('otp.show');
    }

    private function sendCode(string $email, string $purpose, string $name): bool
    {
        try {
            $this->otp->send($email, $purpose, $name);

            return true;
        } catch (Throwable $e) {
            Log::error('OTP email failed: '.$e->getMessage());
            $this->otp->forget($email, $purpose);

            return false;
        }
    }

    private function pending(Request $request): ?array
    {
        $pending = $request->session()->get('otp.pending');

        if (! is_array($pending) || ($pending['until'] ?? 0) < now()->timestamp) {
            $request->session()->forget('otp.pending');

            return null;
        }

        return $pending;
    }

    /** jane.doe@gmail.com -> j*******@gmail.com */
    private function maskEmail(string $email): string
    {
        [$local, $domain] = explode('@', $email, 2) + [1 => ''];

        return Str::substr($local, 0, 1).str_repeat('*', max(2, Str::length($local) - 1)).'@'.$domain;
    }
}
