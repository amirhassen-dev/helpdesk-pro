<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\CallLog;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\QuotationItem;
use App\Models\ServiceLocation;
use App\Models\ServiceQuotation;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketHistory;
use App\Models\User;
use App\Models\WorkLog;
use Illuminate\Database\Seeder;

class SampleWorkflowSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@helpdesk.local')->first();
        $netAgent = User::where('email', 'dawit.net@helpdesk.local')->first();
        $swAgent = User::where('email', 'abel.sw@helpdesk.local')->first();
        $employee = User::where('email', 'employee@helpdesk.local')->first();
        $individual = User::where('email', 'individual@customer.local')->first();
        $companyUser = User::where('email', 'company@abyssinia.local')->first();

        $networkCat = Category::where('name', 'Network')->first();
        $hardwareCat = Category::where('name', 'Hardware')->first();
        $softwareCat = Category::where('name', 'Software')->first();

        $companyLoc = $companyUser ? ServiceLocation::where('user_id', $companyUser->id)->first() : null;
        $individualLoc = $individual ? ServiceLocation::where('user_id', $individual->id)->first() : null;

        if (! $admin || ! $netAgent || ! $swAgent || ! $employee || ! $individual || ! $companyUser) {
            return;
        }

        // 1. Open unassigned external ticket (ready for Admin Smart Assignment)
        $openTicket = Ticket::firstOrCreate(
            ['ticket_number' => 'TKT-2026-0001'],
            [
                'requester_id' => $individual->id,
                'agent_id' => null,
                'category_id' => $hardwareCat->id,
                'customer_organization_id' => null,
                'service_location_id' => $individualLoc?->id,
                'ticket_scope' => 'external',
                'title' => 'Laptop overheating and shutting down unexpectedly',
                'description' => 'Workstation laptop shuts off after 20 minutes of running CAD software; cooling fan sounds loud.',
                'priority' => 'high',
                'status' => 'open',
                'preferred_support_method' => 'physical',
                'contact_phone' => $individual->phone,
            ]
        );

        if ($openTicket->histories()->count() === 0) {
            TicketHistory::create([
                'ticket_id' => $openTicket->id,
                'changed_by' => $individual->id,
                'old_status' => null,
                'new_status' => 'open',
                'note' => 'Ticket submitted by external requester.',
            ]);
        }

        // 2. External corporate ticket in quotation & payment verification workflow
        $corpTicket = Ticket::firstOrCreate(
            ['ticket_number' => 'TKT-2026-0002'],
            [
                'requester_id' => $companyUser->id,
                'agent_id' => $netAgent->id,
                'category_id' => $networkCat->id,
                'customer_organization_id' => $companyUser->customer_organization_id,
                'service_location_id' => $companyLoc?->id,
                'ticket_scope' => 'external',
                'title' => 'Office branch MikroTik router drops VPN tunnel hourly',
                'description' => 'Branch office loses IPSec VPN connection to HQ accounting server every 60 minutes.',
                'priority' => 'critical',
                'status' => 'waiting_for_visit',
                'preferred_support_method' => 'physical',
                'support_method' => 'physical',
                'support_method_reason' => 'Router firmware diagnostics and physical port inspection required onsite.',
                'contact_phone' => $companyUser->phone,
            ]
        );

        if ($corpTicket->assignments()->count() === 0) {
            TicketAssignment::create([
                'ticket_id' => $corpTicket->id,
                'agent_id' => $netAgent->id,
                'assigned_by' => $admin->id,
                'assigned_at' => now()->subHours(5),
                'note' => 'Matched Network Technician specialization.',
            ]);

            TicketHistory::insert([
                [
                    'ticket_id' => $corpTicket->id,
                    'changed_by' => $companyUser->id,
                    'old_status' => null,
                    'new_status' => 'open',
                    'note' => 'Ticket created by Abyssinia Trading PLC.',
                    'created_at' => now()->subHours(6),
                ],
                [
                    'ticket_id' => $corpTicket->id,
                    'changed_by' => $admin->id,
                    'old_status' => 'open',
                    'new_status' => 'assigned',
                    'note' => 'Assigned to Dawit Bekele.',
                    'created_at' => now()->subHours(5),
                ],
                [
                    'ticket_id' => $corpTicket->id,
                    'changed_by' => $netAgent->id,
                    'old_status' => 'assigned',
                    'new_status' => 'in_progress',
                    'note' => 'Phone diagnosis completed; physical support selected.',
                    'created_at' => now()->subHours(4),
                ],
                [
                    'ticket_id' => $corpTicket->id,
                    'changed_by' => $netAgent->id,
                    'old_status' => 'in_progress',
                    'new_status' => 'waiting_for_visit',
                    'note' => 'Payment verified; onsite appointment scheduled.',
                    'created_at' => now()->subHour(),
                ],
            ]);

            CallLog::create([
                'ticket_id' => $corpTicket->id,
                'user_id' => $netAgent->id,
                'phone_number' => $companyUser->phone,
                'call_purpose' => 'Initial Phone Diagnosis',
                'call_summary' => 'Confirmed frequent VPN drops and scheduled physical router inspection.',
                'called_at' => now()->subHours(4),
            ]);

            Comment::create([
                'ticket_id' => $corpTicket->id,
                'user_id' => $netAgent->id,
                'message' => 'Customer confirmed router LED blinks red during drop; bring backup Cat6 patch cables.',
                'is_internal' => true,
            ]);

            Comment::create([
                'ticket_id' => $corpTicket->id,
                'user_id' => $netAgent->id,
                'message' => 'We have diagnosed the VPN issue and prepared your service quotation.',
                'is_internal' => false,
            ]);

            $quotation = ServiceQuotation::create([
                'ticket_id' => $corpTicket->id,
                'prepared_by' => $netAgent->id,
                'approved_by' => $admin->id,
                'subtotal' => 4500.00,
                'discount' => 500.00,
                'total_amount' => 4000.00,
                'status' => 'customer_accepted',
                'admin_notes' => 'Approved standard corporate rate with 500 ETB loyalty discount.',
                'valid_until' => now()->addDays(7)->toDateString(),
            ]);

            QuotationItem::insert([
                [
                    'quotation_id' => $quotation->id,
                    'item_type' => 'service',
                    'description' => 'Onsite Network Diagnostic Fee',
                    'quantity' => 1,
                    'unit_price' => 1500.00,
                    'total_price' => 1500.00,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'quotation_id' => $quotation->id,
                    'item_type' => 'labor',
                    'description' => 'VPN Reconfiguration & Failover Setup',
                    'quantity' => 2,
                    'unit_price' => 1200.00,
                    'total_price' => 2400.00,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'quotation_id' => $quotation->id,
                    'item_type' => 'transport',
                    'description' => 'Onsite Technician Transport',
                    'quantity' => 1,
                    'unit_price' => 600.00,
                    'total_price' => 600.00,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);

            $payment = Payment::create([
                'ticket_id' => $corpTicket->id,
                'quotation_id' => $quotation->id,
                'total_amount' => 4000.00,
                'payment_method' => 'telebirr',
                'payment_status' => 'paid',
                'transaction_reference' => 'TB-2026-998811',
                'verified_by' => $admin->id,
                'paid_at' => now()->subHours(2),
            ]);

            PaymentTransaction::create([
                'payment_id' => $payment->id,
                'amount' => 4000.00,
                'payment_method' => 'telebirr',
                'transaction_reference' => 'TB-2026-998811',
                'transaction_date' => now()->subHours(2),
                'verification_status' => 'verified',
                'notes' => 'Telebirr transfer verified by admin.',
            ]);

            if ($companyLoc) {
                Appointment::create([
                    'ticket_id' => $corpTicket->id,
                    'agent_id' => $netAgent->id,
                    'requested_by' => $companyUser->id,
                    'service_location_id' => $companyLoc->id,
                    'appointment_date' => now()->addDay()->toDateString(),
                    'start_time' => '10:00:00',
                    'end_time' => '12:00:00',
                    'status' => 'confirmed',
                    'notes' => 'Onsite router reconfiguration and VPN stability check.',
                ]);
            }

            Notification::create([
                'user_id' => $netAgent->id,
                'ticket_id' => $corpTicket->id,
                'title' => 'Payment Verified — Work Unlocked',
                'message' => 'Payment for TKT-2026-0002 has been verified by Admin. You may proceed with the scheduled visit.',
                'is_read' => false,
            ]);
        }

        // 3. Free internal employee ticket (resolved with work log)
        $internalTicket = Ticket::firstOrCreate(
            ['ticket_number' => 'TKT-2026-0003'],
            [
                'requester_id' => $employee->id,
                'agent_id' => $swAgent->id,
                'category_id' => $softwareCat->id,
                'customer_organization_id' => null,
                'service_location_id' => null,
                'ticket_scope' => 'internal',
                'title' => 'Accounting ERP export fails with PDF permission error',
                'description' => 'Monthly payroll export throws write-permission error on Finance workstation.',
                'priority' => 'medium',
                'status' => 'resolved',
                'preferred_support_method' => 'remote',
                'support_method' => 'remote',
                'support_method_reason' => 'Remote desktop session sufficient to fix folder ACL and printer spooler.',
                'contact_phone' => $employee->phone,
                'root_cause' => 'Local temp export directory lacked write permission after Windows update.',
                'resolution_notes' => 'Updated folder ACL permissions and verified payroll PDF export remotely.',
                'resolved_at' => now()->subMinutes(30),
            ]
        );

        if ($internalTicket->workLogs()->count() === 0) {
            WorkLog::create([
                'ticket_id' => $internalTicket->id,
                'user_id' => $swAgent->id,
                'work_description' => 'Connected via remote session, fixed export folder ACL, and tested 2 PDF reports.',
                'work_type' => 'remote_support',
                'time_spent_minutes' => 25,
            ]);
        }
    }
}
