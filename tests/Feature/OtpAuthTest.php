<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\OtpCode;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OtpAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed();
    }

    private function sentCode(): string
    {
        $sent = Mail::sent(OtpMail::class)->last();
        $this->assertNotNull($sent, 'no OTP email was sent');

        return $sent->code;
    }

    private function registerData(array $over = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso', 'birth_date' => '1995-05-05', 'gender' => 'male',
            'address' => 'Jl. Merdeka 1', 'phone' => '08123450000', 'email' => 'budi@example.com',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ], $over);
    }

    public function test_login_needs_the_emailed_code(): void
    {
        $this->post('/login', ['identifier' => 'patient@mediora.test', 'password' => 'password'])
            ->assertRedirect('/verify-otp');
        $this->assertGuest();
        Mail::assertSent(OtpMail::class, fn ($m) => $m->hasTo('patient@mediora.test'));

        $this->get('/my-queue')->assertRedirect('/?login=1');

        $this->post('/verify-otp', ['code' => $this->sentCode()])->assertRedirect('/my-queue');
        $this->assertAuthenticatedAs(User::where('email', 'patient@mediora.test')->first());
    }

    public function test_wrong_password_sends_no_email(): void
    {
        $this->post('/login', ['identifier' => 'patient@mediora.test', 'password' => 'nope'])
            ->assertSessionHasErrors('identifier', null, 'login');
        Mail::assertNothingSent();
    }

    public function test_local_seeded_demo_accounts_skip_login_otp(): void
    {
        $this->app['env'] = 'local';
        $this->withoutMiddleware(ValidateCsrfToken::class);

        foreach ([
            'patient' => '/my-queue',
            'admin' => '/desk',
            'staff' => '/desk',
            'arya' => '/doctor',
            'nadia' => '/doctor',
            'hendrik' => '/doctor',
            'clarissa' => '/doctor',
        ] as $name => $path) {
            $email = "$name@mediora.test";
            $this->post('/login', ['identifier' => $email, 'password' => 'password'])
                ->assertRedirect($path);
            $this->assertAuthenticatedAs(User::where('email', $email)->firstOrFail());
            $this->get($path)->assertOk();
            $this->post('/logout')->assertRedirect('/');
        }

        Mail::assertNothingSent();
        $this->assertDatabaseCount('otp_codes', 0);
        $this->post('/login', ['identifier' => 'admin@mediora.test', 'password' => 'incorrect'])
            ->assertSessionHasErrors('identifier', null, 'login');
        $this->assertGuest();
    }

    public function test_local_regular_registrations_and_logins_still_require_otp(): void
    {
        $this->app['env'] = 'local';
        $this->withoutMiddleware(ValidateCsrfToken::class);

        // A reserved-looking address or a submitted flag cannot make a registered account a demo.
        $this->post('/register', $this->registerData(['email' => 'regular@mediora.test', 'is_demo' => true]))
            ->assertRedirect('/verify-otp');
        $this->assertGuest();
        $this->post('/verify-otp', ['code' => $this->sentCode()])->assertRedirect('/my-queue');
        $this->assertFalse(User::where('email', 'regular@mediora.test')->firstOrFail()->is_demo);
        $this->post('/logout');
        $this->post('/login', ['identifier' => 'regular@mediora.test', 'password' => 'secret123'])
            ->assertRedirect('/verify-otp');
        $this->assertGuest();
        $this->post('/verify-otp', ['code' => $this->sentCode()])->assertRedirect('/my-queue');
    }

    public function test_demo_email_change_restores_otp_requirement(): void
    {
        $this->app['env'] = 'local';
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $doctor = User::where('email', 'arya@mediora.test')->firstOrFail();
        $this->actingAs($doctor)->post('/doctor/profile', [
            'name' => $doctor->name, 'email' => 'doctor@example.test',
        ])->assertSessionHasNoErrors();
        $this->assertFalse($doctor->fresh()->is_demo);
        $this->post('/logout');
        $this->post('/login', ['identifier' => 'doctor@example.test', 'password' => 'password'])
            ->assertRedirect('/verify-otp');
        $this->assertGuest();
        Mail::assertSent(OtpMail::class, fn ($mail) => $mail->hasTo('doctor@example.test'));
    }

    public function test_wrong_code_is_rejected_and_locks_after_five_tries(): void
    {
        $this->post('/login', ['identifier' => 'patient@mediora.test', 'password' => 'password']);
        $good = $this->sentCode();
        $bad = $good === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->post('/verify-otp', ['code' => $bad])->assertSessionHasErrors('code');
        }
        // Even the right code no longer works once locked.
        $this->post('/verify-otp', ['code' => $good])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_code_expires_and_works_only_once(): void
    {
        $this->post('/login', ['identifier' => 'patient@mediora.test', 'password' => 'password']);
        $code = $this->sentCode();

        $this->travel(11)->minutes();
        $this->post('/verify-otp', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_code_cannot_be_reused(): void
    {
        $this->post('/login', ['identifier' => 'patient@mediora.test', 'password' => 'password']);
        $code = $this->sentCode();
        $this->post('/verify-otp', ['code' => $code])->assertRedirect();
        $this->post('/logout');

        // Back in as a guest with no pending step, the old code gets nowhere.
        $this->post('/verify-otp', ['code' => $code])->assertRedirect('/?login=1');
        $this->assertGuest();
    }

    public function test_resend_respects_cooldown(): void
    {
        $this->post('/login', ['identifier' => 'patient@mediora.test', 'password' => 'password']);
        $this->post('/verify-otp/resend')->assertSessionHasErrors('code');
        Mail::assertSent(OtpMail::class, 1);

        $this->travel(61)->seconds();
        $this->post('/verify-otp/resend')->assertSessionHasNoErrors();
        Mail::assertSent(OtpMail::class, 2);
    }

    public function test_registration_preserves_csrf_and_pending_otp_across_database_sessions(): void
    {
        config(['session.driver' => 'database', 'session.encrypt' => true]);
        // Exercise the real CSRF middleware, which Laravel normally skips in tests.
        $this->app['env'] = 'local';
        $cookie = config('session.cookie');
        $page = $this->get('/')->assertOk();
        $token = $page->baseRequest->session()->token();
        $page->assertSee('name="_token" value="'.$token.'"', false);
        $this->withCookie($cookie, $page->getCookie($cookie)->getValue());
        $this->post('/register', $this->registerData(['_token' => 'invalid']))->assertStatus(419);

        // Read each request's session from SQLite, without reusing the in-memory store.
        $this->app['session']->forgetDrivers();
        $response = $this->post('/register', $this->registerData(['_token' => $token]))
            ->assertRedirect('/verify-otp');

        $this->app['session']->forgetDrivers();
        $this->withCookie($cookie, $response->getCookie($cookie)->getValue())
            ->get('/verify-otp')->assertOk()->assertSee('Check your email');
        Mail::assertSent(OtpMail::class, 1);
    }

    public function test_registration_rejects_duplicates_but_profile_allows_own_contact_details(): void
    {
        $patient = User::where('email', 'patient@mediora.test')->firstOrFail();
        $data = $this->registerData(['email' => 'Patient@mediora.test', 'phone' => '+62 812-3456-7890']);
        $this->post('/register', $data)->assertSessionHasErrors('email', null, 'register');
        Mail::assertNothingSent();

        unset($data['password'], $data['password_confirmation']);
        $this->actingAs($patient)->post('/profile', $data)->assertSessionHasNoErrors();
        $this->assertSame('6281234567890', $patient->fresh()->phone);
        $this->post('/profile', array_merge($data, ['email' => 'arya@mediora.test']))
            ->assertSessionHasErrors('email');
    }

    public function test_registration_creates_account_only_after_code(): void
    {
        $this->post('/register', $this->registerData())->assertRedirect('/verify-otp');
        $this->assertDatabaseMissing('users', ['email' => 'budi@example.com']);
        $this->assertGuest();

        $this->post('/verify-otp', ['code' => $this->sentCode()])->assertRedirect('/my-queue');
        $this->assertDatabaseHas('users', ['email' => 'budi@example.com', 'role' => 'patient']);
        $this->assertAuthenticated();

        // The password still works afterwards (it must not be double-hashed).
        $this->post('/logout');
        $this->post('/login', ['identifier' => 'budi@example.com', 'password' => 'secret123'])->assertRedirect('/verify-otp');
    }

    public function test_doctor_email_update_normalizes_case_and_login_still_works(): void
    {
        $doctor = User::where('email', 'arya@mediora.test')->firstOrFail();
        $this->actingAs($doctor)->post('/doctor/profile', [
            'name' => $doctor->name, 'email' => 'Arya@mediora.test',
        ])->assertSessionHasNoErrors();
        $this->assertSame('arya@mediora.test', $doctor->fresh()->email);
        $this->post('/logout');
        $this->post('/login', ['identifier' => 'ARYA@mediora.test', 'password' => 'password'])
            ->assertRedirect('/verify-otp');
        $this->post('/verify-otp', ['code' => $this->sentCode()])->assertRedirect('/doctor');
        $this->assertAuthenticatedAs($doctor);
    }

    public function test_legacy_mixed_case_email_can_log_in_and_cannot_be_registered_again(): void
    {
        $doctor = User::where('email', 'arya@mediora.test')->firstOrFail();
        \Illuminate\Support\Facades\DB::table('users')->where('id', $doctor->id)
            ->update(['email' => 'Arya@mediora.test']);
        $this->post('/register', $this->registerData(['email' => 'arya@mediora.test']))
            ->assertSessionHasErrors('email', null, 'register');
        $this->post('/login', ['identifier' => 'arya@mediora.test', 'password' => 'password'])
            ->assertRedirect('/verify-otp');
        $this->post('/verify-otp', ['code' => $this->sentCode()])->assertRedirect('/doctor');
        $this->assertAuthenticatedAs($doctor);
    }

    public function test_code_is_stored_hashed(): void
    {
        $this->post('/login', ['identifier' => 'patient@mediora.test', 'password' => 'password']);
        $this->assertNotSame($this->sentCode(), OtpCode::first()->code_hash);
    }

    public function test_otp_can_be_switched_off(): void
    {
        config(['mediora.otp.enabled' => false]);
        $this->post('/login', ['identifier' => 'patient@mediora.test', 'password' => 'password'])->assertRedirect('/my-queue');
        Mail::assertNothingSent();
    }

    public function test_code_page_shows_masked_email(): void
    {
        $this->post('/login', ['identifier' => 'patient@mediora.test', 'password' => 'password']);
        $this->get('/verify-otp')->assertOk()->assertSee('Check your email')->assertSee('p******@mediora.test')
            ->assertDontSee('patient@mediora.test');
    }

    public function test_otp_page_without_pending_login_goes_home(): void
    {
        $this->get('/verify-otp')->assertRedirect('/?login=1');
    }

    public function test_email_is_themed(): void
    {
        $html = (new OtpMail('Budi', '123456', 10, 'login'))->render();
        $this->assertStringContainsString('123456', $html);
        $this->assertStringContainsString('#006A61', $html);
        $this->assertStringContainsString('MEDIORA', $html);
    }
}
