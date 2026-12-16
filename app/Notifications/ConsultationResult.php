<?php

namespace App\Notifications;

use App\Models\Appointment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

/** Emails the consultation result to the patient as a PDF attachment. */
class ConsultationResult extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public Appointment $appointment, public bool $updated = false)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $a = $this->appointment->loadMissing('patient', 'doctor.user', 'doctor.department');

        // The PDF is built here, when the mail is sent, so the queue payload never holds binary data
        // and the PDF always shows the latest saved record.
        $pdf = Pdf::loadView('pdf.result', ['a' => $a])->setPaper('a4', 'portrait')->output();

        return (new MailMessage)
            ->subject('MEDIORA: '.($this->updated ? 'Updated consultation result' : 'Your consultation result'))
            ->greeting("Hello {$notifiable->name},")
            ->line(($this->updated ? 'The record of your consultation was updated. ' : 'Your consultation is complete. ')
                ."Visit: {$a->doctor->fullName()}, {$a->date->format('d M Y')}, queue number {$a->code()}.")
            ->line('Your consultation result is attached as a PDF. You can also open it any time in My Queue, History, after you log in.')
            ->line('This message contains private medical information. Please do not forward it.')
            ->attachData($pdf, "mediora-result-{$a->code()}.pdf", ['mime' => 'application/pdf']);
    }
}
