<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\ServiceQuotation;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuotationAndPaymentGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_quotation_math_is_computed_server_side_and_draft_pending_admin_hidden_from_requester(): void
    {
        Notification::fake();
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin', 'user_type' => 'internal']);
        $agent = User::factory()->create(['role' => 'agent', 'user_type' => 'internal']);
        $requester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);

        $ticket = Ticket::factory()->create([
            'requester_id' => $requester->id,
            'agent_id' => $agent->id,
            'ticket_scope' => 'external',
            'status' => 'in_progress',
        ]);

        // Draft quotation is invisible to requester
        ServiceQuotation::factory()->create([
            'ticket_id' => $ticket->id,
            'prepared_by' => $agent->id,
            'status' => 'draft',
            'total_amount' => 999,
        ]);

        // Client tampers with subtotal / total_amount -> server recalculates strictly: (2*1500 + 1*500) - 200 = 3300
        $quoteRes = $this->actingAs($agent, 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/quotations", [
                'items' => [
                    ['description' => 'Cisco SFP Module', 'quantity' => 2, 'unit_price' => 1500],
                    ['description' => 'Labor Configuration', 'quantity' => 1, 'unit_price' => 500],
                ],
                'discount' => 200,
                'subtotal' => 1.00,
                'total_amount' => 1.00,
                'valid_until' => now()->addDays(7)->toDateString(),
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending_admin');

        $this->assertEquals(3500.0, (float) $quoteRes->json('data.subtotal'));
        $this->assertEquals(3300.0, (float) $quoteRes->json('data.total_amount'));

        // Requester sees neither 'draft' nor 'pending_admin' quotations
        $this->actingAs($requester, 'sanctum')
            ->getJson("/api/v1/tickets/{$ticket->id}/quotations")
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // After Admin approves, requester can view it
        $quotationId = $quoteRes->json('data.id');
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/quotations/{$quotationId}/admin-approve", ['action' => 'approve'])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_customer');

        $this->actingAs($requester, 'sanctum')
            ->getJson("/api/v1/tickets/{$ticket->id}/quotations")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_payment_gate_locks_external_resolution_until_admin_verifies_while_internal_resolves_freely(): void
    {
        Storage::fake('local');
        Notification::fake();
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin', 'user_type' => 'internal']);
        $agent = User::factory()->create(['role' => 'agent', 'user_type' => 'internal']);
        $externalRequester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);
        $internalEmployee = User::factory()->create(['role' => 'requester', 'user_type' => 'internal']);

        $externalTicket = Ticket::factory()->create([
            'requester_id' => $externalRequester->id,
            'agent_id' => $agent->id,
            'ticket_scope' => 'external',
            'status' => 'in_progress',
        ]);

        $internalTicket = Ticket::factory()->create([
            'requester_id' => $internalEmployee->id,
            'agent_id' => $agent->id,
            'ticket_scope' => 'internal',
            'status' => 'in_progress',
        ]);

        // Unpaid external ticket cannot resolve (422)
        $this->actingAs($agent, 'sanctum')
            ->postJson("/api/v1/tickets/{$externalTicket->id}/resolve", [
                'root_cause' => 'Hardware failure.',
                'resolution_notes' => 'Replaced failed NIC card.',
            ])
            ->assertStatus(422);

        $quotation = ServiceQuotation::factory()->create([
            'ticket_id' => $externalTicket->id,
            'prepared_by' => $agent->id,
            'approved_by' => $admin->id,
            'subtotal' => 2500,
            'discount' => 0,
            'total_amount' => 2500,
            'status' => 'pending_customer',
        ]);

        $this->actingAs($externalRequester, 'sanctum')
            ->patchJson("/api/v1/quotations/{$quotation->id}/customer-respond", ['action' => 'approve'])
            ->assertOk();

        // Customer submits payment proof -> MUST stay 'pending_verification', NEVER 'paid'
        $payRes = $this->actingAs($externalRequester, 'sanctum')
            ->postJson("/api/v1/tickets/{$externalTicket->id}/payments", [
                'payment_method' => 'telebirr',
                'transaction_reference' => 'TB-GATE-991',
                'proof_file' => UploadedFile::fake()->create('receipt.pdf', 120, 'application/pdf'),
                'payment_status' => 'paid',
            ])
            ->assertCreated()
            ->assertJsonPath('data.payment_status', 'pending_verification');

        $paymentId = $payRes->json('data.id');

        // Still locked while 'pending_verification' -> 422
        $this->actingAs($agent, 'sanctum')
            ->postJson("/api/v1/tickets/{$externalTicket->id}/resolve", [
                'root_cause' => 'Hardware failure.',
                'resolution_notes' => 'Replaced failed NIC card.',
            ])
            ->assertStatus(422);

        // Admin verifies payment -> unlocks external ticket
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/payments/{$paymentId}/verify", ['action' => 'verify'])
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'paid');

        $this->actingAs($agent, 'sanctum')
            ->postJson("/api/v1/tickets/{$externalTicket->id}/resolve", [
                'root_cause' => 'Hardware failure.',
                'resolution_notes' => 'Replaced failed NIC card.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved');

        // Internal ticket resolves without any payment record
        $this->actingAs($agent, 'sanctum')
            ->postJson("/api/v1/tickets/{$internalTicket->id}/resolve", [
                'root_cause' => 'Expired domain password.',
                'resolution_notes' => 'Reset Active Directory credentials.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved');
    }
}
