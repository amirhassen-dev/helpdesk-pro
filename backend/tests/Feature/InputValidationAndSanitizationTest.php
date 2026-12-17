<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ServiceQuotation;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InputValidationAndSanitizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_422_response_uses_consistent_json_format_and_validates_name_phone_and_password(): void
    {
        $invalidRes = $this->postJson('/api/v1/auth/register', [
            'name' => 'Abebe123 @',
            'email' => 'INVALID-EMAIL',
            'phone' => '0811223344',
            'password' => 'weakpass',
            'password_confirmation' => 'mismatch',
            'customer_type' => 'individual',
        ]);

        $invalidRes->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Please correct the highlighted errors.')
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'password'])
            ->assertJsonPath(
                'errors.phone.0',
                'Please enter a valid Ethiopian (+2519/7..., 09/07...) or international phone number.'
            );

        // Supports Unicode (English + Ethiopic/Amharic) names, hyphens, apostrophes, and Ethiopian 09... normalization.
        $validRes = $this->postJson('/api/v1/auth/register', [
            'name' => "  አበበ   O'Connor-Bikila  ",
            'email' => '  Abebe.User@Example.COM  ',
            'phone' => '0911-22-33-44',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'customer_type' => 'individual',
        ]);

        $validRes->assertCreated()
            ->assertJsonPath('user.name', "አበበ O'Connor-Bikila")
            ->assertJsonPath('user.email', 'abebe.user@example.com')
            ->assertJsonPath('user.phone', '+251911223344');

        // Also allows international E.164 and Ethiopian 07... format
        $intlRes = $this->postJson('/api/v1/auth/register', [
            'name' => 'John Doe',
            'email' => 'john.intl@example.com',
            'phone' => '+14155552671',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'customer_type' => 'individual',
        ]);

        $intlRes->assertCreated()
            ->assertJsonPath('user.phone', '+14155552671');
    }

    public function test_tickets_and_agents_sanitize_html_and_enforce_active_categories_and_bounds(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'user_type' => 'internal', 'is_active' => true]);
        $requester = User::factory()->create(['is_active' => true]);
        $activeCat = Category::create(['name' => 'Hardware', 'is_active' => true]);
        $inactiveCat = Category::create(['name' => 'Legacy', 'is_active' => false]);

        // Inactive category and too-high max_active_tickets (>50) rejected for Agent
        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/admin/agents', [
            'name' => 'Valid Agent',
            'email' => 'agent.test@example.com',
            'phone' => '0711223344',
            'password' => 'StrongPass123!',
            'specialization_title' => 'IT',
            'skill_level' => 'senior',
            'max_active_tickets' => 75,
            'category_ids' => [$inactiveCat->id],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['specialization_title', 'max_active_tickets', 'category_ids.0']);

        // Create ticket with unsafe script HTML + whitespace + local 07... phone
        $ticketRes = $this->actingAs($requester, 'sanctum')->postJson('/api/v1/tickets', [
            'title' => '  <b>Server</b>   Printer   Failure  ',
            'description' => '<script>alert(1)</script>Our office laser printer jams on every tray 2 print job.',
            'category_id' => $activeCat->id,
            'priority' => 'high',
            'contact_phone' => '0712 345 678',
        ]);

        $ticketRes->assertCreated()
            ->assertJsonPath('data.title', 'Server Printer Failure')
            ->assertJsonPath('data.contact_phone', '+251712345678')
            ->assertJsonPath('data.description', 'alert(1)Our office laser printer jams on every tray 2 print job.');

        // Too-short title/description rejected on ticket store
        $this->actingAs($requester, 'sanctum')->postJson('/api/v1/tickets', [
            'title' => 'Hi',
            'description' => 'Too short',
            'category_id' => $activeCat->id,
            'priority' => 'medium',
            'contact_phone' => '+251911001122',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'description']);
    }

    public function test_quotations_payments_appointments_and_work_logs_enforce_enterprise_rules(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'user_type' => 'internal', 'is_active' => true]);
        $agent = User::factory()->create(['role' => 'agent', 'user_type' => 'internal', 'is_active' => true]);
        $requester = User::factory()->create(['is_active' => true]);
        $category = Category::create(['name' => 'Network', 'is_active' => true]);

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-99001',
            'requester_id' => $requester->id,
            'agent_id' => $agent->id,
            'category_id' => $category->id,
            'ticket_scope' => 'external',
            'title' => 'Core router intermittent drops',
            'description' => 'Core branch router drops packets every 10 minutes during peak traffic.',
            'priority' => 'high',
            'status' => 'in_progress',
            'support_method' => 'physical',
            'support_method_reason' => 'Physical hardware inspection required on site.',
            'contact_phone' => '+251911000999',
        ]);

        // Quotation discount exceeding subtotal rejected on create
        $this->actingAs($agent, 'sanctum')->postJson("/api/v1/tickets/{$ticket->id}/quotations", [
            'items' => [
                ['description' => 'Router diagnostics', 'quantity' => 1, 'unit_price' => 500],
            ],
            'discount' => 600,
            'valid_until' => now()->addDays(3)->toDateString(),
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['discount']);

        // Valid quotation created, then Admin tries discount > subtotal -> 422
        $createQ = $this->actingAs($agent, 'sanctum')->postJson("/api/v1/tickets/{$ticket->id}/quotations", [
            'items' => [
                ['description' => 'Router diagnostics', 'quantity' => 1, 'unit_price' => 500],
            ],
            'discount' => 50,
            'valid_until' => now()->addDays(3)->toDateString(),
        ])->assertCreated();

        $quotationId = $createQ->json('data.id');
        /** @var ServiceQuotation $quotation */
        $quotation = ServiceQuotation::findOrFail($quotationId);
        $this->assertSame('450.00', (string) $quotation->total_amount);

        $this->actingAs($admin, 'sanctum')->patchJson("/api/v1/quotations/{$quotationId}/admin-approve", [
            'action' => 'approve',
            'discount' => 900,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['discount']);

        // Approve validly & requester approves -> test invalid transaction_reference regex
        $this->actingAs($admin, 'sanctum')->patchJson("/api/v1/quotations/{$quotationId}/admin-approve", [
            'action' => 'approve',
        ])->assertOk();

        $this->actingAs($requester, 'sanctum')->patchJson("/api/v1/quotations/{$quotationId}/customer-respond", [
            'action' => 'approve',
        ])->assertOk();

        $this->actingAs($requester, 'sanctum')->postJson("/api/v1/tickets/{$ticket->id}/payments", [
            'payment_method' => 'online',
            'transaction_reference' => 'BAD REF $$$',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['transaction_reference']);

        // Work log minutes max:1440 and min description check
        $this->actingAs($agent, 'sanctum')->postJson("/api/v1/tickets/{$ticket->id}/work-logs", [
            'work_type' => 'physical',
            'time_spent_minutes' => 1500,
            'work_description' => 'Fix',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['time_spent_minutes', 'work_description']);
    }
}
