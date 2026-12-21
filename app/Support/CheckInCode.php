<?php

namespace App\Support;

use App\Models\Appointment;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class CheckInCode
{
    public static function token(Appointment $appointment): string
    {
        $payload = implode('|', ['mediora-checkin-v1', $appointment->id, $appointment->patient_id, $appointment->date->toDateString()]);
        $signature = hash_hmac('sha256', $payload, config('app.key'));

        return "MDR1.{$appointment->id}.{$signature}";
    }

    public static function resolve(string $token): ?Appointment
    {
        if (! preg_match('/^MDR1\.([1-9][0-9]{0,17})\.[a-f0-9]{64}$/D', $token, $matches)) {
            return null;
        }

        $appointment = Appointment::find($matches[1]);
        return $appointment && hash_equals(self::token($appointment), $token) ? $appointment : null;
    }

    public static function image(Appointment $appointment): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(220, 4), new SvgImageBackEnd()));

        return 'data:image/svg+xml;base64,'.base64_encode($writer->writeString(self::token($appointment)));
    }
}
