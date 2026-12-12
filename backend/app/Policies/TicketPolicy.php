<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Ticket $ticket): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'agent') {
            return (int) $ticket->agent_id === (int) $user->id;
        }

        return (int) $ticket->requester_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['requester', 'admin'], true);
    }

    public function update(User $user, Ticket $ticket): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'requester') {
            return (int) $ticket->requester_id === (int) $user->id
                && $ticket->status === 'open';
        }

        return false;
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->role === 'admin';
    }

    public function manageTechnicalWork(User $user, Ticket $ticket): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        return $user->role === 'agent' && (int) $ticket->agent_id === (int) $user->id;
    }
}
