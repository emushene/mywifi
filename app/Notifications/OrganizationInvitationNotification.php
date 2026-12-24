<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrganizationInvitationNotification extends Notification
{
    public function __construct(
        public string $organizationName,
        public string $inviteToken
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('You are invited to '.$this->organizationName)
            ->greeting('You have been invited to the SwordTech client portal.')
            ->line('Join '.$this->organizationName.' to help manage its Wi-Fi locations and routers.')
            ->action('Create your client account', route('portal.register', ['invite' => $this->inviteToken]))
            ->line('This invitation expires in seven days. The account must verify this email address before portal access is enabled.');
    }
}
