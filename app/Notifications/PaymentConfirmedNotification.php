<?php

namespace App\Notifications;

use App\Models\Enrollment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentConfirmedNotification extends Notification implements ShouldQueue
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
            ->subject("Enrollment Confirmed: {$workshopTitle}")
            ->greeting('Welcome to Our Learning Corner!')
            ->line("Your payment for {$workshopTitle} has been confirmed.")
            ->line('Your next step is to complete the short screening form in your Parent Portal so Teacher Jacq can match your family to the right cohort.')
            ->action('Complete Screening Form', url('/dashboard'));
    }
}
