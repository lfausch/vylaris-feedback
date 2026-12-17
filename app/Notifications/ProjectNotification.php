<?php

namespace App\Notifications;

use App\Services\Notifier;
use App\Support\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProjectNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $event, public string $project, public string $subject, public string $url) {}

    public function via(object $notifiable): array
    {
        return array_values(array_filter([
            $notifiable->wants($this->event, 'app') ? 'database' : null,
            $notifiable->wants($this->event, 'mail') ? 'mail' : null,
        ]));
    }

    public function toMail(object $notifiable): MailMessage
    {
        $label = Notifier::eventLabels()[$this->event] ?? $this->event;
        $mail = (new MailMessage)->subject("[{$this->project}] {$label}: {$this->subject}");
        if ($intro = Settings::get('mail.intro')) {
            $mail->line($intro);
        }
        $mail->line($label.': '.$this->subject)->action(__('Ansehen'), $this->url)
            ->line(__('Du kannst Benachrichtigungen in deinem Konto anpassen.'));
        if ($footer = Settings::get('mail.footer')) {
            $mail->line($footer);
        }

        return $mail->salutation(Settings::get('app.name'));
    }

    public function toArray(object $notifiable): array
    {
        return ['event' => $this->event, 'project' => $this->project, 'subject' => $this->subject, 'url' => $this->url];
    }
}
