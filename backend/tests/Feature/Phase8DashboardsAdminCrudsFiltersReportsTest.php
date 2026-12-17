<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Category;
use App\Models\CustomerOrganization;
use App\Models\Department;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\ServiceLocation;
use App\Models\ServiceQuotation;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WorkLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class Phase8DashboardsAdminCrudsFiltersReportsTest extends TestCase
{
    use RefreshDatabase;

    private function seedPhase8Scenario(): array
    {
        $deptIt = Department::create(['name' => 'IT Operations', 'is_active' => true]);
        $deptHr = Department::create(['name' => 'Human Resources', 'is_active' => true]);

        $orgAcme = CustomerOrganization::create([
            'organization_name' => 'Acme Holdings',
            'contact_email' => 'support@acme.test',
            'contact_phone' => '+251911550011',
            'address' => 'Bole Sub-City, Addis Ababa',
            'is_active' => true,
        ]);

        $catNetwork = Category::create(['name' => 'Network', 'is_active' => true]);
        $catErp = Category::create(['name' => 'ERP Software', 'is_active' => true]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'user_type' => 'internal',
            'department_id' => $deptIt->id,
        ]);

        $agentA = User::factory()->create([
            'name' => 'Dawit Tadesse',
            'role' => 'agent',
            'user_type' => 'internal',
            'department_id' => $deptIt->id,
        ]);
        $agentA->agentProfile()->create([
            'specialization_title' => 'Senior Network Engineer',
            'skill_level' => 'senior',
            'max_active_tickets' => 10,
            'is_available' => true,
        ]);
        $agentA->categories()->sync([$catNetwork->id]);

        $agentB = User::factory()->create([
            'name' => 'Sara Bekele',
            'role' => 'agent',
            'user_type' => 'internal',
            'department_id' => $deptIt->id,
        ]);
        $agentB->agentProfile()->create([
            'specialization_title' => 'ERP Specialist',
            'skill_level' => 'mid',
            'max_active_tickets' => 8,
            'is_available' => true,
        ]);
        $agentB->categories()->sync([$catErp->id]);

        $externalCustomer = User::factory()->create([
            'role' => 'requester',
            'user_type' => 'external',
            'customer_organization_id' => $orgAcme->id,
            'phone' => '+251911887766',
        ]);

        $internalEmployee = User::factory()->create([
            'role' => 'requester',
            'user_type' => 'internal',
            'department_id' => $deptHr->id,
            'phone' => '+251922334455',
        ]);

        $location = ServiceLocation::create([
            'user_id' => $externalCustomer->id,
            'city' => 'Addis Ababa',
            'sub_city' => 'Bole',
            'address' => 'Cameroon St, Building 4',
        ]);

        // Ticket 1: Unassigned external ticket
        $t1Unassigned = Ticket::create([
            'ticket_number' => 'TKT-2026-00101',
            'requester_id' => $externalCustomer->id,
            'agent_id' => null,
            'category_id' => $catNetwork->id,
            'customer_organization_id' => $orgAcme->id,
            'ticket_scope' => 'external',
            'title' => 'Router WAN Down',
            'description' => 'Primary fiber gateway shows red LOS indicator.',
            'priority' => 'critical',
            'status' => 'open',
            'contact_phone' => '+251911887766',
        ]);

        // Ticket 2: External ticket in progress for Agent A with pending_verification payment (NOT verified revenue yet)
        $t2PendingPay = Ticket::create([
            'ticket_number' => 'TKT-2026-00102',
            'requester_id' => $externalCustomer->id,
            'agent_id' => $agentA->id,
            'category_id' => $catNetwork->id,
            'customer_organization_id' => $orgAcme->id,
            'ticket_scope' => 'external',
            'title' => 'Branch Switch Replacement',
            'description' => 'Replace failed 24-port PoE switch on floor 2.',
            'priority' => 'high',
            'status' => 'in_progress',
            'support_method' => 'physical',
            'contact_phone' => '+251911998877',
        ]);

        Appointment::create([
            'ticket_id' => $t2PendingPay->id,
            'agent_id' => $agentA->id,
            'service_location_id' => $location->id,
            'requested_by' => $agentA->id,
            'appointment_date' => now()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
        ]);

        $qPendingPay = ServiceQuotation::create([
            'ticket_id' => $t2PendingPay->id,
            'prepared_by' => $agentA->id,
            'approved_by' => $admin->id,
            'subtotal' => 4000,
            'discount' => 0,
            'total_amount' => 4000,
            'status' => 'approved',
            'valid_until' => now()->addDays(7)->toDateString(),
        ]);

        $pPending = Payment::create([
            'ticket_id' => $t2PendingPay->id,
            'quotation_id' => $qPendingPay->id,
            'total_amount' => 4000,
            'payment_method' => 'telebirr',
            'payment_status' => 'pending_verification',
            'transaction_reference' => 'TB-PEND-001',
        ]);
        PaymentTransaction::create([
            'payment_id' => $pPending->id,
            'amount' => 4000,
            'transaction_reference' => 'TB-PEND-001',
            'transaction_date' => now(),
            'verification_status' => 'pending',
        ]);

        // Ticket 3: External resolved ticket for Agent A with PAID verified revenue & work log
        $t3PaidResolved = Ticket::create([
            'ticket_number' => 'TKT-2026-00103',
            'requester_id' => $externalCustomer->id,
            'agent_id' => $agentA->id,
            'category_id' => $catNetwork->id,
            'customer_organization_id' => $orgAcme->id,
            'ticket_scope' => 'external',
            'title' => 'VPN Tunnel Reconfiguration',
            'description' => 'Configure IPsec site-to-site VPN tunnel.',
            'priority' => 'low',
            'status' => 'resolved',
            'support_method' => 'remote',
            'contact_phone' => '+251911887766',
            'root_cause' => 'Expired IKEv2 PSK.',
            'resolution_notes' => 'Rotated key and tested failover.',
            'resolved_at' => now(),
        ]);
        // Set created_at 4 hours earlier for deterministic avg_resolution_hours calculation
        Ticket::where('id', $t3PaidResolved->id)->update([
            'created_at' => Carbon::now()->subHours(4),
        ]);

        $qPaid = ServiceQuotation::create([
            'ticket_id' => $t3PaidResolved->id,
            'prepared_by' => $agentA->id,
            'approved_by' => $admin->id,
            'subtotal' => 6500,
            'discount' => 500,
            'total_amount' => 6000,
            'status' => 'approved',
            'valid_until' => now()->addDays(7)->toDateString(),
        ]);

        Payment::create([
            'ticket_id' => $t3PaidResolved->id,
            'quotation_id' => $qPaid->id,
            'total_amount' => 6000,
            'payment_method' => 'bank_transfer',
            'payment_status' => 'paid',
            'transaction_reference' => 'CBE-991122',
            'verified_by' => $admin->id,
            'paid_at' => now(),
        ]);

        WorkLog::create([
            'ticket_id' => $t3PaidResolved->id,
            'user_id' => $agentA->id,
            'work_description' => 'Diagnosed IPsec phase-2 mismatch and rotated keys.',
            'work_type' => 'remote',
            'time_spent_minutes' => 95,
        ]);

        // Ticket 4: Pending admin quotation & pending customer quotation on external customer's ticket + waiting_for_visit for Agent A
        $t4ActionQuote = Ticket::create([
            'ticket_number' => 'TKT-2026-00104',
            'requester_id' => $externalCustomer->id,
            'agent_id' => $agentA->id,
            'category_id' => $catErp->id,
            'customer_organization_id' => $orgAcme->id,
            'ticket_scope' => 'external',
            'title' => 'POS Terminal Sync Calibration',
            'description' => 'POS client disconnects during batch sync.',
            'priority' => 'critical',
            'status' => 'waiting_for_visit',
            'support_method' => 'physical',
            'contact_phone' => '+251911887766',
        ]);

        ServiceQuotation::create([
            'ticket_id' => $t4ActionQuote->id,
            'prepared_by' => $agentA->id,
            'approved_by' => $admin->id,
            'subtotal' => 2500,
            'discount' => 0,
            'total_amount' => 2500,
            'status' => 'pending_customer',
            'valid_until' => now()->addDays(5)->toDateString(),
        ]);

        // Ticket 5: Internal ticket assigned to Agent B + quotation pending admin approval
        $t5Internal = Ticket::create([
            'ticket_number' => 'TKT-2026-00105',
            'requester_id' => $internalEmployee->id,
            'agent_id' => $agentB->id,
            'category_id' => $catErp->id,
            'ticket_scope' => 'internal',
            'title' => 'HR Payroll Export Error',
            'description' => 'Monthly CSV payroll sheet times out.',
            'priority' => 'medium',
            'status' => 'assigned',
            'support_method' => 'remote',
            'contact_phone' => '+251922334455',
        ]);

        ServiceQuotation::create([
            'ticket_id' => $t5Internal->id,
            'prepared_by' => $agentB->id,
            'subtotal' => 1500,
            'discount' => 0,
            'total_amount' => 1500,
            'status' => 'pending_admin',
            'valid_until' => now()->addDays(5)->toDateString(),
        ]);

        // Unpaid approved quotation for financial summary testing
        $t6UnpaidApproved = Ticket::create([
            'ticket_number' => 'TKT-2026-00106',
            'requester_id' => $externalCustomer->id,
            'agent_id' => $agentA->id,
            'category_id' => $catNetwork->id,
            'customer_organization_id' => $orgAcme->id,
            'ticket_scope' => 'external',
            'title' => 'Firewall License Renewal',
            'description' => 'Annual UTM subscription renewal.',
            'priority' => 'medium',
            'status' => 'in_progress',
            'support_method' => 'remote',
            'contact_phone' => '+251911887766',
        ]);

        $qApprovedUnpaid = ServiceQuotation::create([
            'ticket_id' => $t6UnpaidApproved->id,
            'prepared_by' => $agentA->id,
            'approved_by' => $admin->id,
            'subtotal' => 3000,
            'discount' => 0,
            'total_amount' => 3000,
            'status' => 'approved',
            'valid_until' => now()->addDays(5)->toDateString(),
        ]);

        Payment::create([
            'ticket_id' => $t6UnpaidApproved->id,
            'quotation_id' => $qApprovedUnpaid->id,
            'total_amount' => 3000,
            'payment_status' => 'unpaid',
        ]);

        return compact(
            'deptIt',
            'deptHr',
            'orgAcme',
            'catNetwork',
            'catErp',
            'admin',
            'agentA',
            'agentB',
            'externalCustomer',
            'internalEmployee'
        );
    }

    public function test_role_based_dashboards_return_accurate_kpis_charts_and_queues(): void
    {
        $ctx = $this->seedPhase8Scenario();

        // Cross-role guards
        $this->actingAs($ctx['agentA'], 'sanctum')->getJson('/api/v1/admin/dashboard')->assertForbidden();
        $this->actingAs($ctx['externalCustomer'], 'sanctum')->getJson('/api/v1/admin/dashboard')->assertForbidden();
        $this->actingAs($ctx['externalCustomer'], 'sanctum')->getJson('/api/v1/agent/dashboard')->assertForbidden();
        $this->actingAs($ctx['agentA'], 'sanctum')->getJson('/api/v1/requester/dashboard')->assertForbidden();

        // Admin Dashboard
        $adminRes = $this->actingAs($ctx['admin'], 'sanctum')
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.kpis.total_tickets', 6)
            ->assertJsonPath('data.kpis.internal_count', 1)
            ->assertJsonPath('data.kpis.external_count', 5)
            ->assertJsonPath('data.kpis.unassigned_tickets_count', 1)
            ->assertJsonPath('data.kpis.pending_quotations_count', 1)
            ->assertJsonPath('data.kpis.pending_payments_count', 1);

        // Verified revenue strictly counts 'paid' only (6000 ETB), not pending (4000) or unpaid (3000)
        $this->assertEquals(6000.0, (float) $adminRes->json('data.kpis.total_verified_revenue'));
        $this->assertCount(1, $adminRes->json('data.recent_unassigned_tickets'));
        $this->assertCount(1, $adminRes->json('data.recent_pending_payments'));
        $this->assertNotEmpty($adminRes->json('data.tickets_by_status'));
        $this->assertNotEmpty($adminRes->json('data.tickets_by_category'));

        // Agent A Dashboard
        $agentRes = $this->actingAs($ctx['agentA'], 'sanctum')
            ->getJson('/api/v1/agent/dashboard')
            ->assertOk()
            ->assertJsonPath('data.kpis.assigned_to_me', 3)
            ->assertJsonPath('data.kpis.in_progress', 2)
            ->assertJsonPath('data.kpis.waiting_for_visit', 1)
            ->assertJsonPath('data.kpis.resolved_this_month', 1);

        $this->assertCount(1, $agentRes->json('data.todays_appointments'));
        $this->assertCount(3, $agentRes->json('data.priority_queue'));
        // Critical priority ticket comes first in queue
        $this->assertEquals('critical', $agentRes->json('data.priority_queue.0.priority'));

        // External Requester Dashboard (t1 open, t2 in_progress, t3 resolved, t4 waiting_for_visit w/ pending_customer quote, t6 in_progress w/ unpaid approved payment)
        $reqRes = $this->actingAs($ctx['externalCustomer'], 'sanctum')
            ->getJson('/api/v1/requester/dashboard')
            ->assertOk()
            ->assertJsonPath('data.kpis.my_total_tickets', 5)
            ->assertJsonPath('data.kpis.open_or_in_progress', 4)
            ->assertJsonPath('data.kpis.pending_action_count', 2)
            ->assertJsonPath('data.kpis.resolved_or_closed', 1);

        $this->assertCount(2, $reqRes->json('data.action_required_tickets'));
        $this->assertCount(5, $reqRes->json('data.recent_tickets'));
    }

    public function test_admin_management_cruds_for_users_categories_departments_and_organizations(): void
    {
        $ctx = $this->seedPhase8Scenario();

        // Users CRUD + Self-Deactivation/Demotion Guards
        $usersList = $this->actingAs($ctx['admin'], 'sanctum')
            ->getJson('/api/v1/admin/users?role=requester&user_type=internal&search=251922')
            ->assertOk();
        $this->assertCount(1, $usersList->json('data.items'));

        $createdUserRes = $this->actingAs($ctx['admin'], 'sanctum')
            ->postJson('/api/v1/admin/users', [
                'name' => 'Hana Tesfaye',
                'email' => 'hana.emp@helpdesk.local',
                'phone' => '+251933445566',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'role' => 'requester',
                'user_type' => 'internal',
                'department_id' => $ctx['deptHr']->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.user_type', 'internal');

        $newUserId = $createdUserRes->json('data.id');

        // Self-protection: admin cannot deactivate or demote self
        $this->actingAs($ctx['admin'], 'sanctum')
            ->patchJson("/api/v1/admin/users/{$ctx['admin']->id}/status", ['is_active' => false])
            ->assertStatus(422);

        $this->actingAs($ctx['admin'], 'sanctum')
            ->putJson("/api/v1/admin/users/{$ctx['admin']->id}", [
                'name' => $ctx['admin']->name,
                'email' => $ctx['admin']->email,
                'phone' => '+251911000001',
                'role' => 'agent',
                'user_type' => 'internal',
            ])
            ->assertStatus(422);

        // Toggle other user inactive & update
        $this->actingAs($ctx['admin'], 'sanctum')
            ->patchJson("/api/v1/admin/users/{$newUserId}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        // Categories CRUD with counts & status toggle
        $catList = $this->actingAs($ctx['admin'], 'sanctum')
            ->getJson('/api/v1/admin/categories?page=1')
            ->assertOk();
        $networkCatRow = collect($catList->json('data.items'))->firstWhere('id', $ctx['catNetwork']->id);
        $this->assertEquals(4, $networkCatRow['tickets_count']);
        $this->assertEquals(1, $networkCatRow['agents_count']);

        $newCatRes = $this->actingAs($ctx['admin'], 'sanctum')
            ->postJson('/api/v1/admin/categories', [
                'name' => 'Cybersecurity',
                'description' => 'SIEM & firewall audits',
            ])
            ->assertCreated();
        $catId = $newCatRes->json('data.id');

        $this->actingAs($ctx['admin'], 'sanctum')
            ->putJson("/api/v1/admin/categories/{$catId}", [
                'name' => 'Information Security',
                'description' => 'Updated security scope',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Information Security');

        $this->actingAs($ctx['admin'], 'sanctum')
            ->patchJson("/api/v1/admin/categories/{$catId}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        // Departments CRUD
        $deptRes = $this->actingAs($ctx['admin'], 'sanctum')
            ->postJson('/api/v1/admin/departments', [
                'name' => 'Finance & Audit',
                'description' => 'Internal accounting systems',
            ])
            ->assertCreated();
        $deptId = $deptRes->json('data.id');

        $this->actingAs($ctx['admin'], 'sanctum')
            ->patchJson("/api/v1/admin/departments/{$deptId}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->actingAs($ctx['admin'], 'sanctum')
            ->getJson('/api/v1/admin/departments?page=1')
            ->assertOk();

        // Customer Organizations CRUD
        $orgRes = $this->actingAs($ctx['admin'], 'sanctum')
            ->postJson('/api/v1/admin/organizations', [
                'organization_name' => 'Zemen Logistics PLC',
                'contact_email' => 'it@zemen.test',
                'contact_phone' => '+251944556677',
                'address' => 'Kazanchis, Addis Ababa',
            ])
            ->assertCreated();
        $orgId = $orgRes->json('data.id');

        $this->actingAs($ctx['admin'], 'sanctum')
            ->patchJson("/api/v1/admin/organizations/{$orgId}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $orgsList = $this->actingAs($ctx['admin'], 'sanctum')
            ->getJson('/api/v1/admin/organizations?page=1')
            ->assertOk();
        $acmeRow = collect($orgsList->json('data.items'))->firstWhere('id', $ctx['orgAcme']->id);
        $this->assertEquals(5, $acmeRow['tickets_count']);
        $this->assertEquals(1, $acmeRow['users_count']);
    }

    public function test_advanced_combined_ticket_filters_and_pagination(): void
    {
        $ctx = $this->seedPhase8Scenario();

        // Filter by description keyword + unassigned=true
        $unassignedRes = $this->actingAs($ctx['admin'], 'sanctum')
            ->getJson('/api/v1/tickets?search=fiber+gateway&unassigned=true')
            ->assertOk();
        $this->assertCount(1, $unassignedRes->json('data.items'));
        $this->assertEquals('TKT-2026-00101', $unassignedRes->json('data.items.0.ticket_number'));

        // Filter by contact_phone + payment_status=pending_verification
        $phonePendingRes = $this->actingAs($ctx['admin'], 'sanctum')
            ->getJson('/api/v1/tickets?search=911998877&payment_status=pending_verification')
            ->assertOk();
        $this->assertCount(1, $phonePendingRes->json('data.items'));
        $this->assertEquals('TKT-2026-00102', $phonePendingRes->json('data.items.0.ticket_number'));

        // Filter by payment_status=paid
        $paidRes = $this->actingAs($ctx['admin'], 'sanctum')
            ->getJson('/api/v1/tickets?payment_status=paid')
            ->assertOk();
        $this->assertCount(1, $paidRes->json('data.items'));
        $this->assertEquals('TKT-2026-00103', $paidRes->json('data.items.0.ticket_number'));

        // Filter by department_id + payment_status=not_required
        $deptRes = $this->actingAs($ctx['admin'], 'sanctum')
            ->getJson("/api/v1/tickets?department_id={$ctx['deptHr']->id}&payment_status=not_required")
            ->assertOk();
        $this->assertCount(1, $deptRes->json('data.items'));
        $this->assertEquals('TKT-2026-00105', $deptRes->json('data.items.0.ticket_number'));

        // Filter by customer_organization_id + payment_status=unpaid (includes tickets w/ no payment row + unpaid row: T1, T4, T6)
        $unpaidExtRes = $this->actingAs($ctx['admin'], 'sanctum')
            ->getJson("/api/v1/tickets?customer_organization_id={$ctx['orgAcme']->id}&payment_status=unpaid&per_page=2")
            ->assertOk()
            ->assertJsonPath('data.meta.per_page', 2)
            ->assertJsonPath('data.meta.total', 3);

        $this->assertCount(2, $unpaidExtRes->json('data.items'));

        // Date range filter excluding future
        $today = now()->toDateString();
        $this->actingAs($ctx['admin'], 'sanctum')
            ->getJson("/api/v1/tickets?from_date={$today}&to_date={$today}")
            ->assertOk()
            ->assertJsonPath('data.meta.total', 6);
    }

    public function test_admin_reports_aggregations_and_csv_exports(): void
    {
        $ctx = $this->seedPhase8Scenario();

        // Non-admin blocked
        $this->actingAs($ctx['agentA'], 'sanctum')->getJson('/api/v1/admin/reports')->assertForbidden();
        $this->actingAs($ctx['externalCustomer'], 'sanctum')
            ->getJson('/api/v1/admin/reports/export?type=tickets')
            ->assertForbidden();

        $from = now()->subDays(7)->toDateString();
        $to = now()->toDateString();

        $reportRes = $this->actingAs($ctx['admin'], 'sanctum')
            ->getJson("/api/v1/admin/reports?from_date={$from}&to_date={$to}")
            ->assertOk()
            ->assertJsonPath('data.ticket_volume.total_tickets', 6)
            ->assertJsonPath('data.ticket_volume.internal_count', 1)
            ->assertJsonPath('data.ticket_volume.external_count', 5)
            ->assertJsonPath('data.ticket_volume.remote_count', 3)
            ->assertJsonPath('data.ticket_volume.physical_count', 2);

        // Agent A performance verification
        $agentPerf = collect($reportRes->json('data.agent_performance'))
            ->firstWhere('agent_id', $ctx['agentA']->id);

        $this->assertNotNull($agentPerf);
        $this->assertEquals(4, $agentPerf['assigned_count']);
        $this->assertEquals(1, $agentPerf['resolved_count']);
        $this->assertGreaterThan(3.5, $agentPerf['avg_resolution_hours']);
        $this->assertEquals(95, $agentPerf['total_work_log_minutes']);

        // Financial summary verification
        $this->assertEquals(6000.0, (float) $reportRes->json('data.financial_summary.total_verified_revenue'));
        $this->assertEquals(4000.0, (float) $reportRes->json('data.financial_summary.pending_verification_amount'));
        $this->assertEquals(3000.0, (float) $reportRes->json('data.financial_summary.unpaid_approved_quotations_amount'));

        $bankMethod = collect($reportRes->json('data.financial_summary.revenue_by_method'))
            ->firstWhere('payment_method', 'bank_transfer');
        $this->assertEquals(1, $bankMethod['transactions_count']);
        $this->assertEquals(6000.0, (float) $bankMethod['total_amount']);

        // CSV Exports (tickets, agents, revenue)
        $ticketsCsv = $this->actingAs($ctx['admin'], 'sanctum')
            ->get("/api/v1/admin/reports/export?type=tickets&from_date={$from}&to_date={$to}")
            ->assertOk();
        $this->assertStringContainsString('text/csv', (string) $ticketsCsv->headers->get('content-type'));
        $ticketsBody = $ticketsCsv->streamedContent();
        $this->assertStringContainsString('Ticket Number', $ticketsBody);
        $this->assertStringContainsString('TKT-2026-00101', $ticketsBody);

        $agentsCsv = $this->actingAs($ctx['admin'], 'sanctum')
            ->get("/api/v1/admin/reports/export?type=agents&from_date={$from}&to_date={$to}")
            ->assertOk();
        $agentsBody = $agentsCsv->streamedContent();
        $this->assertStringContainsString('Avg Resolution Hours', $agentsBody);
        $this->assertStringContainsString('Dawit Tadesse', $agentsBody);

        $revenueCsv = $this->actingAs($ctx['admin'], 'sanctum')
            ->get("/api/v1/admin/reports/export?type=revenue&from_date={$from}&to_date={$to}")
            ->assertOk();
        $revenueBody = $revenueCsv->streamedContent();
        $this->assertStringContainsString('BANK_TRANSFER', $revenueBody);
        $this->assertStringContainsString('6000.00', $revenueBody);
    }
}
