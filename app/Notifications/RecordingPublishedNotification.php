<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RecordingPublishedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $workshopTitle,
        public readonly string $recordingTitle,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("New Recording Available: {$this->recordingTitle}")
            ->greeting('A new workshop replay is ready!')
            ->line("The recording \"{$this->recordingTitle}\" for {$this->workshopTitle} is now available in your Parent Portal.")
            ->action('Watch in Parent Portal', url('/dashboard'));
    }
}
