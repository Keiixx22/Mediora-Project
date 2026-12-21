<?php

namespace App\Jobs;

use App\Models\Appointment;
use App\Services\QueueService;
use App\Support\Phone;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SendWhatsAppAlert implements ShouldQueue
{
    use Queueable;

    public const NEAR_THRESHOLD = 3;

    // A timeout can mean Fonnte already accepted the message.
    public int $tries = 1;

    public function __construct(public int $appointmentId, public string $event)
    {
        $this->afterCommit();
    }

    public static function enqueue(Appointment $appointment, string $event): void
    {
        if (! $appointment->whatsapp_phone || blank(config('mediora.fonnte_token'))) {
            return;
        }

        self::dispatch($appointment->id, $event);
        if ($event === 'confirmed' && $appointment->startsAt()->subHour()->isFuture()) {
            self::dispatch($appointment->id, 'reminder')->delay($appointment->startsAt()->subHour());
        }
    }

    public function handle(QueueService $queue): void
    {
        $token = config('mediora.fonnte_token');
        $ticket = Appointment::with('patient', 'doctor')->find($this->appointmentId);
        $phone = $ticket?->whatsapp_phone;
        if (blank($token) || ! $phone || ! preg_match(Phone::PATTERN, $phone) || $ticket->patient?->phone !== $phone) {
            return;
        }

        $message = $this->message($ticket, $queue);
        if ($message === null) {
            return;
        }

        $response = Http::asForm()->withHeaders(['Authorization' => $token])
            ->withoutRedirecting()->connectTimeout(3)->timeout(10)
            ->post('https://api.fonnte.com/send', [
                'target' => $phone,
                'countryCode' => '0',
                'message' => "*MEDIORA*\n".$message,
            ]);

        if (! $response->successful() || $response->json('status') !== true) {
            throw new RuntimeException("Fonnte rejected the WhatsApp alert (HTTP {$response->status()}).");
        }
    }

    private function message(Appointment $ticket, QueueService $queue): ?string
    {
        $code = $ticket->code();
        $date = $ticket->date->format('d M Y');
        if ($this->event === 'cancelled') {
            return $ticket->status === 'cancelled' ? "Booking cancelled. Queue number {$code} for {$date}." : null;
        }
        if ($this->event === 'called') {
            return $ticket->date->isToday() && $ticket->status === 'in_consultation'
                ? "It's your turn. Queue number {$code}, please proceed now." : null;
        }
        if (! in_array($ticket->status, Appointment::WAITING, true) || $ticket->endsAt()->isPast()) {
            return null;
        }
        if ($this->event === 'confirmed') {
            return "Booking confirmed. Your queue number is {$code} on {$date}.";
        }
        if ($this->event === 'reminder') {
            return $ticket->status === 'booked' && $ticket->startsAt()->isFuture()
                ? "Reminder for {$code} on {$date}. The session starts at {$ticket->doctor->shift_start} WIB." : null;
        }
        if (! $ticket->date->isToday() || now()->lt($ticket->startsAt())) {
            return null;
        }
        if ($this->event === 'next') {
            return "You're next. Queue number {$code}, please be ready.";
        }

        $ahead = $queue->positions(collect([$ticket]))->first()['ahead'];
        return $this->event === 'near' && ! $ticket->next_alerted_at && $ahead > 0 && $ahead <= self::NEAR_THRESHOLD
            ? "Your turn is near. Queue number {$code}. Patients ahead of you: {$ahead}." : null;
    }
}
