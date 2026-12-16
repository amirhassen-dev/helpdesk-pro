<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\Payment;
use App\Models\ServiceQuotation;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaAndRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_twenty_core_tables_exist(): void
    {
        $coreTables = [
            'departments',
            'customer_organizations',
            'categories',
            'users',
            'agent_profiles',
            'agent_category',
            'service_locations',
            'tickets',
            'ticket_assignments',
            'ticket_histories',
            'appointments',
            'work_logs',
            'comments',
            'attachments',
            'call_logs',
            'notifications',
            'service_quotations',
            'quotation_items',
            'payments',
            'payment_transactions',
        ];

        foreach ($coreTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected core table [{$table}] to exist.");
        }
    }

    public function test_seeders_and_eloquent_relationships_work_end_to_end(): void
    {
        $this->seed(DemoDataSeeder::class);

        // User <-> AgentProfile & Categories (Many-to-Many)
        $networkAgent = User::where('email', 'dawit.net@helpdesk.local')->firstOrFail();
        $this->assertNotNull($networkAgent->agentProfile);
        $this->assertSame('Network Technician', $networkAgent->agentProfile->specialization_title);
        $this->assertCount(2, $networkAgent->categories);
        $this->assertTrue($networkAgent->categories->pluck('name')->contains('Network'));

        // Category::agents() filters active agents only
        $networkCategory = Category::where('name', 'Network')->firstOrFail();
        $this->assertTrue($networkCategory->agents->pluck('id')->contains($networkAgent->id));

        // Ticket relationships (requester, agent, quotations, payments, callLogs, appointments)
        $corpTicket = Ticket::where('ticket_number', 'TKT-2026-0002')->firstOrFail();
        $this->assertSame('Hanna Tesfaye', $corpTicket->requester->name);
        $this->assertSame('Dawit Bekele', $corpTicket->agent->name);
        $this->assertSame('Abyssinia Trading PLC', $corpTicket->customerOrganization->organization_name);
        $this->assertNotNull($corpTicket->serviceLocation);
        $this->assertCount(1, $corpTicket->assignments);
        $this->assertCount(4, $corpTicket->histories);
        $this->assertCount(1, $corpTicket->callLogs);
        $this->assertCount(1, $corpTicket->appointments);
        $this->assertCount(2, $corpTicket->comments);
        $this->assertCount(1, $corpTicket->quotations);
        $this->assertCount(1, $corpTicket->payments);
        $this->assertSame('paid', $corpTicket->latestPayment->payment_status);

        /** @var ServiceQuotation $quotation */
        $quotation = $corpTicket->quotations->first();
        $this->assertCount(3, $quotation->items);
        $this->assertSame('4000.00', (string) $quotation->total_amount);

        /** @var Payment $payment */
        $payment = $corpTicket->latestPayment;
        $this->assertCount(1, $payment->transactions);
    }

    public function test_soft_deletes_work_on_users_tickets_and_payments(): void
    {
        $this->seed(DemoDataSeeder::class);

        $ticket = Ticket::where('ticket_number', 'TKT-2026-0002')->firstOrFail();
        $payment = $ticket->latestPayment;
        $user = User::where('email', 'individual@customer.local')->firstOrFail();

        $payment->delete();
        $ticket->delete();
        $user->delete();

        $this->assertSoftDeleted('payments', ['id' => $payment->id]);
        $this->assertSoftDeleted('tickets', ['id' => $ticket->id]);
        $this->assertSoftDeleted('users', ['id' => $user->id]);

        $this->assertNotNull(Payment::withTrashed()->find($payment->id));
        $this->assertNotNull(Ticket::withTrashed()->find($ticket->id));
        $this->assertNotNull(User::withTrashed()->find($user->id));
    }

    public function test_master_data_seeder_seeds_only_admin_categories_and_departments(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertDatabaseHas('users', [
            'email' => 'admin@helpdesk.com',
            'role' => 'admin',
            'user_type' => 'internal',
            'is_active' => true,
        ]);
        $this->assertSame(7, Category::count());
        $this->assertSame(4, Department::count());
        $this->assertSame(0, Ticket::count());
        $this->assertSame(0, Payment::count());
    }
}
