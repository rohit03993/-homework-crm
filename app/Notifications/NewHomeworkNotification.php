<?php

namespace App\Notifications;

use App\Models\Homework;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewHomeworkNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $homework;

    /**
     * Create a new notification instance.
     */
    public function __construct(Homework $homework)
    {
        $this->homework = $homework;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database']; // Only in-app notifications, no email
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New Homework Assignment: ' . $this->homework->title)
            ->greeting('Hello ' . $notifiable->name . '!')
            ->line('A new homework has been uploaded.')
            ->line('**Class:** ' . $this->homework->schoolClass->name)
            ->line('**Title:** ' . $this->homework->title)
            ->action('View Homework', url('/dashboard'))
            ->line('Thank you for using our homework management system!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'homework_id' => $this->homework->id,
            'title' => 'New Homework: ' . $this->homework->title,
            'message' => 'A new homework has been uploaded in ' . $this->homework->schoolClass->name,
        ];
    }
}
