<?php

namespace Tests\Feature;

use App\Models\ServiceLocation;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiagnosisAndAppointmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_requester_cannot_override_diagnosis_support_method(): void
    {
        $requester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);
        $agent = User::factory()->create(['role' => 'agent', 'user_type' => 'internal']);

        $ticket = Ticket::factory()->create([
            'requester_id' => $requester->id,
            'agent_id' => $agent->id,
            'status' => 'assigned',
        ]);

        $this->actingAs($requester, 'sanctum')
            ->patchJson("/api/v1/tickets/{$ticket->id}/diagnosis", [
                'support_method' => 'physical',
                'support_method_reason' => 'Requester trying to force onsite visit.',
            ])
            ->assertForbidden();
    }

    public function test_assigned_agent_diagnosis_transitions_to_in_progress_and_logs_history(): void
    {
        $requester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);
        $agent = User::factory()->create(['role' => 'agent', 'user_type' => 'internal']);

        $ticket = Ticket::factory()->create([
            'requester_id' => $requester->id,
            'agent_id' => $agent->id,
            'status' => 'assigned',
            'support_method' => null,
        ]);

        $this->actingAs($agent, 'sanctum')
            ->patchJson("/api/v1/tickets/{$ticket->id}/diagnosis", [
                'support_method' => 'physical',
                'support_method_reason' => 'Requires physical inspection of core switch PSU.',
            ])
            ->assertOk()
            ->assertJsonPath('data.support_method', 'physical')
            ->assertJsonPath('data.status', 'in_progress');

        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'old_status' => 'assigned',
            'new_status' => 'in_progress',
            'changed_by' => $agent->id,
        ]);
    }

    public function test_appointment_creation_requires_physical_support_method_and_requester_can_confirm(): void
    {
        $requester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);
        $agent = User::factory()->create(['role' => 'agent', 'user_type' => 'internal']);
        $location = ServiceLocation::factory()->create(['user_id' => $requester->id]);

        // Remote ticket rejects physical visit appointment with 422
        $remoteTicket = Ticket::factory()->create([
            'requester_id' => $requester->id,
            'agent_id' => $agent->id,
            'status' => 'in_progress',
            'support_method' => 'remote',
        ]);

        $this->actingAs($agent, 'sanctum')
            ->postJson("/api/v1/tickets/{$remoteTicket->id}/appointments", [
                'service_location_id' => $location->id,
                'appointment_date' => now()->addDay()->toDateString(),
                'start_time' => '10:00',
            ])
            ->assertStatus(422);

        // Physical ticket accepts appointment and transitions to waiting_for_visit
        $physicalTicket = Ticket::factory()->create([
            'requester_id' => $requester->id,
            'agent_id' => $agent->id,
            'status' => 'in_progress',
            'support_method' => 'physical',
        ]);

        $apptRes = $this->actingAs($agent, 'sanctum')
            ->postJson("/api/v1/tickets/{$physicalTicket->id}/appointments", [
                'service_location_id' => $location->id,
                'appointment_date' => now()->addDay()->toDateString(),
                'start_time' => '10:00',
                'end_time' => '11:30',
                'notes' => 'Bring spare transceiver module.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'requested');

        $appointmentId = $apptRes->json('data.id');
        $this->assertDatabaseHas('tickets', [
            'id' => $physicalTicket->id,
            'status' => 'waiting_for_visit',
        ]);

        // Requester confirms appointment
        $this->actingAs($requester, 'sanctum')
            ->patchJson("/api/v1/appointments/{$appointmentId}/status", [
                'status' => 'confirmed',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');
    }
}
