<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketEventMailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommentsAttachmentsAndClosureTest extends TestCase
{
    use RefreshDatabase;

    public function test_internal_comments_are_hidden_from_requester_and_never_notify_them(): void
    {
        Notification::fake();
        Mail::fake();

        $agent = User::factory()->create(['role' => 'agent', 'user_type' => 'internal']);
        $requester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);

        $ticket = Ticket::factory()->create([
            'requester_id' => $requester->id,
            'agent_id' => $agent->id,
            'status' => 'in_progress',
        ]);

        // Agent posts internal note
        $this->actingAs($agent, 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/comments", [
                'message' => 'Confidential internal escalation note.',
                'is_internal' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.is_internal', true);

        Notification::assertNotSentTo($requester, TicketEventMailNotification::class);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $requester->id,
            'ticket_id' => $ticket->id,
        ]);

        // Agent posts public reply
        $this->actingAs($agent, 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/comments", [
                'message' => 'Public update for customer.',
                'is_internal' => false,
            ])
            ->assertCreated();

        // Requester only receives the public reply
        $res = $this->actingAs($requester, 'sanctum')
            ->getJson("/api/v1/tickets/{$ticket->id}/comments")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->assertFalse($res->json('data.0.is_internal'));
        $this->assertEquals('Public update for customer.', $res->json('data.0.message'));
    }

    public function test_attachment_validation_rejects_disallowed_type_and_oversized_files(): void
    {
        Storage::fake('local');

        $requester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);
        $ticket = Ticket::factory()->create([
            'requester_id' => $requester->id,
            'status' => 'open',
        ]);

        // Disallowed executable
        $this->actingAs($requester, 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/attachments", [
                'file' => UploadedFile::fake()->create('script.exe', 100, 'application/octet-stream'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');

        // File > 5MB
        $this->actingAs($requester, 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/attachments", [
                'file' => UploadedFile::fake()->create('oversized.pdf', 5200, 'application/pdf'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    public function test_closed_ticket_locks_comments_and_attachments_and_reopen_resets_timestamps(): void
    {
        Storage::fake('local');
        Notification::fake();
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin', 'user_type' => 'internal']);
        $agent = User::factory()->create(['role' => 'agent', 'user_type' => 'internal']);
        $employee = User::factory()->create(['role' => 'requester', 'user_type' => 'internal']);

        $ticket = Ticket::factory()->create([
            'requester_id' => $employee->id,
            'agent_id' => $agent->id,
            'ticket_scope' => 'internal',
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);

        // Employee closes resolved ticket
        $this->actingAs($employee, 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/close")
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');

        // Subsequent comment or attachment blocked (422)
        $this->actingAs($agent, 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/comments", [
                'message' => 'Trying to comment on closed ticket.',
            ])
            ->assertStatus(422);

        $this->actingAs($employee, 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/attachments", [
                'file' => UploadedFile::fake()->create('log.txt', 10, 'text/plain'),
            ])
            ->assertStatus(422);

        // Reopen requires a note
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/reopen", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('note');

        // Admin reopens closed ticket -> resets timestamps & records history
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tickets/{$ticket->id}/reopen", [
                'note' => 'Issue recurred during morning shift.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'reopened');

        $fresh = $ticket->fresh();
        $this->assertNull($fresh->resolved_at);
        $this->assertNull($fresh->closed_at);
        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'old_status' => 'closed',
            'new_status' => 'reopened',
            'note' => 'Issue recurred during morning shift.',
        ]);
    }
}
