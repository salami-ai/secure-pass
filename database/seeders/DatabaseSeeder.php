<?php

namespace Database\Seeders;

use App\Models\AccessEvent;
use App\Models\Election;
use App\Models\Estate;
use App\Models\Gate;
use App\Models\OtpVerification;
use App\Models\SecurityFeeCharge;
use App\Models\SecurityFeePlan;
use App\Models\User;
use App\Models\VisitorPass;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $oak = Estate::create([
            'name' => 'Oakview Residency',
            'slug' => 'oakview-residency',
            'city' => 'Lagos',
            'state' => 'Lagos',
            'contact_phone' => '+234 800 111 2233',
            'contact_email' => 'admin@oakviewsecurepass.app',
            'subscription_plan' => 'enterprise',
            'billing_interval' => 'year',
            'subscription_status' => 'active',
            'subscription_renews_at' => now()->addYear(),
            'max_units' => 350,
            'branding_color' => '#14b8a6',
            'default_otp_channel' => 'whatsapp',
            'whatsapp_enabled' => true,
            'allow_resident_whatsapp_share' => true,
            'sms_enabled' => true,
            'sms_billing_status' => 'active',
            'bulk_sms_enabled' => true,
            'elections_enabled' => true,
            'security_fees_enabled' => true,
            'onboarding_step' => 'complete',
            'onboarding_completed_at' => now(),
        ]);

        $maple = Estate::create([
            'name' => 'Maple Grove Estate',
            'slug' => 'maple-grove-estate',
            'city' => 'Abuja',
            'state' => 'FCT',
            'contact_phone' => '+234 800 777 0044',
            'contact_email' => 'ops@maplegrovepass.app',
            'subscription_plan' => 'growth',
            'subscription_status' => 'trial',
            'trial_ends_at' => now()->addDays(7),
            'max_units' => 180,
            'branding_color' => '#6366f1',
            'default_otp_channel' => 'whatsapp_share',
            'whatsapp_enabled' => false,
            'allow_resident_whatsapp_share' => true,
            'sms_enabled' => false,
            'sms_billing_status' => 'disabled',
            'onboarding_step' => 'complete',
            'onboarding_completed_at' => now(),
        ]);

        Gate::insert([
            ['estate_id' => $oak->id, 'name' => 'Main Gate', 'sort_order' => 0, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['estate_id' => $oak->id, 'name' => 'Vehicle Gate', 'sort_order' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['estate_id' => $maple->id, 'name' => 'Visitor Lobby', 'sort_order' => 0, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $host = User::create([
            'estate_id' => $oak->id,
            'name' => 'Ada Nwosu',
            'email' => 'ada@oakviewsecurepass.app',
            'phone' => '+234 801 555 1001',
            'unit_number' => 'A-12',
            'role' => 'resident',
            'occupies_unit' => true,
            'preferred_otp_channel' => 'whatsapp',
            'whatsapp_number' => '+234 801 555 1001',
            'password' => Hash::make('password'),
            'password_set_at' => now(),
        ]);

        $challenger = User::create([
            'estate_id' => $oak->id,
            'name' => 'Chidi Okonkwo',
            'email' => 'chidi@oakviewsecurepass.app',
            'phone' => '+234 801 555 1004',
            'unit_number' => 'B-04',
            'role' => 'resident',
            'occupies_unit' => true,
            'preferred_otp_channel' => 'whatsapp',
            'whatsapp_number' => '+234 801 555 1004',
            'password' => Hash::make('password'),
            'password_set_at' => now(),
        ]);

        User::create([
            'estate_id' => $oak->id,
            'name' => 'Security Desk',
            'email' => 'gate@oakviewsecurepass.app',
            'phone' => '+234 801 555 1002',
            'unit_number' => 'Gate 1',
            'role' => 'guard',
            'occupies_unit' => false,
            'preferred_otp_channel' => 'whatsapp',
            'password' => Hash::make('password'),
            'password_set_at' => now(),
        ]);

        $oakAdmin = User::create([
            'estate_id' => $oak->id,
            'name' => 'Oakview Operations',
            'email' => 'ops@oakviewsecurepass.app',
            'phone' => '+234 801 555 1003',
            'unit_number' => 'Office',
            'role' => 'estate_admin',
            'occupies_unit' => true,
            'preferred_otp_channel' => 'whatsapp',
            'password' => Hash::make('password'),
            'password_set_at' => now(),
        ]);

        $mapleAdmin = User::create([
            'estate_id' => $maple->id,
            'name' => 'Samuel Ibrahim',
            'email' => 'samuel@maplegrovepass.app',
            'phone' => '+234 801 555 2001',
            'unit_number' => 'C-08',
            'role' => 'estate_admin',
            'occupies_unit' => true,
            'preferred_otp_channel' => 'whatsapp_share',
            'whatsapp_number' => '+234 801 555 2001',
            'password' => Hash::make('password'),
            'password_set_at' => now(),
        ]);

        User::create([
            'estate_id' => null,
            'name' => 'Secure Pass Admin',
            'email' => 'admin@securepass.app',
            'phone' => '+234 800 000 0001',
            'unit_number' => null,
            'role' => 'platform_admin',
            'preferred_otp_channel' => 'whatsapp',
            'password' => Hash::make('password'),
            'password_set_at' => now(),
        ]);

        $walkIn = VisitorPass::create([
            'estate_id' => $oak->id,
            'host_user_id' => $host->id,
            'visitor_name' => 'Kemi Balogun',
            'visitor_phone' => '+234 809 000 1234',
            'visit_purpose' => 'Family visit',
            'entry_method' => 'walk_in',
            'status' => 'checked_in',
            'otp_code' => '483921',
            'preferred_otp_channel' => 'whatsapp',
            'scheduled_for' => now()->subMinutes(30),
            'expires_at' => now()->addHours(2),
            'checked_in_at' => now()->subMinutes(18),
            'notes' => 'Pre-approved by resident in app.',
        ]);

        $vehicle = VisitorPass::create([
            'estate_id' => $oak->id,
            'host_user_id' => $host->id,
            'visitor_name' => 'Delivery Rider',
            'visitor_phone' => '+234 809 000 2234',
            'visit_purpose' => 'Package delivery',
            'entry_method' => 'vehicle',
            'vehicle_make' => 'Toyota Corolla',
            'vehicle_color' => 'Silver',
            'plate_number' => 'LND-428JD',
            'status' => 'approved',
            'otp_code' => '218774',
            'preferred_otp_channel' => 'sms',
            'scheduled_for' => now()->addMinutes(20),
            'expires_at' => now()->addHours(1),
            'notes' => 'SMS add-on used for delivery rider without WhatsApp.',
        ]);

        $trialVisit = VisitorPass::create([
            'estate_id' => $maple->id,
            'host_user_id' => $mapleAdmin->id,
            'visitor_name' => 'Ngozi Peters',
            'visitor_phone' => '+234 809 000 9988',
            'visit_purpose' => 'Interior inspection',
            'entry_method' => 'walk_in',
            'status' => 'approved',
            'otp_code' => '551642',
            'preferred_otp_channel' => 'whatsapp_share',
            'scheduled_for' => now()->addHour(),
            'expires_at' => now()->addHours(4),
            'notes' => 'Resident shares pass via personal WhatsApp (no SMS cost).',
        ]);

        AccessEvent::insert([
            [
                'estate_id' => $oak->id,
                'visitor_pass_id' => $walkIn->id,
                'gate_name' => 'Main Gate',
                'event_type' => 'check_in',
                'entry_method' => 'walk_in',
                'verified_by' => 'WhatsApp OTP + guard confirmation',
                'event_time' => now()->subMinutes(18),
                'notes' => 'Delivered through estate WhatsApp Business channel.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'estate_id' => $oak->id,
                'visitor_pass_id' => $vehicle->id,
                'gate_name' => 'Vehicle Gate',
                'event_type' => 'pre_cleared',
                'entry_method' => 'vehicle',
                'verified_by' => 'Paid SMS add-on',
                'event_time' => now()->subMinutes(8),
                'notes' => 'Plate number queued for recognition on arrival.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'estate_id' => $maple->id,
                'visitor_pass_id' => $trialVisit->id,
                'gate_name' => 'Visitor Lobby',
                'event_type' => 'otp_sent',
                'entry_method' => 'walk_in',
                'verified_by' => 'Resident WhatsApp share link',
                'event_time' => now()->subMinutes(4),
                'notes' => 'Trial estate using zero-SMS resident share workflow.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        OtpVerification::insert([
            [
                'estate_id' => $oak->id,
                'visitor_pass_id' => $walkIn->id,
                'channel' => 'whatsapp',
                'provider' => 'log',
                'recipient' => $walkIn->visitor_phone,
                'code' => $walkIn->otp_code,
                'code_hash' => Hash::make($walkIn->otp_code),
                'status' => 'verified',
                'provider_message_id' => 'wa-demo-1',
                'provider_meta' => json_encode(['driver' => 'log']),
                'error_message' => null,
                'sent_at' => now()->subMinutes(25),
                'verified_at' => now()->subMinutes(19),
                'expires_at' => now()->addMinutes(5),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'estate_id' => $oak->id,
                'visitor_pass_id' => $vehicle->id,
                'channel' => 'sms',
                'provider' => 'log',
                'recipient' => $vehicle->visitor_phone,
                'code' => $vehicle->otp_code,
                'code_hash' => Hash::make($vehicle->otp_code),
                'status' => 'sent',
                'provider_message_id' => 'sms-demo-1',
                'provider_meta' => json_encode(['driver' => 'log', 'billed' => true]),
                'error_message' => null,
                'sent_at' => now()->subMinutes(5),
                'verified_at' => null,
                'expires_at' => now()->addMinutes(10),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'estate_id' => $maple->id,
                'visitor_pass_id' => $trialVisit->id,
                'channel' => 'whatsapp_share',
                'provider' => 'whatsapp_share',
                'recipient' => $trialVisit->visitor_phone,
                'code' => $trialVisit->otp_code,
                'code_hash' => Hash::make($trialVisit->otp_code),
                'status' => 'pending_share',
                'provider_message_id' => null,
                'provider_meta' => json_encode([
                    'driver' => 'whatsapp_share',
                    'share_url' => 'https://wa.me/2348090009988?text=Secure%20Pass',
                ]),
                'error_message' => null,
                'sent_at' => null,
                'verified_at' => null,
                'expires_at' => now()->addMinutes(15),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $election = Election::create([
            'estate_id' => $oak->id,
            'title' => '2026 EXCO Election',
            'description' => 'Vote for Oakview Residency executive committee.',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(14),
            'status' => 'open',
        ]);

        $chair = $election->positions()->create(['title' => 'Chairman', 'sort_order' => 0]);
        $treasurer = $election->positions()->create(['title' => 'Treasurer', 'sort_order' => 1]);
        $chair->candidates()->create(['user_id' => $host->id, 'name' => $host->name, 'manifesto' => 'Safer gates, clearer visitor logs.']);
        $chair->candidates()->create(['user_id' => $challenger->id, 'name' => $challenger->name, 'manifesto' => 'Lower levies, stronger lighting.']);
        $treasurer->candidates()->create(['user_id' => $challenger->id, 'name' => $challenger->name]);

        $levy = SecurityFeePlan::create([
            'estate_id' => $oak->id,
            'name' => 'Monthly security levy',
            'amount' => 1_500_000,
            'currency' => 'NGN',
            'interval' => 'month',
            'allow_online_payment' => true,
            'is_active' => true,
        ]);

        foreach ([$host, $challenger, $oakAdmin] as $resident) {
            SecurityFeeCharge::create([
                'estate_id' => $oak->id,
                'security_fee_plan_id' => $levy->id,
                'user_id' => $resident->id,
                'period' => now()->format('Y-m'),
                'amount' => $levy->amount,
                'currency' => $levy->currency,
                'status' => 'due',
                'due_at' => now()->endOfMonth(),
            ]);
        }
    }
}
