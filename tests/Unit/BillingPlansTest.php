<?php

namespace Tests\Unit;

use App\Support\BillingPlans;
use Tests\TestCase;

class BillingPlansTest extends TestCase
{
    public function test_annual_amount_is_ten_percent_off_twelve_months(): void
    {
        $this->assertSame(2_500_000, BillingPlans::amountInKobo('starter', 'month'));
        $this->assertSame(27_000_000, BillingPlans::amountInKobo('starter', 'year'));
        $this->assertSame(5_500_000, BillingPlans::amountInKobo('growth', 'month'));
        $this->assertSame(59_400_000, BillingPlans::amountInKobo('growth', 'year'));
        $this->assertNull(BillingPlans::amountInKobo('enterprise', 'year'));
        $this->assertSame(10, BillingPlans::annualDiscountPercent());
    }
}
