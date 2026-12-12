<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Category;
use App\Models\Notification as AppNotification;
use App\Models\Payment;
use App\Models\ServiceQuotation;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketEventMailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase7CommentsAttachmentsWorkLogsNotificationsTest extends TestCase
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
        $category = Category::create(['name' => 'Infrastructure', 'is_active' => true]);

        $externalTicket = Ticket::create([
            'ticket_number' => 'TKT-2026-00010',
            'requester_id' => $requester->id,
            'agent_id' => $agent->id,
            'category_id' => $category->id,
            'ticket_scope' => 'external',
            'title' => 'Core firewall failure',
            'description' => 'Intermittent packet loss across branch tunnel.',
            'priority' => 'high',
            'status' => 'in_progress',
            'support_method' => 'remote',
            'contact_phone' => '+251911223344',
        ]);

        $internalTicket = Ticket::create([
            'ticket_number' => 'TKT-2026-00011',
            'requester_id' => $employee->id,
            'agent_id' => $agent->id,
            'category_id' => $category->id,
            'ticket_scope' => 'internal',
            'title' => 'ERP printer spooler issue',
            'description' => 'Accounting printer queue stuck.',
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
            'category',
            'externalTicket',
            'internalTicket'
        );
    }

    public function test_comments_enforce_internal_note_isolation_closed_guard_and_author_permissions(): void
    {
        Notification::fake();
        $ctx = $this->seedContext();
        $ticket = $ctx['externalTicket'];

        // Agent posts an internal note -> NEVER notifies requester
        $internalRes = $this->actingAs($ctx['agent'], 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/comments", [
                'message' => 'Internal debug trace: suspect PSU voltage drop.',
                'is_internal' => true,
            ])
            ->assertCreated();

        $internalId = $internalRes->json('data.id');
        $this->assertTrue($internalRes->json('data.is_internal'));
        Notification::assertNotSentTo($ctx['requester'], TicketEventMailNotification::class);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $ctx['requester']->id,
            'ticket_id' => $ticket->id,
        ]);

        // Agent posts a public reply -> notifies requester
        $this->actingAs($ctx['agent'], 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/comments", [
                'message' => 'We are inspecting the firewall logs now.',
                'is_internal' => false,
            ])
            ->assertCreated();

        Notification::assertSentTo($ctx['requester'], TicketEventMailNotification::class);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $ctx['requester']->id,
            'ticket_id' => $ticket->id,
            'title' => "New Reply on {$ticket->ticket_number}",
        ]);

        // Requester tries to post with is_internal = true -> forced to false
        $reqComment = $this->actingAs($ctx['requester'], 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/comments", [
                'message' => 'Thanks for checking quickly.',
                'is_internal' => true,
            ])
            ->assertCreated();

        $this->assertFalse($reqComment->json('data.is_internal'));

        // Requester only receives public comments
        $reqIndex = $this->actingAs($ctx['requester'], 'sanctum')
            ->getJson("/api/v1/tickets/{$ticket->id}/comments")
            ->assertOk();

        $this->assertCount(2, $reqIndex->json('data'));
        foreach ($reqIndex->json('data') as $row) {
            $this->assertFalse($row['is_internal']);
        }

        // Agent & Admin see all 3 comments (including internal)
        $this->actingAs($ctx['agent'], 'sanctum')
            ->getJson("/api/v1/tickets/{$ticket->id}/comments")
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->actingAs($ctx['admin'], 'sanctum')
            ->getJson("/api/v1/tickets/{$ticket->id}/comments")
            ->assertOk()
            ->assertJsonCount(3, 'data');

        // Another requester is blocked via IDOR
        $this->actingAs($ctx['otherRequester'], 'sanctum')
            ->getJson("/api/v1/tickets/{$ticket->id}/comments")
            ->assertForbidden();

        // Only author or admin can edit
        $this->actingAs($ctx['requester'], 'sanctum')
            ->putJson("/api/v1/comments/{$internalId}", ['message' => 'Tamper attempt'])
            ->assertForbidden();

        $this->actingAs($ctx['agent'], 'sanctum')
            ->putJson("/api/v1/comments/{$internalId}", ['message' => 'Updated internal note.'])
            ->assertOk()
            ->assertJsonPath('data.message', 'Updated internal note.');

        // Closed ticket rejects comment creation, edit, and delete
        $ticket->update(['status' => 'closed', 'closed_at' => now()]);

        $this->actingAs($ctx['agent'], 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/comments", ['message' => 'Late reply'])
            ->assertStatus(422);

        $this->actingAs($ctx['agent'], 'sanctum')
            ->putJson("/api/v1/comments/{$internalId}", ['message' => 'Closed edit'])
            ->assertStatus(422);

        $this->actingAs($ctx['agent'], 'sanctum')
            ->deleteJson("/api/v1/comments/{$internalId}")
            ->assertStatus(422);
    }

    public function test_attachments_upload_validation_secure_download_and_delete(): void
    {
        Storage::fake('local');
        $ctx = $this->seedContext();
        $ticket = $ctx['externalTicket'];

        // Reject unsupported file type
        $this->actingAs($ctx['requester'], 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/attachments", [
                'file' => UploadedFile::fake()->create('payload.exe', 100, 'application/octet-stream'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');

        // Reject oversized file (> 5MB)
        $this->actingAs($ctx['requester'], 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/attachments", [
                'file' => UploadedFile::fake()->create('huge.pdf', 6000, 'application/pdf'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');

        // Valid upload stores file in local private storage
        $uploadRes = $this->actingAs($ctx['requester'], 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/attachments", [
                'file' => UploadedFile::fake()->create('diagnostic.txt', 24, 'text/plain'),
            ])
            ->assertCreated();

        $attachmentId = $uploadRes->json('data.id');
        $attachment = Attachment::findOrFail($attachmentId);
        $this->assertStringStartsWith('ticket_attachments/', $attachment->file_path);
        Storage::disk('local')->assertExists($attachment->file_path);

        // Authorized participant downloads; stranger gets 403
        $this->actingAs($ctx['agent'], 'sanctum')
            ->get("/api/v1/attachments/{$attachmentId}/download")
            ->assertOk();

        $this->actingAs($ctx['otherRequester'], 'sanctum')
            ->getJson("/api/v1/attachments/{$attachmentId}/download")
            ->assertForbidden();

        // Non-uploader agent cannot delete requester's upload
        $this->actingAs($ctx['agent'], 'sanctum')
            ->deleteJson("/api/v1/attachments/{$attachmentId}")
            ->assertForbidden();

        // Uploader can delete while open
        $this->actingAs($ctx['requester'], 'sanctum')
            ->deleteJson("/api/v1/attachments/{$attachmentId}")
            ->assertOk();

        Storage::disk('local')->assertMissing($attachment->file_path);

        // Closed ticket rejects uploads
        $ticket->update(['status' => 'closed', 'closed_at' => now()]);
        $this->actingAs($ctx['agent'], 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/attachments", [
                'file' => UploadedFile::fake()->image('screen.png'),
            ])
            ->assertStatus(422);
    }

    public function test_work_logs_are_restricted_to_assigned_agent_and_admin_and_sum_minutes(): void
    {
        $ctx = $this->seedContext();
        $ticket = $ctx['externalTicket'];

        // Requester & unassigned agent receive 403
        $this->actingAs($ctx['requester'], 'sanctum')
            ->getJson("/api/v1/tickets/{$ticket->id}/work-logs")
            ->assertForbidden();

        $this->actingAs($ctx['requester'], 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/work-logs", [
                'work_type' => 'remote',
                'time_spent_minutes' => 15,
                'work_description' => 'Not allowed',
            ])
            ->assertForbidden();

        $this->actingAs($ctx['otherAgent'], 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/work-logs", [
                'work_type' => 'remote',
                'time_spent_minutes' => 15,
                'work_description' => 'Unassigned attempt',
            ])
            ->assertForbidden();

        // Assigned agent & admin log work
        $this->actingAs($ctx['agent'], 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/work-logs", [
                'work_type' => 'investigation',
                'time_spent_minutes' => 45,
                'work_description' => 'Captured packet traces across WAN port.',
            ])
            ->assertCreated();

        $this->actingAs($ctx['admin'], 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/work-logs", [
                'work_type' => 'remote',
                'time_spent_minutes' => 30,
                'work_description' => 'Adjusted BGP keepalive timers.',
            ])
            ->assertCreated();

        $indexRes = $this->actingAs($ctx['agent'], 'sanctum')
            ->getJson("/api/v1/tickets/{$ticket->id}/work-logs")
            ->assertOk()
            ->assertJsonPath('data.total_time_spent_minutes', 75);

        $this->assertCount(2, $indexRes->json('data.items'));
    }

    public function test_resolve_close_and_reopen_lifecycle_with_payment_gate_and_histories(): void
    {
        Notification::fake();
        $ctx = $this->seedContext();
        $external = $ctx['externalTicket'];
        $internal = $ctx['internalTicket'];

        // Unpaid external ticket cannot resolve (422)
        $this->actingAs($ctx['agent'], 'sanctum')
            ->postJson("/api/v1/tickets/{$external->id}/resolve", [
                'root_cause' => 'Faulty power adapter.',
                'resolution_notes' => 'Replaced unit and tested link.',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Payment must be verified by Admin before resolving this ticket.');

        // Internal ticket resolves without payment -> notifies requester
        $this->actingAs($ctx['agent'], 'sanctum')
            ->postJson("/api/v1/tickets/{$internal->id}/resolve", [
                'root_cause' => 'Corrupted print spooler queue.',
                'resolution_notes' => 'Cleared spooler directory and restarted service.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved');

        $this->assertNotNull($internal->fresh()->resolved_at);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $ctx['employee']->id,
            'ticket_id' => $internal->id,
            'title' => "Ticket Resolved: {$internal->ticket_number}",
        ]);

        // Employee can reopen while resolved
        $reopenByRequester = $this->actingAs($ctx['employee'], 'sanctum')
            ->postJson("/api/v1/tickets/{$internal->id}/reopen", [
                'note' => 'Queue stalled again after reboot.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'reopened');

        $this->assertNull($reopenByRequester->json('data.resolved_at'));
        $this->assertDatabaseHas('notifications', [
            'user_id' => $ctx['agent']->id,
            'ticket_id' => $internal->id,
            'title' => "Ticket Reopened: {$internal->ticket_number}",
        ]);

        // Re-resolve then close by requester -> notifies agent
        $this->actingAs($ctx['agent'], 'sanctum')
            ->postJson("/api/v1/tickets/{$internal->id}/resolve", [
                'root_cause' => 'Driver memory leak.',
                'resolution_notes' => 'Upgraded Universal PCL driver.',
            ])
            ->assertOk();

        $this->actingAs($ctx['employee'], 'sanctum')
            ->postJson("/api/v1/tickets/{$internal->id}/close")
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');

        $this->assertNotNull($internal->fresh()->closed_at);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $ctx['agent']->id,
            'ticket_id' => $internal->id,
            'title' => "Ticket Closed: {$internal->ticket_number}",
        ]);

        // Requester CANNOT reopen a closed ticket (403)
        $this->actingAs($ctx['employee'], 'sanctum')
            ->postJson("/api/v1/tickets/{$internal->id}/reopen", [
                'note' => 'Trying to reopen closed ticket.',
            ])
            ->assertForbidden();

        // Admin CAN reopen a closed ticket, clearing resolved_at & closed_at
        $this->actingAs($ctx['admin'], 'sanctum')
            ->postJson("/api/v1/tickets/{$internal->id}/reopen", [
                'note' => 'Reopened by management for follow-up.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'reopened');

        $freshInternal = $internal->fresh();
        $this->assertNull($freshInternal->resolved_at);
        $this->assertNull($freshInternal->closed_at);
        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $internal->id,
            'old_status' => 'closed',
            'new_status' => 'reopened',
            'note' => 'Reopened by management for follow-up.',
        ]);
    }

    public function test_notifications_auto_triggers_and_read_endpoints(): void
    {
        Notification::fake();
        $ctx = $this->seedContext();

        // 1. New ticket created -> notifies active admin
        $ticketRes = $this->actingAs($ctx['requester'], 'sanctum')
            ->postJson('/api/v1/tickets', [
                'title' => 'Need firewall rule audit',
                'description' => 'Audit all inbound NAT rules.',
                'category_id' => $ctx['category']->id,
                'priority' => 'high',
                'contact_phone' => '+251911223344',
            ])
            ->assertCreated();

        $ticketId = $ticketRes->json('data.id');
        $ticketNumber = $ticketRes->json('data.ticket_number');

        $this->assertDatabaseHas('notifications', [
            'user_id' => $ctx['admin']->id,
            'ticket_id' => $ticketId,
            'title' => "New Ticket Submitted: {$ticketNumber}",
        ]);

        // 2. Admin assigns agent -> notifies agent
        $this->actingAs($ctx['admin'], 'sanctum')
            ->postJson("/api/v1/tickets/{$ticketId}/assign", [
                'agent_id' => $ctx['agent']->id,
                'note' => 'Urgent security audit.',
            ])
            ->assertOk();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $ctx['agent']->id,
            'ticket_id' => $ticketId,
            'title' => "Ticket Assigned: {$ticketNumber}",
        ]);

        // 3. Agent submits quotation -> Admin approves -> notifies requester
        $quoteRes = $this->actingAs($ctx['agent'], 'sanctum')
            ->postJson("/api/v1/tickets/{$ticketId}/quotations", [
                'items' => [
                    ['description' => 'Audit service', 'quantity' => 1, 'unit_price' => 2500],
                ],
                'discount' => 0,
                'valid_until' => now()->addDays(7)->toDateString(),
            ])
            ->assertCreated();

        $quotationId = $quoteRes->json('data.id');

        $this->actingAs($ctx['admin'], 'sanctum')
            ->patchJson("/api/v1/quotations/{$quotationId}/admin-approve", ['action' => 'approve'])
            ->assertOk();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $ctx['requester']->id,
            'ticket_id' => $ticketId,
            'title' => "Quotation Ready for Review: {$ticketNumber}",
        ]);

        // 4. Customer approves quotation, submits payment, Admin verifies -> notifies both agent & requester
        $this->actingAs($ctx['requester'], 'sanctum')
            ->patchJson("/api/v1/quotations/{$quotationId}/customer-respond", ['action' => 'approve'])
            ->assertOk();

        $payment = Payment::where('ticket_id', $ticketId)->firstOrFail();

        $this->actingAs($ctx['requester'], 'sanctum')
            ->postJson("/api/v1/tickets/{$ticketId}/payments", [
                'payment_method' => 'cash',
            ])
            ->assertCreated();

        $this->actingAs($ctx['admin'], 'sanctum')
            ->patchJson("/api/v1/payments/{$payment->id}/verify", ['action' => 'verify'])
            ->assertOk();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $ctx['agent']->id,
            'ticket_id' => $ticketId,
            'title' => "Payment Verified — Work Unlocked: {$ticketNumber}",
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $ctx['requester']->id,
            'ticket_id' => $ticketId,
            'title' => "Payment Confirmed & Receipt Ready: {$ticketNumber}",
        ]);

        // 5. Notification endpoints (list, ownership, mark single read, mark all read)
        $listRes = $this->actingAs($ctx['requester'], 'sanctum')
            ->getJson('/api/v1/notifications')
            ->assertOk();

        $this->assertEquals(2, $listRes->json('data.unread_count'));
        $firstNotifId = $listRes->json('data.items.0.id');

        // Agent cannot mark requester's notification as read
        $this->actingAs($ctx['agent'], 'sanctum')
            ->patchJson("/api/v1/notifications/{$firstNotifId}/read")
            ->assertForbidden();

        // Requester marks one read
        $this->actingAs($ctx['requester'], 'sanctum')
            ->patchJson("/api/v1/notifications/{$firstNotifId}/read")
            ->assertOk()
            ->assertJsonPath('data.is_read', true);

        $this->actingAs($ctx['requester'], 'sanctum')
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 1);

        // Requester marks all read (doesn't clear admin's or agent's unread notifications)
        $this->actingAs($ctx['requester'], 'sanctum')
            ->patchJson('/api/v1/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 0);

        $this->assertGreaterThan(
            0,
            AppNotification::where('user_id', $ctx['agent']->id)->where('is_read', false)->count()
        );
    }
}
