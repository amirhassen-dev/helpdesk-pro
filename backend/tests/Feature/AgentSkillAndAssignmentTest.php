<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AgentSkillAndAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_agent_creation_commits_transaction_and_rolls_back_on_invalid_category(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'user_type' => 'internal']);
        $category = Category::factory()->create(['name' => 'Cloud Infra']);

        // Invalid category fails validation and creates no orphan user or profile
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/agents', [
                'name' => 'Orphan Agent',
                'email' => 'orphan@helpdesk.local',
                'phone' => '+251911001122',
                'password' => 'SecretPass123!',
                'specialization_title' => 'Cloud Architect',
                'skill_level' => 'senior',
                'max_active_tickets' => 5,
                'category_ids' => [999999],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category_ids.0']);

        $this->assertDatabaseMissing('users', ['email' => 'orphan@helpdesk.local']);

        // Valid creation persists user, agent_profile, and agent_category pivot cleanly
        $createRes = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/agents', [
                'name' => 'Yared Solomon',
                'email' => 'yared.cloud@helpdesk.local',
                'phone' => '+251911223344',
                'password' => 'SecretPass123!',
                'specialization_title' => 'Cloud Engineer',
                'skill_level' => 'senior',
                'max_active_tickets' => 6,
                'category_ids' => [$category->id],
            ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'agent')
            ->assertJsonPath('data.user_type', 'internal')
            ->assertJsonPath('data.agent_profile.specialization_title', 'Cloud Engineer');

        $agentId = $createRes->json('data.id');
        $this->assertDatabaseHas('agent_profiles', ['user_id' => $agentId]);
        $this->assertDatabaseHas('agent_category', [
            'agent_id' => $agentId,
            'category_id' => $category->id,
        ]);
    }

    public function test_matching_agents_sorts_recommended_by_lowest_active_ticket_count(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'user_type' => 'internal']);
        $requester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);
        $networkCat = Category::factory()->create(['name' => 'Network Security']);
        $printerCat = Category::factory()->create(['name' => 'Printers']);

        $busyAgent = User::factory()->create(['name' => 'Busy Agent', 'role' => 'agent', 'user_type' => 'internal']);
        $busyAgent->agentProfile()->create([
            'specialization_title' => 'Network Specialist',
            'skill_level' => 'senior',
            'max_active_tickets' => 10,
            'is_available' => true,
        ]);
        $busyAgent->categories()->sync([$networkCat->id]);

        $freeAgent = User::factory()->create(['name' => 'Free Agent', 'role' => 'agent', 'user_type' => 'internal']);
        $freeAgent->agentProfile()->create([
            'specialization_title' => 'Junior Network Tech',
            'skill_level' => 'junior',
            'max_active_tickets' => 5,
            'is_available' => true,
        ]);
        $freeAgent->categories()->sync([$networkCat->id]);

        $otherAgent = User::factory()->create(['name' => 'Printer Agent', 'role' => 'agent', 'user_type' => 'internal']);
        $otherAgent->agentProfile()->create([
            'specialization_title' => 'Printer Tech',
            'skill_level' => 'mid',
            'max_active_tickets' => 5,
            'is_available' => true,
        ]);
        $otherAgent->categories()->sync([$printerCat->id]);

        // Give Busy Agent 2 active tickets; Free Agent gets 0 active + 1 resolved (ignored)
        Ticket::factory()->count(2)->create([
            'requester_id' => $requester->id,
            'agent_id' => $busyAgent->id,
            'category_id' => $networkCat->id,
            'status' => 'in_progress',
        ]);
        Ticket::factory()->create([
            'requester_id' => $requester->id,
            'agent_id' => $freeAgent->id,
            'category_id' => $networkCat->id,
            'status' => 'resolved',
        ]);

        $res = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/admin/agents/matching?category_id={$networkCat->id}")
            ->assertOk();

        $this->assertCount(2, $res->json('data.recommended'));
        $this->assertEquals($freeAgent->id, $res->json('data.recommended.0.id'));
        $this->assertEquals(0, $res->json('data.recommended.0.active_tickets_count'));
        $this->assertEquals($busyAgent->id, $res->json('data.recommended.1.id'));
        $this->assertEquals(2, $res->json('data.recommended.1.active_tickets_count'));

        $this->assertCount(1, $res->json('data.others'));
        $this->assertEquals($otherAgent->id, $res->json('data.others.0.id'));
    }

    public function test_assigning_inactive_agent_fails_with_422_and_valid_assignment_logs_tables(): void
    {
        Notification::fake();
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin', 'user_type' => 'internal']);
        $requester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);
        $inactiveAgent = User::factory()->create([
            'role' => 'agent',
            'user_type' => 'internal',
            'is_active' => false,
        ]);
        $activeAgent = User::factory()->create([
            'role' => 'agent',
            'user_type' => 'internal',
            'is_active' => true,
        ]);
        $activeAgent->agentProfile()->create([
            'specialization_title' => 'Systems Engineer',
            'skill_level' => 'mid',
            'max_active_tickets' => 5,
            'is_available' => true,
        ]);

        $ticket = Ticket::factory()->create([
            'requester_id' => $requester->id,
            'status' => 'open',
            'agent_id' => null,
        ]);

        // Inactive agent rejected
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/assign", [
                'agent_id' => $inactiveAgent->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['agent_id']);

        // Valid assignment updates ticket and logs assignment + history
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/assign", [
                'agent_id' => $activeAgent->id,
                'note' => 'Matched by domain skill.',
            ])
            ->assertOk()
            ->assertJsonPath('data.agent_id', $activeAgent->id)
            ->assertJsonPath('data.status', 'assigned');

        $this->assertDatabaseHas('ticket_assignments', [
            'ticket_id' => $ticket->id,
            'agent_id' => $activeAgent->id,
            'assigned_by' => $admin->id,
            'note' => 'Matched by domain skill.',
        ]);

        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'old_status' => 'open',
            'new_status' => 'assigned',
            'changed_by' => $admin->id,
        ]);
    }
}
