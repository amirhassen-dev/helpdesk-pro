<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Category;
use App\Models\ServiceLocation;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase5CallLogsDiagnosisAppointmentsTest extends TestCase
{
    use RefreshDatabase;

    private function seedTicketContext(): array
    {
        $admin = User::factory()->create(['role' => 'admin', 'user_type' => 'internal']);
        $agent = User::factory()->create(['role' => 'agent', 'user_type' => 'internal']);
        $otherAgent = User::factory()->create(['role' => 'agent', 'user_type' => 'internal']);
        $requester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);
        $otherRequester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);
        $category = Category::create(['name' => 'Hardware', 'is_active' => true]);

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-00001',
            'requester_id' => $requester->id,
            'agent_id' => $agent->id,
            'category_id' => $category->id,
            'ticket_scope' => 'external',
            'title' => 'Server PSU failure',
            'description' => 'Rack server shuts off under load.',
            'priority' => 'critical',
            'status' => 'assigned',
            'contact_phone' => '+251911223344',
        ]);

        return compact('admin', 'agent', 'otherAgent', 'requester', 'otherRequester', 'category', 'ticket');
    }

    public function test_call_logs_are_restricted_to_assigned_agent_and_admin_and_sorted_desc(): void
    {
        $ctx = $this->seedTicketContext();
        $ticketId = $ctx['ticket']->id;

        // Requester & unassigned Agent blocked from GET & POST
        $this->actingAs($ctx['requester'])->getJson("/api/v1/tickets/{$ticketId}/call-logs")->assertForbidden();
        $this->actingAs($ctx['requester'])->postJson("/api/v1/tickets/{$ticketId}/call-logs", [
            'phone_number' => '+251911223344',
            'call_purpose' => 'diagnosis',
            'call_summary' => 'Unauthorized',
        ])->assertForbidden();
        $this->actingAs($ctx['otherAgent'])->postJson("/api/v1/tickets/{$ticketId}/call-logs", [
            'phone_number' => '+251911223344',
            'call_purpose' => 'diagnosis',
            'call_summary' => 'Unauthorized',
        ])->assertForbidden();

        // Assigned Agent logs 2 calls; newest called_at comes first
        $this->actingAs($ctx['agent'])->postJson("/api/v1/tickets/{$ticketId}/call-logs", [
            'phone_number' => '+251911223344',
            'call_purpose' => 'diagnosis',
            'call_summary' => 'First diagnostic call.',
            'called_at' => now()->subHours(2)->toDateTimeString(),
        ])->assertCreated()->assertJsonPath('success', true);

        $this->actingAs($ctx['admin'])->postJson("/api/v1/tickets/{$ticketId}/call-logs", [
            'phone_number' => '+251911223344',
            'call_purpose' => 'follow_up',
            'call_summary' => 'Admin follow-up call.',
            'called_at' => now()->subMinute()->toDateTimeString(),
        ])->assertCreated();

        $list = $this->actingAs($ctx['agent'])
            ->getJson("/api/v1/tickets/{$ticketId}/call-logs")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertSame('Admin follow-up call.', $list->json('data.0.call_summary'));
        $this->assertSame('First diagnostic call.', $list->json('data.1.call_summary'));
    }

    public function test_diagnosis_authorization_and_status_transition(): void
    {
        $ctx = $this->seedTicketContext();
        $ticketId = $ctx['ticket']->id;

        // Requester & unassigned Agent cannot set diagnosis
        $this->actingAs($ctx['requester'])->patchJson("/api/v1/tickets/{$ticketId}/diagnosis", [
            'support_method' => 'remote',
            'support_method_reason' => 'Requester attempt',
        ])->assertForbidden();

        $this->actingAs($ctx['otherAgent'])->patchJson("/api/v1/tickets/{$ticketId}/diagnosis", [
            'support_method' => 'remote',
            'support_method_reason' => 'Unassigned agent attempt',
        ])->assertForbidden();

        // Assigned Agent records physical support diagnosis
        $this->actingAs($ctx['agent'])->patchJson("/api/v1/tickets/{$ticketId}/diagnosis", [
            'support_method' => 'physical',
            'support_method_reason' => 'Hardware power supply replacement needed onsite.',
        ])->assertOk()
            ->assertJsonPath('data.support_method', 'physical')
            ->assertJsonPath('data.status', 'in_progress');

        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticketId,
            'old_status' => 'assigned',
            'new_status' => 'in_progress',
            'note' => 'Diagnosis completed: physical',
        ]);
    }

    public function test_service_locations_crud_and_requester_locations_lookup(): void
    {
        $ctx = $this->seedTicketContext();
        $ticketId = $ctx['ticket']->id;

        // Requester creates a service location
        $createRes = $this->actingAs($ctx['requester'])->postJson('/api/v1/service-locations', [
            'city' => 'Addis Ababa',
            'sub_city' => 'Bole',
            'woreda' => '03',
            'house_number' => 'A-12',
            'address' => 'Bole Medhanialem Main Rd',
            'additional_information' => '2nd Floor',
        ])->assertCreated()->assertJsonPath('data.city', 'Addis Ababa');

        $locationId = $createRes->json('data.id');

        // Other requester cannot update or delete it
        $this->actingAs($ctx['otherRequester'])->putJson("/api/v1/service-locations/{$locationId}", [
            'city' => 'Hawassa',
            'sub_city' => 'Tabor',
            'address' => 'Tampered',
        ])->assertForbidden();

        $this->actingAs($ctx['otherRequester'])->deleteJson("/api/v1/service-locations/{$locationId}")->assertForbidden();

        // Assigned Agent & Admin can fetch ticket requester's locations; Requester & unassigned Agent get 403
        $this->actingAs($ctx['requester'])->getJson("/api/v1/tickets/{$ticketId}/requester-locations")->assertForbidden();
        $this->actingAs($ctx['otherAgent'])->getJson("/api/v1/tickets/{$ticketId}/requester-locations")->assertForbidden();
        $this->actingAs($ctx['agent'])
            ->getJson("/api/v1/tickets/{$ticketId}/requester-locations")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Owner updates & deletes location
        $this->actingAs($ctx['requester'])->putJson("/api/v1/service-locations/{$locationId}", [
            'city' => 'Addis Ababa',
            'sub_city' => 'Kirkos',
            'address' => 'Olympia Area',
        ])->assertOk()->assertJsonPath('data.sub_city', 'Kirkos');

        $this->actingAs($ctx['requester'])->deleteJson("/api/v1/service-locations/{$locationId}")->assertOk();
        $this->assertDatabaseMissing('service_locations', ['id' => $locationId]);
    }

    public function test_appointments_workflow_guards_reschedule_status_transitions_and_today_endpoint(): void
    {
        $ctx = $this->seedTicketContext();
        $ticketId = $ctx['ticket']->id;

        $requesterLoc = ServiceLocation::create([
            'user_id' => $ctx['requester']->id,
            'city' => 'Addis Ababa',
            'sub_city' => 'Bole',
            'address' => 'Bole Atlas',
        ]);

        $otherLoc = ServiceLocation::create([
            'user_id' => $ctx['otherRequester']->id,
            'city' => 'Addis Ababa',
            'sub_city' => 'Yeka',
            'address' => 'Other User Location',
        ]);

        // Guard: cannot schedule appointment before physical diagnosis
        $this->actingAs($ctx['agent'])->postJson("/api/v1/tickets/{$ticketId}/appointments", [
            'service_location_id' => $requesterLoc->id,
            'appointment_date' => now()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:30',
        ])->assertStatus(422);

        // Diagnose as remote -> still blocked with 422
        $this->actingAs($ctx['agent'])->patchJson("/api/v1/tickets/{$ticketId}/diagnosis", [
            'support_method' => 'remote',
            'support_method_reason' => 'Trying remote first.',
        ])->assertOk();

        $this->actingAs($ctx['agent'])->postJson("/api/v1/tickets/{$ticketId}/appointments", [
            'service_location_id' => $requesterLoc->id,
            'appointment_date' => now()->toDateString(),
            'start_time' => '10:00',
        ])->assertStatus(422);

        // Update diagnosis to physical
        $this->actingAs($ctx['agent'])->patchJson("/api/v1/tickets/{$ticketId}/diagnosis", [
            'support_method' => 'physical',
            'support_method_reason' => 'Requires onsite hardware swap.',
        ])->assertOk();

        // Cannot use another user's service_location_id
        $this->actingAs($ctx['agent'])->postJson("/api/v1/tickets/{$ticketId}/appointments", [
            'service_location_id' => $otherLoc->id,
            'appointment_date' => now()->toDateString(),
            'start_time' => '10:00',
        ])->assertStatus(422)->assertJsonValidationErrors(['service_location_id']);

        // Schedule valid physical appointment for today
        $createAppt = $this->actingAs($ctx['agent'])->postJson("/api/v1/tickets/{$ticketId}/appointments", [
            'service_location_id' => $requesterLoc->id,
            'appointment_date' => now()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:30',
            'notes' => 'Bring replacement PSU.',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'requested');

        $apptId = $createAppt->json('data.id');

        // Ticket transitioned to waiting_for_visit
        $this->assertDatabaseHas('tickets', [
            'id' => $ticketId,
            'status' => 'waiting_for_visit',
        ]);

        // Deleting a service location referenced by an appointment returns 422
        $this->actingAs($ctx['requester'])->deleteJson("/api/v1/service-locations/{$requesterLoc->id}")->assertStatus(422);

        // Today's appointments endpoint returns it for assigned agent only
        $this->actingAs($ctx['agent'])
            ->getJson('/api/v1/agent/appointments/today')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $apptId);

        $this->actingAs($ctx['otherAgent'])
            ->getJson('/api/v1/agent/appointments/today')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Agent reschedules appointment via PUT
        $this->actingAs($ctx['agent'])->putJson("/api/v1/appointments/{$apptId}", [
            'service_location_id' => $requesterLoc->id,
            'appointment_date' => now()->toDateString(),
            'start_time' => '14:00',
            'end_time' => '15:30',
            'notes' => 'Moved to afternoon slot.',
        ])->assertOk()->assertJsonPath('data.status', 'rescheduled');

        // Role guards on PATCH /appointments/{id}/status
        $this->actingAs($ctx['requester'])->patchJson("/api/v1/appointments/{$apptId}/status", [
            'status' => 'completed',
        ])->assertForbidden();

        $this->actingAs($ctx['agent'])->patchJson("/api/v1/appointments/{$apptId}/status", [
            'status' => 'confirmed',
        ])->assertForbidden();

        // Requester confirms appointment
        $this->actingAs($ctx['requester'])->patchJson("/api/v1/appointments/{$apptId}/status", [
            'status' => 'confirmed',
        ])->assertOk()->assertJsonPath('data.status', 'confirmed');

        // Agent completes appointment -> removed from today's active appointments
        $this->actingAs($ctx['agent'])->patchJson("/api/v1/appointments/{$apptId}/status", [
            'status' => 'completed',
        ])->assertOk()->assertJsonPath('data.status', 'completed');

        $this->actingAs($ctx['agent'])
            ->getJson('/api/v1/agent/appointments/today')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Cannot transition a completed appointment further
        $this->actingAs($ctx['requester'])->patchJson("/api/v1/appointments/{$apptId}/status", [
            'status' => 'cancelled',
        ])->assertStatus(422);

        // Requester can view ticket appointments
        $this->actingAs($ctx['requester'])
            ->getJson("/api/v1/tickets/{$ticketId}/appointments")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->assertInstanceOf(Appointment::class, Appointment::find($apptId));
    }
}
