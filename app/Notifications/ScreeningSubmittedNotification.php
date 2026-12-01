<?php

namespace App\Notifications;

use App\Models\Enrollment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ScreeningSubmittedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Enrollment $enrollment,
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
        $workshopTitle = $this->enrollment->workshop->title;

        return (new MailMessage)
            ->subject("Screening Form Received: {$workshopTitle}")
            ->greeting('Thank you for completing your screening form!')
            ->line("Teacher Jacq has received your family's communication profile for {$workshopTitle}.")
            ->line('We will review your responses and assign you to a cohort group soon.')
            ->action('View Portal Status', url('/dashboard'));
    }
}
