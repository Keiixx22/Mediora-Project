<?php

namespace App\Services;

use App\Mail\OtpMail;
use App\Models\OtpCode;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    public const OK = 'ok';
    public const INVALID = 'invalid';
    public const EXPIRED = 'expired';
    public const LOCKED = 'locked';

    /** Seconds the person must still wait before another email may be sent (0 = may send now). */
    public function cooldown(string $email, string $purpose): int
    {
        $row = $this->find($email, $purpose);
        if (! $row) {
            return 0;
        }

        $wait = config('mediora.otp.resend_cooldown') - $row->last_sent_at->diffInSeconds(now(), true);

        return max(0, (int) ceil($wait));
    }

    /** Create a fresh code (replacing any old one) and email it. */
    public function send(string $email, string $purpose, string $name): void
    {
        $length = (int) config('mediora.otp.length');
        $code = str_pad((string) random_int(0, 10 ** $length - 1), $length, '0', STR_PAD_LEFT);
        $ttl = (int) config('mediora.otp.ttl_minutes');

        OtpCode::updateOrCreate(
            ['email' => $email, 'purpose' => $purpose],
            [
                'code_hash' => $this->hash($code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes($ttl),
                'last_sent_at' => now(),
            ]
        );

        // Sent right away (not queued): the person is waiting on this email.
        Mail::mailer(config('mediora.otp.mailer'))->to($email)
            ->send(new OtpMail($name, $code, $ttl, $purpose));
    }

    /** Check a code. A correct code is single-use. */
    public function verify(string $email, string $purpose, string $code): string
    {
        $row = $this->find($email, $purpose);

        // Expired and locked rows are kept (not deleted) so the resend cooldown still applies.
        if (! $row || $row->expires_at->isPast()) {
            return self::EXPIRED;
        }

        $max = (int) config('mediora.otp.max_attempts');

        if ($row->attempts >= $max) {
            return self::LOCKED;
        }

        if (! hash_equals($row->code_hash, $this->hash(trim($code)))) {
            $row->increment('attempts');

            return $row->attempts >= $max ? self::LOCKED : self::INVALID;
        }

        $row->delete();

        return self::OK;
    }

    public function forget(string $email, string $purpose): void
    {
        OtpCode::where('email', $email)->where('purpose', $purpose)->delete();
    }

    private function find(string $email, string $purpose): ?OtpCode
    {
        return OtpCode::where('email', $email)->where('purpose', $purpose)->first();
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}
