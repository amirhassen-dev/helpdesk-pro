<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketEventMailNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $title,
        public readonly string $body,
        public readonly ?Ticket $ticket = null,
        public readonly string $recipientRole = 'requester',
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
        $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/');

        $mail = (new MailMessage)
            ->subject($this->title)
            ->greeting('Hello '.($notifiable->name ?? 'User').',')
            ->line($this->body);

        if ($this->ticket) {
            $path = match ($this->recipientRole) {
                'agent' => "/agent/tickets/{$this->ticket->id}",
                'admin' => '/admin/tickets',
                default => "/requester/tickets/{$this->ticket->id}",
            };

            $mail->action("View {$this->ticket->ticket_number}", $frontendUrl.$path);
        }

        return $mail->line('Thank you for using IT Helpdesk Support.');
    }
}
