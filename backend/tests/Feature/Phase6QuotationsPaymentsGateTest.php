<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ServiceQuotation;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase6QuotationsPaymentsGateTest extends TestCase
{
    use RefreshDatabase;

    private function seedContext(): array
    {
        $admin = User::factory()->create(['role' => 'admin', 'user_type' => 'internal']);
        $agent = User::factory()->create(['role' => 'agent', 'user_type' => 'internal']);
        $otherAgent = User::factory()->create(['role' => 'agent', 'user_type' => 'internal']);
        $requester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);
        $otherRequester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);
        $employee = User::factory()->create(['role' => 'requester', 'user_type' => 'internal']);
        $category = Category::create(['name' => 'Network', 'is_active' => true]);

        $externalTicket = Ticket::create([
            'ticket_number' => 'TKT-2026-00001',
            'requester_id' => $requester->id,
            'agent_id' => $agent->id,
            'category_id' => $category->id,
            'ticket_scope' => 'external',
            'title' => 'Branch switch replacement',
            'description' => 'Core switch failure.',
            'priority' => 'critical',
            'status' => 'in_progress',
            'support_method' => 'physical',
            'contact_phone' => '+251911223344',
        ]);

        $internalTicket = Ticket::create([
            'ticket_number' => 'TKT-2026-00002',
            'requester_id' => $employee->id,
            'agent_id' => $agent->id,
            'category_id' => $category->id,
            'ticket_scope' => 'internal',
            'title' => 'Internal office Wi-Fi access',
            'description' => 'Internal employee access issue.',
            'priority' => 'medium',
            'status' => 'in_progress',
            'support_method' => 'remote',
            'contact_phone' => '+251911000201',
        ]);

        return compact(
            'admin',
            'agent',
            'otherAgent',
            'requester',
            'otherRequester',
            'employee',
            'externalTicket',
            'internalTicket'
        );
    }

    public function test_full_quotation_payment_proof_verification_and_payment_gate_lifecycle(): void
    {
        Storage::fake('local');
        $ctx = $this->seedContext();
        $ticketId = $ctx['externalTicket']->id;

        // 1. Payment Gate is initially locked on external ticket
        $this->actingAs($ctx['agent'])
            ->getJson("/api/v1/tickets/{$ticketId}")
            ->assertOk()
            ->assertJsonPath('data.is_payment_unlocked', false)
            ->assertJsonPath('data.payment_status', 'unpaid');

        // Resolve blocked while unpaid (422)
        $this->actingAs($ctx['agent'])
            ->postJson("/api/v1/tickets/{$ticketId}/resolve", [
                'root_cause' => 'Defective power supply unit',
                'resolution_notes' => 'Replaced unit with tested spare.',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Payment must be verified by Admin before resolving this ticket.');

        // 2. Requester & unassigned Agent cannot create quotation
        $this->actingAs($ctx['requester'])->postJson("/api/v1/tickets/{$ticketId}/quotations", [
            'valid_until' => now()->addDays(5)->toDateString(),
            'items' => [['description' => 'Test', 'quantity' => 1, 'unit_price' => 100]],
        ])->assertForbidden();

        // 3. Agent submits quotation with tampered client totals -> server computes exact math
        $createQ = $this->actingAs($ctx['agent'])->postJson("/api/v1/tickets/{$ticketId}/quotations", [
            'discount' => 200,
            'subtotal' => 999999, // ignored
            'total_amount' => 1,  // ignored
            'status' => 'approved', // ignored
            'valid_until' => now()->addDays(7)->toDateString(),
            'items' => [
                ['item_type' => 'service', 'description' => 'Diagnostic Fee', 'quantity' => 1, 'unit_price' => 1000],
                ['item_type' => 'labor', 'description' => 'Switch Installation', 'quantity' => 2, 'unit_price' => 750],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.status', 'pending_admin')
            ->assertJsonPath('data.subtotal', 2500)
            ->assertJsonPath('data.discount', 200)
            ->assertJsonPath('data.total_amount', 2300);

        $quotationId = $createQ->json('data.id');

        // 4. Visibility Rule: Requester CANNOT see pending_admin quotation
        $this->actingAs($ctx['requester'])
            ->getJson("/api/v1/tickets/{$ticketId}/quotations")
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Agent & Admin CAN see pending_admin quotation
        $this->actingAs($ctx['agent'])
            ->getJson("/api/v1/tickets/{$ticketId}/quotations")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // 5. Admin queue & approval with discount override (500 -> total 2000)
        $this->actingAs($ctx['requester'])->getJson('/api/v1/admin/quotations')->assertForbidden();
        $this->actingAs($ctx['admin'])
            ->getJson('/api/v1/admin/quotations?status=pending_admin')
            ->assertOk()
            ->assertJsonCount(1, 'data.items');

        $this->actingAs($ctx['admin'])
            ->patchJson("/api/v1/quotations/{$quotationId}/admin-approve", [
                'action' => 'approve',
                'discount' => 500,
                'note' => 'Approved with corporate discount.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_customer')
            ->assertJsonPath('data.total_amount', 2000);

        // Now Requester CAN see it
        $this->actingAs($ctx['requester'])
            ->getJson("/api/v1/tickets/{$ticketId}/quotations")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'pending_customer');

        // 6. Customer responds (non-requester blocked; requester approves -> creates unpaid Payment)
        $this->actingAs($ctx['agent'])
            ->patchJson("/api/v1/quotations/{$quotationId}/customer-respond", ['action' => 'approve'])
            ->assertForbidden();

        $this->actingAs($ctx['requester'])
            ->patchJson("/api/v1/quotations/{$quotationId}/customer-respond", ['action' => 'approve'])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->assertDatabaseHas('payments', [
            'ticket_id' => $ticketId,
            'quotation_id' => $quotationId,
            'payment_status' => 'unpaid',
            'total_amount' => 2000.00,
        ]);

        // 7. Payment submission validation & security rules
        $this->actingAs($ctx['requester'])->postJson("/api/v1/tickets/{$ticketId}/payments", [
            'payment_method' => 'telebirr',
            'transaction_reference' => 'TB-MISSING-FILE',
        ])->assertStatus(422)->assertJsonValidationErrors(['proof_file']);

        $proof1 = UploadedFile::fake()->image('telebirr-receipt.jpg');
        $paySubmit = $this->actingAs($ctx['requester'])->post("/api/v1/tickets/{$ticketId}/payments", [
            'payment_method' => 'telebirr',
            'transaction_reference' => 'TB-2026-1001',
            'proof_file' => $proof1,
            'payment_status' => 'paid', // must be ignored!
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.payment_status', 'pending_verification');

        $paymentId = $paySubmit->json('data.id');
        $tx1Id = $paySubmit->json('data.transactions.0.id');

        // Proof download authorization: Admin & Ticket Requester allowed; Agent & Other Requester 403
        $this->actingAs($ctx['admin'])->get("/api/v1/payment-transactions/{$tx1Id}/proof")->assertOk();
        $this->actingAs($ctx['requester'])->get("/api/v1/payment-transactions/{$tx1Id}/proof")->assertOk();
        $this->actingAs($ctx['agent'])->getJson("/api/v1/payment-transactions/{$tx1Id}/proof")->assertForbidden();
        $this->actingAs($ctx['otherRequester'])->getJson("/api/v1/payment-transactions/{$tx1Id}/proof")->assertForbidden();

        // 8. Admin rejects first proof -> status = rejected, ticket still locked
        $this->actingAs($ctx['admin'])->patchJson("/api/v1/payments/{$paymentId}/verify", [
            'action' => 'reject',
            'rejection_reason' => 'Reference number unreadable.',
        ])->assertOk()
            ->assertJsonPath('data.payment_status', 'rejected')
            ->assertJsonPath('data.transactions.0.verification_status', 'rejected')
            ->assertJsonPath('data.transactions.0.notes', 'Reference number unreadable.');

        // Requester re-submits valid proof -> Admin verifies -> Paid & Unlocked
        $proof2 = UploadedFile::fake()->create('bank-slip.pdf', 120, 'application/pdf');
        $this->actingAs($ctx['requester'])->post("/api/v1/tickets/{$ticketId}/payments", [
            'payment_method' => 'bank_transfer',
            'transaction_reference' => 'CBE-2026-8899',
            'proof_file' => $proof2,
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.payment_status', 'pending_verification');

        $this->actingAs($ctx['admin'])
            ->getJson('/api/v1/admin/payments?payment_status=pending_verification')
            ->assertOk()
            ->assertJsonCount(1, 'data.items');

        $this->actingAs($ctx['admin'])->patchJson("/api/v1/payments/{$paymentId}/verify", [
            'action' => 'verify',
        ])->assertOk()
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.transactions.0.verification_status', 'verified');

        // 9. Payment Gate is now UNLOCKED -> resolve & close succeed
        $this->actingAs($ctx['agent'])
            ->getJson("/api/v1/tickets/{$ticketId}")
            ->assertOk()
            ->assertJsonPath('data.is_payment_unlocked', true)
            ->assertJsonPath('data.payment_status', 'paid');

        $this->actingAs($ctx['agent'])
            ->postJson("/api/v1/tickets/{$ticketId}/resolve", [
                'root_cause' => 'Faulty PSU module',
                'resolution_notes' => 'Replaced switch PSU and verified failover.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved');

        $this->actingAs($ctx['requester'])
            ->postJson("/api/v1/tickets/{$ticketId}/close")
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');
    }

    public function test_internal_ticket_bypasses_payment_gate_and_draft_quotations_stay_hidden(): void
    {
        $ctx = $this->seedContext();
        $internalId = $ctx['internalTicket']->id;

        // Internal ticket is unlocked immediately without quotation/payment
        $this->actingAs($ctx['agent'])
            ->getJson("/api/v1/tickets/{$internalId}")
            ->assertOk()
            ->assertJsonPath('data.is_payment_unlocked', true)
            ->assertJsonPath('data.payment_status', 'not_required');

        $this->actingAs($ctx['agent'])
            ->postJson("/api/v1/tickets/{$internalId}/resolve", [
                'root_cause' => 'DHCP lease exhausted',
                'resolution_notes' => 'Expanded VLAN DHCP pool.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved');

        // Draft quotation remains hidden from requester
        ServiceQuotation::create([
            'ticket_id' => $ctx['externalTicket']->id,
            'prepared_by' => $ctx['agent']->id,
            'subtotal' => 500,
            'discount' => 0,
            'total_amount' => 500,
            'status' => 'draft',
            'valid_until' => now()->addDays(3)->toDateString(),
        ]);

        $this->actingAs($ctx['requester'])
            ->getJson("/api/v1/tickets/{$ctx['externalTicket']->id}/quotations")
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
