<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Enums\Scheme;
use App\Exceptions\BookingException;
use App\Models\Siteplan;
use App\Models\User;
use App\Models\Villa;
use App\Models\VillaType;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\InstallmentService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LanskapTest extends TestCase
{
    use RefreshDatabase;

    private function villa(int $price = 295_000_000): Villa
    {
        $plan = Siteplan::create(['name' => 'Plan']);
        $type = VillaType::create(['name' => 'Nara Cabin', 'base_price' => $price]);

        return Villa::create(['siteplan_id' => $plan->id, 'villa_type_id' => $type->id, 'code' => 'N1', 'name' => 'Nara N1', 'slug' => 'nara-n1', 'shape' => ['x' => 0, 'y' => 0, 'w' => 10, 'h' => 10]]);
    }

    public function test_cash_plan_is_fee_then_settlement(): void
    {
        $rows = app(InstallmentService::class)->plan(295_000_000, Scheme::Cash);
        $this->assertSame([10_000_000, 285_000_000], array_column($rows, 'amount'));
        $this->assertSame(7, $rows[1]['offset']);
    }

    public function test_three_month_plan_adds_10_percent_and_two_stages(): void
    {
        $svc = app(InstallmentService::class);
        $rows = $svc->plan(295_000_000, Scheme::ThreeMonths);
        $this->assertSame(324_500_000, $svc->total(295_000_000, Scheme::ThreeMonths));
        $this->assertSame(324_500_000, array_sum(array_column($rows, 'amount')));
        $this->assertSame(10_000_000, $rows[0]['amount']);
        $this->assertSame(162_250_000 - 10_000_000, $rows[1]['amount']); // DP 50% dikurangi booking fee
        $this->assertCount(4, $rows);                                      // fee, DP, 2 tahap
    }

    public function test_six_month_plan_has_five_stages(): void
    {
        $svc = app(InstallmentService::class);
        $rows = $svc->plan(245_000_000, Scheme::SixMonths);
        $this->assertSame(294_000_000, array_sum(array_column($rows, 'amount'))); // +20%
        $this->assertCount(7, $rows);                                              // fee, DP, 5 tahap
        $this->assertSame(180, end($rows)['offset']);
    }

    public function test_booking_fee_reserves_unit_and_blocks_others(): void
    {
        $villa = $this->villa();
        $buyer = User::factory()->create();
        $other = User::factory()->create();
        $admin = new User(['name' => 'A', 'email' => config('lanskap.admin_email')]);
        $admin->role = Role::Admin;
        $admin->save();

        $booking = app(BookingService::class)->create($buyer, $villa, ['scheme' => 'cash']);
        $this->assertSame(BookingStatus::Pending, $booking->status);

        $this->expectException(BookingException::class);
        try {
            app(BookingService::class)->create($other, $villa, ['scheme' => 'cash']); // unit sedang ditahan
        } finally {
            $fee = $booking->installments->first();
            app(PaymentService::class)->recordManual($fee, 10_000_000, $admin, 'transfer');
            $this->assertSame(BookingStatus::Reserved, $booking->fresh()->status);
            $this->assertFalse(app(AvailabilityService::class)->isAvailable($villa->fresh()));
        }
    }

    public function test_only_configured_admin_email_can_open_admin(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($customer)->get('/admin')->assertForbidden();

        $admin = new User(['name' => 'A', 'email' => config('lanskap.admin_email')]);
        $admin->role = Role::Admin;
        $admin->save();
        $this->actingAs($admin)->get('/admin')->assertOk();

        // role admin tapi email lain => tetap ditolak
        $fake = new User(['name' => 'X', 'email' => 'orang.lain@example.com']);
        $fake->role = Role::Admin;
        $fake->save();
        $this->actingAs($fake)->get('/admin')->assertForbidden();
    }
}
//vmvnmv