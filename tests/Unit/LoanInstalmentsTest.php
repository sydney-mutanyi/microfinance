<?php

namespace Tests\Unit;

use App\Models\Loan;
use PHPUnit\Framework\TestCase;

class LoanInstalmentsTest extends TestCase
{
    public function test_the_parts_always_add_up_exactly(): void
    {
        foreach ([1000, 9999.99, 10000, 12345.67, 50000, 1000000] as $amount) {
            foreach ([0, 1, 7.25, 10, 12.5, 33.33, 100] as $rate) {
                foreach ([1, 2, 3, 6, 7, 12, 13, 24, 52, 104, 600] as $count) {
                    $rows = Loan::splitInstalments($amount, $rate, $count);
                    $sum = fn ($key) => array_sum(array_map(fn ($row) => (int) round($row[$key] * 100), $rows));
                    $case = "$amount at $rate% in $count";

                    $this->assertCount($count, $rows, $case);
                    $this->assertSame((int) round($amount * 100), $sum('principal_due'), $case);
                    $this->assertSame((int) round($amount * $rate), $sum('interest_due'), $case);
                    foreach ($rows as $row) {
                        $this->assertGreaterThanOrEqual(0, min($row), $case);
                        $this->assertEqualsWithDelta($row['amount_due'], $row['principal_due'] + $row['interest_due'], 0.0001, $case);
                    }
                }
            }
        }
    }

    public function test_the_last_payment_takes_the_rounding(): void
    {
        $rows = Loan::splitInstalments(10000, 10, 12);
        $this->assertSame(['amount_due' => 916.67, 'principal_due' => 833.34, 'interest_due' => 83.33], $rows[0]);
        $this->assertSame(['amount_due' => 916.63, 'principal_due' => 833.26, 'interest_due' => 83.37], $rows[11]);
    }

    public function test_due_dates(): void
    {
        $date = fn (...$args) => Loan::dueDate(...$args)->toDateString();
        $this->assertSame('2027-01-03', $date('2026-12-27', 'weekly', 1));
        $this->assertSame('2027-03-21', $date('2026-12-27', 'weekly', 12));
        $this->assertSame('2027-03-21', $date('2026-12-27', 'biweekly', 6));
        $this->assertSame('2027-03-27', $date('2026-12-27', 'monthly', 3));
        $this->assertSame('2027-02-28', $date('2027-01-31', 'monthly', 1));
    }
}
