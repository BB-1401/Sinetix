<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Showtime;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Booking\HoldService;
use App\Services\Booking\PaymentService;
use App\Services\Booking\RefundService;
use App\Services\Booking\ReleaseExpiredHolds;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SinetixFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_and_portal_login_pages_load_successfully(): void
    {
        $this->get('/')->assertOk()->assertSee('Sinetix');
        $this->get('/demo/denah')->assertOk()->assertSee('Standar 3 Template Denah Studio');
        $this->get('/masuk')->assertOk();
        $this->get('/admin/masuk')->assertOk();
        $this->get('/staff/masuk')->assertOk();
    }

    public function test_rbac_blocks_staff_from_admin_panel_ac12(): void
    {
        $staff = User::where('email', 'andi@sinetix.local')->firstOrFail();
        $this->actingAs($staff)->get('/admin')->assertStatus(403);

        $customer = User::where('email', 'budi@sinetix.local')->firstOrFail();
        $this->actingAs($customer)->get('/admin')->assertStatus(403);
        $this->actingAs($customer)->get('/staff')->assertStatus(403);
    }

    public function test_seat_hold_prevents_double_booking_and_releases_on_expiry(): void
    {
        $customer1 = User::where('email', 'budi@sinetix.local')->firstOrFail();
        $customer2 = User::create([
            'name' => 'Siti Aminah',
            'email' => 'siti@sinetix.local',
            'phone' => '+6281299998888',
            'password' => bcrypt('Pelanggan123!'),
            'role' => 'CUSTOMER',
            'status' => 'ACTIVE',
            'email_verified_at' => now(),
        ]);

        $showtime = Showtime::where('status', 'ACTIVE')->where('starts_at', '>', now())->firstOrFail();
        $seat = $showtime->seats()->where('is_active', true)->firstOrFail();

        $holdService = app(HoldService::class);

        // First customer holds seat -> succeeds
        $res1 = $holdService->holdSeats($showtime->id, [$seat->id], $customer1, 'ONLINE');
        $this->assertTrue($res1['ok']);

        // Second customer tries same seat -> conflict!
        $res2 = $holdService->holdSeats($showtime->id, [$seat->id], $customer2, 'ONLINE');
        $this->assertFalse($res2['ok']);
        $this->assertContains($seat->id, $res2['conflictSeatIds'] ?? []);

        // Expire first hold and run ReleaseExpiredHolds
        $booking = $res1['booking'];
        $booking->update(['hold_expires_at' => now()->subMinute()]);
        $booking->bookingSeats()->update(['held_until' => now()->subMinute()]);

        app(ReleaseExpiredHolds::class)->run();
        $this->assertSame('EXPIRED', $booking->fresh()->status);

        // Now second customer can hold the released seat!
        $res3 = $holdService->holdSeats($showtime->id, [$seat->id], $customer2, 'ONLINE');
        $this->assertTrue($res3['ok']);
    }

    public function test_online_payment_and_snapshot_refund_calculation_ac03(): void
    {
        $customer = User::where('email', 'budi@sinetix.local')->firstOrFail();
        $showtime = Showtime::where('status', 'ACTIVE')
            ->where('starts_at', '>', now()->addHours(10))
            ->first() ?? Showtime::where('status', 'ACTIVE')->where('starts_at', '>', now())->firstOrFail();

        $showtime->update(['starts_at' => now()->addHours(10), 'ends_at' => now()->addHours(12), 'base_price' => 50000]);
        $seats = $showtime->seats()->where('is_active', true)->take(2)->pluck('id')->all();

        $hold = app(HoldService::class)->holdSeats($showtime->id, $seats, $customer, 'ONLINE');
        $this->assertTrue($hold['ok']);
        $booking = $hold['booking'];
        $this->assertSame(106000, (int) $booking->total_amount);

        // Pay via simulated VA -> CONFIRMED & 2 tickets issued
        $pay = app(PaymentService::class)->processOnlineCheckout($booking, 'VA', 'SUCCESS');
        $this->assertTrue($pay['ok']);
        $booking->refresh();
        $this->assertSame('CONFIRMED', $booking->status);
        $this->assertCount(2, $booking->tickets);

        // Admin changes service_fee_per_seat to 4000 (AC-03)
        SystemSetting::where('key', 'service_fee_per_seat')->update(['value' => '4000']);

        // Customer cancels 1 ticket 10h before showtime (50% tier) -> retained service fee MUST be 3000 from policy_snapshot!
        $firstTicket = $booking->tickets->first();
        $refundRes = app(RefundService::class)->submitCustomerRefund($booking, [$firstTicket->id], 'Ubah jadwal', $customer);
        $this->assertTrue($refundRes['ok']);
        $refund = $refundRes['refunds'][0];

        $this->assertSame(50, (int) $refund->refund_percentage);
        $this->assertSame(25000, (int) $refund->refund_amount);
        $this->assertSame(3000, (int) $refund->service_fee_retained);
        $this->assertSame('PARTIALLY_REFUNDED', $booking->fresh()->status);
    }
}
