<?php

namespace Tests\Unit;

use App\Models\Loan;
use PHPUnit\Framework\TestCase;

class LoanScheduleTest extends TestCase
{
    private function statuses(array $amounts, float $paid, bool $settled = false): array
    {
        $rows = array_map(fn ($amount) => ['amount_due' => $amount], $amounts);

        return array_column(Loan::allocatePayments($rows, $paid, $settled), 'status');
    }

    public function test_a_part_payment_does_not_mark_the_instalment_paid(): void
    {
        $this->assertSame(['Partial', 'Pending'], $this->statuses([1000, 1000], 1));
    }

    public function test_payments_cover_the_oldest_instalments_first(): void
    {
        $this->assertSame(['Paid', 'Partial', 'Pending'], $this->statuses([1000, 1000, 1000], 1500));
        $this->assertSame(['Pending', 'Pending'], $this->statuses([1000, 1000], 0));
    }

    public function test_cents_do_not_leave_an_instalment_unpaid(): void
    {
        $this->assertSame(['Paid', 'Paid', 'Paid'], $this->statuses([0.1, 0.1, 0.1], 0.1 + 0.2));
        // 2000 / 3 is stored as three instalments of 666.67, one cent over the loan
        $this->assertSame(['Paid', 'Paid', 'Paid'], $this->statuses([666.67, 666.67, 666.67], 2000, true));
    }
}
