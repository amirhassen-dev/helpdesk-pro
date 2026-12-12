<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Notification as NotificationModel;
use App\Models\Payment;
use App\Models\ServiceQuotation;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketEventMailNotification;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    public function notifyUser(User $recipient, ?Ticket $ticket, string $title, string $message): NotificationModel
    {
        $record = NotificationModel::create([
            'user_id' => $recipient->id,
            'ticket_id' => $ticket?->id,
            'title' => $title,
            'message' => $message,
            'is_read' => false,
        ]);

        try {
            $recipient->notify(new TicketEventMailNotification(
                $title,
                $message,
                $ticket,
                $recipient->role
            ));
        } catch (\Throwable $e) {
            Log::warning('Failed to dispatch email notification.', [
                'user_id' => $recipient->id,
                'ticket_id' => $ticket?->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $record;
    }

    /**
     * @param  iterable<User>  $recipients
     */
    public function notifyUsers(iterable $recipients, ?Ticket $ticket, string $title, string $message): void
    {
        $seen = [];
        foreach ($recipients as $recipient) {
            if (! $recipient instanceof User || isset($seen[$recipient->id])) {
                continue;
            }
            $seen[$recipient->id] = true;
            $this->notifyUser($recipient, $ticket, $title, $message);
        }
    }

    public function notifyNewTicket(Ticket $ticket): void
    {
        $admins = User::where('role', 'admin')->where('is_active', true)->get();

        $this->notifyUsers(
            $admins,
            $ticket,
            "New Ticket Submitted: {$ticket->ticket_number}",
            "A new {$ticket->priority} priority ticket \"{$ticket->title}\" requires assignment."
        );
    }

    public function notifyAgentAssigned(Ticket $ticket, User $agent): void
    {
        $this->notifyUser(
            $agent,
            $ticket,
            "Ticket Assigned: {$ticket->ticket_number}",
            "You have been assigned to \"{$ticket->title}\" ({$ticket->priority} priority)."
        );
    }

    public function notifyQuotationApprovedByAdmin(ServiceQuotation $quotation): void
    {
        $quotation->loadMissing('ticket.requester');
        $ticket = $quotation->ticket;
        $requester = $ticket?->requester;

        if (! $ticket || ! $requester) {
            return;
        }

        $amount = number_format((float) $quotation->total_amount, 2);

        $this->notifyUser(
            $requester,
            $ticket,
            "Quotation Ready for Review: {$ticket->ticket_number}",
            "A service quotation of {$amount} ETB has been approved and is awaiting your response."
        );
    }

    public function notifyPaymentVerified(Payment $payment): void
    {
        $payment->loadMissing(['ticket.requester', 'ticket.agent']);
        $ticket = $payment->ticket;
        if (! $ticket) {
            return;
        }

        $amount = number_format((float) $payment->total_amount, 2);

        if ($ticket->agent) {
            $this->notifyUser(
                $ticket->agent,
                $ticket,
                "Payment Verified — Work Unlocked: {$ticket->ticket_number}",
                "Upfront payment of {$amount} ETB has been verified by Admin. You can proceed with execution and resolution."
            );
        }

        if ($ticket->requester) {
            $this->notifyUser(
                $ticket->requester,
                $ticket,
                "Payment Confirmed & Receipt Ready: {$ticket->ticket_number}",
                "Your payment of {$amount} ETB has been verified. Your official receipt is ready."
            );
        }
    }

    public function notifyPublicComment(Comment $comment, User $author): void
    {
        // Critical privacy rule: NEVER send notifications to Requesters for internal notes
        if ($comment->is_internal) {
            return;
        }

        $comment->loadMissing(['ticket.requester', 'ticket.agent']);
        $ticket = $comment->ticket;
        if (! $ticket) {
            return;
        }

        $recipients = [];

        if ($author->role === 'requester') {
            if ($ticket->agent) {
                $recipients[] = $ticket->agent;
            }
        } else {
            if ($ticket->requester) {
                $recipients[] = $ticket->requester;
            }
            if ($author->role === 'admin' && $ticket->agent && (int) $ticket->agent->id !== (int) $author->id) {
                $recipients[] = $ticket->agent;
            }
        }

        $this->notifyUsers(
            $recipients,
            $ticket,
            "New Reply on {$ticket->ticket_number}",
            "{$author->name} posted a public comment on \"{$ticket->title}\"."
        );
    }

    public function notifyTicketResolved(Ticket $ticket): void
    {
        $ticket->loadMissing('requester');
        if (! $ticket->requester) {
            return;
        }

        $this->notifyUser(
            $ticket->requester,
            $ticket,
            "Ticket Resolved: {$ticket->ticket_number}",
            "Your ticket \"{$ticket->title}\" has been marked resolved. Please confirm the fix or reopen if needed."
        );
    }

    public function notifyTicketClosed(Ticket $ticket): void
    {
        $ticket->loadMissing('agent');
        if (! $ticket->agent) {
            return;
        }

        $this->notifyUser(
            $ticket->agent,
            $ticket,
            "Ticket Closed: {$ticket->ticket_number}",
            "The fix for \"{$ticket->title}\" has been confirmed and the ticket is now closed."
        );
    }

    public function notifyTicketReopened(Ticket $ticket, User $reopenedBy, string $note): void
    {
        $ticket->loadMissing(['requester', 'agent']);
        $recipients = [];

        if ($reopenedBy->role === 'requester') {
            if ($ticket->agent) {
                $recipients[] = $ticket->agent;
            }
        } else {
            if ($ticket->requester) {
                $recipients[] = $ticket->requester;
            }
            if ($reopenedBy->role === 'admin' && $ticket->agent && (int) $ticket->agent->id !== (int) $reopenedBy->id) {
                $recipients[] = $ticket->agent;
            }
        }

        $this->notifyUsers(
            $recipients,
            $ticket,
            "Ticket Reopened: {$ticket->ticket_number}",
            "{$reopenedBy->name} reopened \"{$ticket->title}\". Reason: {$note}"
        );
    }
}
