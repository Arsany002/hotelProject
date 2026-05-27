<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SendEmailNotification extends Notification
{
    private $details;
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct($details)
    {
        $this->details = $details;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $mail = new MailMessage();

        // 1. Dynamic Greeting
        $mail->greeting($this->details['greeting'])
            // 2. Dynamic Body
            ->line($this->details['body']);

        // 3. Optional Action Button
        if (!empty($this->details['action_text']) && !empty($this->details['action_url'])) {
            $mail->action($this->details['action_text'], $this->details['action_url']);
        }

        // 4. Dynamic Closing Line
        $mail->line($this->details['end_line']);

        return $mail;
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
