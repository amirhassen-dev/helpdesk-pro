<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Category;
use App\Models\CustomerOrganization;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4AgentAndTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_agents_toggle_availability_and_fetch_smart_matching(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'user_type' => 'internal']);
        $requester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);

        $networkCat = Category::create(['name' => 'Network', 'is_active' => true]);
        $hardwareCat = Category::create(['name' => 'Hardware', 'is_active' => true]);

        // Non-admin blocked
        $this->actingAs($requester)->getJson('/api/v1/admin/agents')->assertForbidden();
        $this->actingAs($requester)->getJson('/api/v1/admin/categories')->assertForbidden();

        // Admin lists categories
        $this->actingAs($admin)
            ->getJson('/api/v1/admin/categories')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data');

        // Admin creates Agent A (Network, 1 active ticket) and Agent B (Network, 0 active tickets)
        $createResA = $this->actingAs($admin)->postJson('/api/v1/admin/agents', [
            'name' => 'Agent Alpha',
            'email' => 'alpha@helpdesk.local',
            'phone' => '+251911111111',
            'password' => 'AgentPass123!',
            'specialization_title' => 'Network Engineer',
            'skill_level' => 'senior',
            'max_active_tickets' => 5,
            'category_ids' => [$networkCat->id],
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.role', 'agent')
            ->assertJsonPath('data.user_type', 'internal')
            ->assertJsonPath('data.agent_profile.specialization_title', 'Network Engineer');

        $agentAId = $createResA->json('data.id');

        $createResB = $this->actingAs($admin)->postJson('/api/v1/admin/agents', [
            'name' => 'Agent Beta',
            'email' => 'beta@helpdesk.local',
            'phone' => '+251922222222',
            'password' => 'AgentPass123!',
            'specialization_title' => 'Junior Network Tech',
            'skill_level' => 'junior',
            'max_active_tickets' => 4,
            'category_ids' => [$networkCat->id],
        ])->assertCreated();

        $agentBId = $createResB->json('data.id');

        // Create Hardware-only agent (should go to "others" for Network matching)
        $hwAgentRes = $this->actingAs($admin)->postJson('/api/v1/admin/agents', [
            'name' => 'Agent Gamma',
            'email' => 'gamma@helpdesk.local',
            'phone' => '+251933333333',
            'password' => 'AgentPass123!',
            'specialization_title' => 'Hardware Tech',
            'skill_level' => 'mid',
            'max_active_tickets' => 5,
            'category_ids' => [$hardwareCat->id],
        ])->assertCreated();

        $hwAgentId = $hwAgentRes->json('data.id');

        // Give Agent Alpha 1 active ticket + 1 resolved ticket (resolved should NOT count)
        Ticket::create([
            'ticket_number' => 'TKT-2026-00001',
            'requester_id' => $requester->id,
            'agent_id' => $agentAId,
            'category_id' => $networkCat->id,
            'ticket_scope' => 'external',
            'title' => 'Active ticket',
            'description' => 'Active workload test',
            'priority' => 'medium',
            'status' => 'in_progress',
            'contact_phone' => '+251900000000',
        ]);

        Ticket::create([
            'ticket_number' => 'TKT-2026-00002',
            'requester_id' => $requester->id,
            'agent_id' => $agentAId,
            'category_id' => $networkCat->id,
            'ticket_scope' => 'external',
            'title' => 'Resolved ticket',
            'description' => 'Excluded from workload',
            'priority' => 'low',
            'status' => 'resolved',
            'contact_phone' => '+251900000000',
        ]);

        // Matching for Network: Agent Beta (0 active) should come BEFORE Agent Alpha (1 active),
        // and Hardware Agent Gamma should be in "others"
        $matchRes = $this->actingAs($admin)
            ->getJson("/api/v1/admin/agents/matching?category_id={$networkCat->id}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $recommended = $matchRes->json('data.recommended');
        $others = $matchRes->json('data.others');

        $this->assertCount(2, $recommended);
        $this->assertSame($agentBId, $recommended[0]['id']);
        $this->assertSame(0, $recommended[0]['active_tickets_count']);
        $this->assertSame($agentAId, $recommended[1]['id']);
        $this->assertSame(1, $recommended[1]['active_tickets_count']);

        $this->assertCount(1, $others);
        $this->assertSame($hwAgentId, $others[0]['id']);

        // Toggle availability off on Agent Beta -> moves Beta to "others"
        $this->actingAs($admin)
            ->patchJson("/api/v1/admin/agents/{$agentBId}/availability", ['is_available' => false])
            ->assertOk()
            ->assertJsonPath('data.agent_profile.is_available', false);

        $matchAfterToggle = $this->actingAs($admin)
            ->getJson("/api/v1/admin/agents/matching?category_id={$networkCat->id}")
            ->assertOk();

        $this->assertCount(1, $matchAfterToggle->json('data.recommended'));
        $this->assertSame($agentAId, $matchAfterToggle->json('data.recommended.0.id'));
        $this->assertCount(2, $matchAfterToggle->json('data.others'));

        // Update Agent Gamma to also handle Network
        $this->actingAs($admin)
            ->putJson("/api/v1/admin/agents/{$hwAgentId}", [
                'name' => 'Agent Gamma Updated',
                'email' => 'gamma@helpdesk.local',
                'phone' => '+251933333333',
                'specialization_title' => 'Senior Infrastructure',
                'skill_level' => 'senior',
                'max_active_tickets' => 8,
                'category_ids' => [$hardwareCat->id, $networkCat->id],
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Agent Gamma Updated')
            ->assertJsonCount(2, 'data.categories');
    }

    public function test_ticket_creation_policy_idor_and_skill_based_assignment(): void
    {
        $org = CustomerOrganization::create([
            'organization_name' => 'Selam Corp',
            'is_active' => true,
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'user_type' => 'internal']);
        $requester1 = User::factory()->create([
            'role' => 'requester',
            'user_type' => 'external',
            'customer_organization_id' => $org->id,
        ]);
        $requester2 = User::factory()->create([
            'role' => 'requester',
            'user_type' => 'external',
        ]);

        $agent1 = User::factory()->create(['role' => 'agent', 'user_type' => 'internal', 'is_active' => true]);
        AgentProfile::create([
            'user_id' => $agent1->id,
            'specialization_title' => 'Net Tech',
            'skill_level' => 'mid',
            'max_active_tickets' => 5,
            'is_available' => true,
        ]);

        $agent2 = User::factory()->create(['role' => 'agent', 'user_type' => 'internal', 'is_active' => true]);
        AgentProfile::create([
            'user_id' => $agent2->id,
            'specialization_title' => 'Senior Net Tech',
            'skill_level' => 'senior',
            'max_active_tickets' => 6,
            'is_available' => true,
        ]);

        $inactiveAgent = User::factory()->create(['role' => 'agent', 'user_type' => 'internal', 'is_active' => false]);

        $activeCat = Category::create(['name' => 'Network', 'is_active' => true]);
        $inactiveCat = Category::create(['name' => 'Legacy Fax', 'is_active' => false]);

        // Reject inactive category on ticket creation
        $this->actingAs($requester1)->postJson('/api/v1/tickets', [
            'title' => 'Bad category',
            'description' => 'Should fail',
            'category_id' => $inactiveCat->id,
            'contact_phone' => '+251911000111',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['category_id']);

        // Create ticket as Requester 1
        $createRes = $this->actingAs($requester1)->postJson('/api/v1/tickets', [
            'title' => 'VPN tunnel keeps dropping',
            'description' => 'IPSec tunnel drops every hour.',
            'category_id' => $activeCat->id,
            'priority' => 'critical',
            'contact_phone' => '+251911000111',
            'preferred_support_method' => 'no_preference',
            'status' => 'closed', // must be ignored & forced to 'open'
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.ticket_scope', 'external')
            ->assertJsonPath('data.customer_organization_id', $org->id);

        $ticketId = $createRes->json('data.id');
        $expectedPrefix = 'TKT-'.now()->format('Y').'-00001';
        $this->assertSame($expectedPrefix, $createRes->json('data.ticket_number'));

        // Requester 1 can edit while open
        $this->actingAs($requester1)
            ->putJson("/api/v1/tickets/{$ticketId}", ['title' => 'VPN tunnel drops continuously'])
            ->assertOk()
            ->assertJsonPath('data.title', 'VPN tunnel drops continuously');

        // IDOR checks: Requester 2 & unassigned Agent 1 cannot view or update
        $this->actingAs($requester2)->getJson("/api/v1/tickets/{$ticketId}")->assertForbidden();
        $this->actingAs($requester2)->putJson("/api/v1/tickets/{$ticketId}", ['title' => 'Hacked'])->assertForbidden();
        $this->actingAs($agent1)->getJson("/api/v1/tickets/{$ticketId}")->assertForbidden();

        // Non-admin & invalid agent cannot assign
        $this->actingAs($requester1)
            ->postJson("/api/v1/tickets/{$ticketId}/assign", ['agent_id' => $agent1->id])
            ->assertForbidden();

        $this->actingAs($admin)
            ->postJson("/api/v1/tickets/{$ticketId}/assign", ['agent_id' => $inactiveAgent->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['agent_id']);

        $this->actingAs($admin)
            ->postJson("/api/v1/tickets/{$ticketId}/assign", ['agent_id' => $requester2->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['agent_id']);

        // Admin assigns to Agent 1
        $this->actingAs($admin)
            ->postJson("/api/v1/tickets/{$ticketId}/assign", [
                'agent_id' => $agent1->id,
                'note' => 'Assigning to network team.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'assigned')
            ->assertJsonPath('data.agent_id', $agent1->id);

        // Once assigned, Requester 1 cannot edit ticket via PUT
        $this->actingAs($requester1)
            ->putJson("/api/v1/tickets/{$ticketId}", ['title' => 'Too late edit'])
            ->assertForbidden();

        // Assigned Agent 1 can now view ticket; Agent 2 still cannot
        $this->actingAs($agent1)->getJson("/api/v1/tickets/{$ticketId}")->assertOk();
        $this->actingAs($agent2)->getJson("/api/v1/tickets/{$ticketId}")->assertForbidden();

        // Admin reassigns to Agent 2 -> previous TicketAssignment closed (unassigned_at set)
        $this->actingAs($admin)
            ->postJson("/api/v1/tickets/{$ticketId}/assign", [
                'agent_id' => $agent2->id,
                'note' => 'Escalating to senior network tech.',
            ])
            ->assertOk()
            ->assertJsonPath('data.agent_id', $agent2->id);

        $firstAssignment = TicketAssignment::where('ticket_id', $ticketId)->where('agent_id', $agent1->id)->firstOrFail();
        $secondAssignment = TicketAssignment::where('ticket_id', $ticketId)->where('agent_id', $agent2->id)->firstOrFail();
        $this->assertNotNull($firstAssignment->unassigned_at);
        $this->assertNull($secondAssignment->unassigned_at);

        // Agent 2 sees ticket in /api/v1/tickets; Agent 1 no longer sees it
        $this->actingAs($agent2)->getJson('/api/v1/tickets')->assertOk()->assertJsonCount(1, 'data.items');
        $this->actingAs($agent1)->getJson('/api/v1/tickets')->assertOk()->assertJsonCount(0, 'data.items');

        // Agent 2 priority sorting check (critical first)
        $lowTicket = Ticket::create([
            'ticket_number' => 'TKT-'.now()->format('Y').'-00002',
            'requester_id' => $requester1->id,
            'agent_id' => $agent2->id,
            'category_id' => $activeCat->id,
            'ticket_scope' => 'external',
            'title' => 'Low priority check',
            'description' => 'Low',
            'priority' => 'low',
            'status' => 'assigned',
            'contact_phone' => '+251911000111',
        ]);

        $agentTickets = $this->actingAs($agent2)->getJson('/api/v1/tickets')->assertOk();
        $this->assertSame('critical', $agentTickets->json('data.items.0.priority'));
        $this->assertSame($lowTicket->id, $agentTickets->json('data.items.1.id'));
    }
}
