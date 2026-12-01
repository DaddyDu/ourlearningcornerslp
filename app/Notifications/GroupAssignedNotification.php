<?php

namespace App\Notifications;

use App\Models\Enrollment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GroupAssignedNotification extends Notification implements ShouldQueue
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
        $groupName = $this->enrollment->group->name ?? 'your assigned cohort';

        return (new MailMessage)
            ->subject("Group Assigned: {$workshopTitle}")
            ->greeting('Your cohort group is ready!')
            ->line("Teacher Jacq has reviewed your screening form for {$workshopTitle} and assigned you to {$groupName}.")
            ->line('Your workshop schedule, time-gated Zoom links, handouts, and resources are now unlocked in your Parent Portal.')
            ->action('Open Parent Portal', url('/dashboard'));
    }
}
