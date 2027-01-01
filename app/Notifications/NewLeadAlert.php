<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;

/** Tells the platform owner about a new website enquiry or operator sign-up, so the lead gets a quick call back. */
class NewLeadAlert extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param array<string, ?string> $details label => value */
    public function __construct(public string $title, public array $details, public string $url) {}

    /** Never blocks the visitor: a mail problem is only reported. */
    public static function send(string $title, array $details, string $url): void
    {
        $email = config('aaochale.owner_email');
        if (! $email) {
            return;
        }
        try {
            Notifications::route('mail', $email)->notify(new self($title, $details, $url));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->title)->greeting($this->title);
        foreach (array_filter($this->details, filled(...)) as $label => $value) {
            $mail->line("$label: $value");
        }

        return $mail->action('Open in admin panel', $this->url)->line('Tip: call back within 10 minutes — quick replies win most customers.');
    }
}
