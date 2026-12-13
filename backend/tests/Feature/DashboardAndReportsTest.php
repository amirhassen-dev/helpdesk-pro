<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_counts_only_paid_payments_as_verified_revenue(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'user_type' => 'internal']);
        $requester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);

        $tickets = Ticket::factory()->count(4)->create([
            'requester_id' => $requester->id,
            'ticket_scope' => 'external',
            'status' => 'in_progress',
        ]);

        Payment::factory()->create([
            'ticket_id' => $tickets[0]->id,
            'total_amount' => 3500.00,
            'payment_method' => 'telebirr',
            'payment_status' => 'paid',
            'verified_by' => $admin->id,
            'paid_at' => now(),
        ]);

        Payment::factory()->create([
            'ticket_id' => $tickets[1]->id,
            'total_amount' => 2000.00,
            'payment_status' => 'unpaid',
        ]);

        Payment::factory()->create([
            'ticket_id' => $tickets[2]->id,
            'total_amount' => 4500.00,
            'payment_status' => 'pending_verification',
        ]);

        Payment::factory()->create([
            'ticket_id' => $tickets[3]->id,
            'total_amount' => 1500.00,
            'payment_status' => 'rejected',
        ]);

        $res = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.kpis.total_tickets', 4)
            ->assertJsonPath('data.kpis.pending_payments_count', 1);

        $this->assertEquals(3500.0, (float) $res->json('data.kpis.total_verified_revenue'));
    }

    public function test_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'user_type' => 'internal',
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/users/{$admin->id}/status", [
                'is_active' => false,
            ])
            ->assertStatus(422);

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'is_active' => true,
        ]);
    }

    public function test_revenue_csv_export_returns_200_with_text_csv_content_type(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'user_type' => 'internal']);
        $requester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);
        $ticket = Ticket::factory()->create([
            'requester_id' => $requester->id,
            'ticket_scope' => 'external',
        ]);

        Payment::factory()->create([
            'ticket_id' => $ticket->id,
            'total_amount' => 1250.50,
            'payment_method' => 'bank_transfer',
            'payment_status' => 'paid',
            'verified_by' => $admin->id,
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->get('/api/v1/admin/reports/export?type=revenue')
            ->assertOk();

        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $csvContent = $response->streamedContent();
        $this->assertStringContainsString('BANK_TRANSFER', $csvContent);
        $this->assertStringContainsString('1250.50', $csvContent);
    }
}
