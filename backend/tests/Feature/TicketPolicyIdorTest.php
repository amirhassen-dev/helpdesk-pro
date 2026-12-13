<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketPolicyIdorTest extends TestCase
{
    use RefreshDatabase;

    public function test_requester_cannot_view_or_update_another_requesters_ticket(): void
    {
        $requesterA = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);
        $requesterB = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);

        $ticketB = Ticket::factory()->create([
            'requester_id' => $requesterB->id,
            'status' => 'open',
            'title' => 'Requester B Private Issue',
        ]);

        $this->actingAs($requesterA, 'sanctum')
            ->getJson("/api/v1/tickets/{$ticketB->id}")
            ->assertForbidden();

        $this->actingAs($requesterA, 'sanctum')
            ->putJson("/api/v1/tickets/{$ticketB->id}", [
                'title' => 'Unauthorized Tamper',
                'description' => 'Should be blocked.',
            ])
            ->assertForbidden();
    }

    public function test_agent_b_cannot_view_or_modify_ticket_assigned_to_agent_a(): void
    {
        $requester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);
        $agentA = User::factory()->create(['role' => 'agent', 'user_type' => 'internal']);
        $agentB = User::factory()->create(['role' => 'agent', 'user_type' => 'internal']);

        $ticketA = Ticket::factory()->create([
            'requester_id' => $requester->id,
            'agent_id' => $agentA->id,
            'status' => 'assigned',
        ]);

        $this->actingAs($agentB, 'sanctum')
            ->getJson("/api/v1/tickets/{$ticketA->id}")
            ->assertForbidden();

        $this->actingAs($agentB, 'sanctum')
            ->postJson("/api/v1/tickets/{$ticketA->id}/call-logs", [
                'phone_number' => '+251911223344',
                'call_purpose' => 'diagnosis',
                'call_summary' => 'Unauthorized call log attempt.',
            ])
            ->assertForbidden();

        $this->actingAs($agentB, 'sanctum')
            ->postJson("/api/v1/tickets/{$ticketA->id}/work-logs", [
                'work_type' => 'remote',
                'time_spent_minutes' => 15,
                'work_description' => 'Unauthorized work log attempt.',
            ])
            ->assertForbidden();
    }

    public function test_requester_cannot_edit_ticket_once_status_is_no_longer_open(): void
    {
        $requester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);
        $agent = User::factory()->create(['role' => 'agent', 'user_type' => 'internal']);

        $assignedTicket = Ticket::factory()->create([
            'requester_id' => $requester->id,
            'agent_id' => $agent->id,
            'status' => 'assigned',
        ]);

        $this->actingAs($requester, 'sanctum')
            ->putJson("/api/v1/tickets/{$assignedTicket->id}", [
                'title' => 'Edited After Assignment',
                'description' => 'Should be forbidden once assigned.',
            ])
            ->assertForbidden();
    }
}
