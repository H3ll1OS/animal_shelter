<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdoptionApprovedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly int $applicationId,
        public readonly string $petName,
        public readonly string $feeAmount,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Adoption Application Approved — Payment Required')
            ->greeting('Hello,')
            ->line("Your adoption application #{$this->applicationId} for {$this->petName} has been approved.")
            ->line("A PHP {$this->feeAmount} adoption fee is now payable.")
            ->line('Sign in and open My Adoption Requests to view the payment instructions and upload your receipt.')
            ->line('The adoption will be finalized after shelter staff verifies your payment receipt.');
    }
}
