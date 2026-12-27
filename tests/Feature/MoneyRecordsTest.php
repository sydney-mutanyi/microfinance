<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Loan;
use App\Models\LoanPayment;
use App\Models\LoanProduct;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Needs an empty MySQL database named as in phpunit.xml. */
class MoneyRecordsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $officer;
    private Client $client;

    /** RefreshDatabase empties the database, so never let it near the real one. */
    protected function beforeRefreshingDatabase()
    {
        if (!str_ends_with(DB::connection()->getDatabaseName(), '_test')) {
            $this->fail('Refusing to run: the database name does not end in _test.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create(['name' => 'Ada Admin', 'username' => 'a', 'email' => 'a@example.test', 'phone' => '1', 'password' => 'x', 'role' => 'admin', 'status' => 'active']);
        $this->officer = User::create(['name' => 'Otto Officer', 'username' => 'o', 'email' => 'o@example.test', 'phone' => '2', 'password' => 'x', 'role' => 'officer', 'status' => 'active']);
        $this->client = Client::create(['name' => 'Jane', 'lname' => 'Doe', 'phone' => '0700', 'laf_balance' => 10000]);
        LoanProduct::query()->update(['guarantors_required' => 0, 'collateral_percentage' => 0, 'required_documents' => '[]', 'insurance_percentage' => 0]);
        $this->actingAs($this->admin);
    }

    /** Ksh 1,000 at 10% over 3 months: 1,100 in all, as 366.67, 366.67 and 366.66. */
    private function pendingLoan(array $product = []): Loan
    {
        $standard = LoanProduct::where('name', 'Standard')->first();
        $standard->update(['amount_min' => 1, 'amount_max' => null, 'interest_min' => 0, 'interest_max' => null] + $product);
        $this->post(route('client.loan.store'), [
            'client_id' => $this->client->id, 'loan_product_id' => $standard->id, 'amount' => 1000,
            'period' => 3, 'interest_rate' => 10, 'start_date' => now()->toDateString(), 'application_fee_percentage' => $standard->fee_min,
        ])->assertSessionHasNoErrors()->assertSessionMissing('error');
        $loan = Loan::latest('id')->first();
        $this->post(route('loan.application.submit', $loan))->assertSessionHas('success');

        return $loan->fresh();
    }

    private function approvedLoan(): Loan
    {
        $loan = $this->pendingLoan();
        $this->post(route('approveLoan', $loan))->assertSessionHas('success');

        return $loan->fresh();
    }

    private function pay(Loan $loan, float $amount, array $with = [])
    {
        return $this->post(route('loan.pay', $loan), $with + ['amount_paid' => $amount, 'payment_date' => now()->toDateString(), 'payment_method' => 'cash']);
    }

    private function reverse(LoanPayment $payment, string $reason = 'Wrong loan')
    {
        return $this->post(route('loan-payments.reverse', $payment), ['reversal_reason' => $reason]);
    }

    private function interestIncome(): float
    {
        return round((float) Transaction::counted()->where('type', 'Fee')->sum('amount'), 2);
    }

    public function test_a_payment_records_who_took_it_and_how(): void
    {
        $loan = $this->approvedLoan();
        $this->actingAs($this->officer);
        $this->pay($loan, 100, ['payment_method' => 'mpesa', 'payment_reference' => ' sfe4x1k2 '])->assertSessionHas('success');

        $payment = LoanPayment::first();
        $this->assertSame([$this->officer->id, 'Otto Officer', 'M-Pesa SFE4X1K2'], [$payment->recorded_by, $payment->recorded_by_name, $payment->paid_by]);
        $income = Transaction::where('type', 'Fee')->first();
        $this->assertSame([$payment->id, $loan->id, 'Otto Officer'], [$income->loan_payment_id, $income->loan_id, $income->recorded_by_name]);

        $this->pay($loan, 100, ['payment_method' => 'mpesa', 'payment_reference' => 'SFE4X1K2'])->assertSessionHas('error');
        $this->pay($loan, 100, ['payment_method' => 'mpesa'])->assertSessionHasErrors('payment_reference');
        $this->pay($loan, 100, ['payment_method' => 'beans'])->assertSessionHasErrors('payment_method');
        $this->assertSame(1, LoanPayment::count());
    }

    public function test_decisions_record_who_when_and_why(): void
    {
        $loan = $this->approvedLoan();
        $this->assertSame([$this->admin->id, 'Ada Admin'], [$loan->decided_by, $loan->decided_by_name]);
        $this->assertNotNull($loan->decided_at);
        $loan->update(['status' => 'closed']);

        $other = $this->pendingLoan();
        $laf = ['laf_action' => 'keep'];
        $this->post(route('loan.reject', $other), $laf)->assertSessionHasErrors('rejection_reason');
        $this->assertSame('pending', $other->fresh()->status);
        $this->post(route('loan.reject', $other), $laf + ['rejection_reason' => 'Income too low'])->assertSessionHas('success');
        $this->assertSame(['rejected', 'Income too low', 'Ada Admin'], [$other->fresh()->status, $other->fresh()->rejection_reason, $other->fresh()->decided_by_name]);
        $this->get(route('client.viewLoan', $other))->assertOk()->assertSee('Rejected By')->assertSee('Income too low');
    }

    public function test_reversing_the_only_payment_restores_everything(): void
    {
        $loan = $this->approvedLoan();
        $this->pay($loan, 366.67);
        $this->assertSame('Paid', $loan->repaymentSchedules()->orderBy('id')->first()->status);

        $this->reverse(LoanPayment::first())->assertSessionHas('success');
        $loan->refresh();
        $this->assertEquals(1100, $loan->loan_balance);
        $this->assertSame('Pending', $loan->repaymentSchedules()->orderBy('id')->first()->status);
        $this->assertSame(0.0, $this->interestIncome());
        $this->assertSame(['Ada Admin', 'Wrong loan'], [LoanPayment::first()->reversed_by_name, LoanPayment::first()->reversal_reason]);

        // Once only
        $this->reverse(LoanPayment::first())->assertSessionHas('error');
        $this->assertEquals(1100, $loan->fresh()->loan_balance);
    }

    public function test_reversing_an_earlier_payment_matches_never_having_recorded_it(): void
    {
        $loan = $this->approvedLoan();
        foreach ([200, 333.33, 450.5] as $amount) {
            $this->pay($loan, $amount)->assertSessionHas('success');
        }
        $this->reverse(LoanPayment::orderBy('id')->skip(1)->first())->assertSessionHas('success');
        $reversed = [LoanPayment::counted()->orderBy('id')->pluck('remaining_balance')->all(), $loan->fresh()->loan_balance, $this->interestIncome()];
        $loan->fresh()->update(['status' => 'closed']);
        Transaction::query()->update(['reversed_at' => now()]);

        $clean = $this->approvedLoan();
        foreach ([200, 450.5] as $amount) {
            $this->pay($clean, $amount)->assertSessionHas('success');
        }
        $this->assertEquals($reversed, [$clean->payments()->orderBy('id')->pluck('remaining_balance')->all(), $clean->fresh()->loan_balance, $this->interestIncome()]);
    }

    public function test_reversing_a_payment_reopens_a_closed_loan_and_it_can_be_paid_again(): void
    {
        $loan = $this->approvedLoan();
        $this->pay($loan, 600, ['payment_method' => 'bank', 'payment_reference' => 'B1']);
        $this->pay($loan, 500);
        $this->assertSame('closed', $loan->fresh()->status);
        $this->assertSame(100.0, $this->interestIncome());

        $this->reverse(LoanPayment::first())->assertSessionHas('success');
        $this->assertSame('approved', $loan->fresh()->status);
        $this->assertEquals(600, $loan->fresh()->loan_balance);

        $this->pay($loan, 600, ['payment_method' => 'bank', 'payment_reference' => 'B1'])->assertSessionHas('success');
        $this->assertSame('closed', $loan->fresh()->status);
        $this->assertSame(100.0, $this->interestIncome());
        $this->assertSame(0, $loan->repaymentSchedules()->where('status', 'Pending')->count());
    }

    public function test_a_reversed_payment_no_longer_hides_that_a_loan_is_overdue(): void
    {
        $loan = $this->approvedLoan();
        $loan->repaymentSchedules()->orderBy('id')->first()->update(['due_date' => now()->subDays(5)]);
        $this->pay($loan, 366.67);
        $this->assertSame([0, 0.0], Loan::overdueTotals(Loan::query()));
        $this->reverse(LoanPayment::first());
        $this->assertSame([1, 366.67], Loan::overdueTotals(Loan::query()));
        $this->assertSame(366.67, $loan->fresh()->nextDue()['overdue']);
        $this->get(route('loans.index'))->assertOk()->assertViewHas('stats', fn ($stats) => $stats['repaid'] === 0.0);
    }

    public function test_only_admins_reverse_and_a_reason_is_needed(): void
    {
        $loan = $this->approvedLoan();
        $loan->update(['created_by' => $this->officer->id]);
        $this->pay($loan, 100);
        $this->reverse(LoanPayment::first(), '')->assertSessionHasErrors('reversal_reason');
        $this->get(route('client.viewLoan', $loan))->assertOk()->assertSee('Reverse this payment?');

        $this->actingAs($this->officer);
        $this->get(route('client.viewLoan', $loan))->assertOk()->assertSee('Ada Admin')->assertDontSee('Reverse this payment?');
        $this->reverse(LoanPayment::first())->assertRedirect('/');
        $this->post(route('transactions.reverse', Transaction::first()), ['reversal_reason' => 'x'])->assertRedirect('/');
        $this->assertSame(0, LoanPayment::whereNotNull('reversed_at')->count());
    }

    public function test_a_payment_whose_interest_cannot_be_matched_is_left_alone(): void
    {
        $loan = $this->approvedLoan();
        $this->pay($loan, 100);
        Transaction::query()->update(['loan_payment_id' => null]);
        $this->reverse(LoanPayment::first())->assertSessionHas('error');
        $this->assertNull(LoanPayment::first()->reversed_at);
        $this->assertEquals(1000, $loan->fresh()->loan_balance);
    }

    public function test_other_income_can_be_reversed(): void
    {
        $reverse = fn (Transaction $t) => $this->post(route('transactions.reverse', $t), ['reversal_reason' => 'Mistake']);

        // LAF comes off the client's balance, but not once it has been used
        $this->post(route('payLaf', $this->client), ['amount_paid' => 500, 'payment_date' => now()->toDateString()]);
        $laf = Transaction::latest('id')->first();
        $this->assertSame('Ada Admin', $laf->recorded_by_name);
        $this->client->fresh()->update(['laf_balance' => 499]);
        $reverse($laf)->assertSessionHas('error');
        $this->client->fresh()->update(['laf_balance' => 700]);
        $reverse($laf)->assertSessionHas('success');
        $reverse($laf)->assertSessionHas('error');
        $this->assertEquals(200, $this->client->fresh()->laf_balance);

        // Insurance is owed again, and blocks approval until it is paid
        $this->client->fresh()->update(['laf_balance' => 10000]);
        $loan = $this->pendingLoan(['insurance_percentage' => 2]);
        $this->post(route('loan.payInsurance', $loan), ['insurance_date' => now()->toDateString()])->assertSessionHas('success');
        $reverse(Transaction::where('type', 'Insurance')->first())->assertSessionHas('success');
        $this->assertTrue($loan->fresh()->owesInsurance());
        $this->post(route('approveLoan', $loan))->assertSessionHas('error');
        $this->post(route('loan.payInsurance', $loan), ['insurance_date' => now()->toDateString()])->assertSessionHas('success');
        $this->post(route('approveLoan', $loan))->assertSessionHas('success');
        $reverse(Transaction::where('type', 'Insurance')->latest('id')->first())->assertSessionHas('error');

        // Interest goes with its repayment
        $this->pay($loan, 100);
        $reverse(Transaction::where('type', 'Fee')->first())->assertSessionHas('error');

        // Listed, not counted
        $this->get(route('getTransactionReport'))->assertOk()->assertSee('Reversed by Ada Admin')
            ->assertViewHas('allTotal', fn ($total) => round($total, 2) === round((float) Transaction::counted()->sum('amount'), 2));
    }

    public function test_an_application_fee_is_recorded_once_and_can_be_reversed(): void
    {
        $loan = $this->pendingLoan();
        $loan->update(['loan_type' => 'manual_fee', 'application_fee' => 50, 'application_fee_paid' => false]);
        $this->post(route('loan.payFee', $loan))->assertSessionHas('success');
        $this->post(route('loan.payFee', $loan))->assertSessionHas('error');
        $fee = Transaction::where('type', 'Application Fee')->sole();
        $this->post(route('transactions.reverse', $fee), ['reversal_reason' => 'Mistake'])->assertSessionHas('success');
        $this->assertEquals(0, $loan->fresh()->application_fee_paid);
        $this->post(route('approveLoan', $loan))->assertSessionHas('error');
    }

    public function test_the_pages_render_with_reversed_payments(): void
    {
        $loan = $this->approvedLoan();
        $this->pay($loan, 100);
        $this->pay($loan, 50);
        $this->reverse(LoanPayment::first(), 'Typed twice');
        $this->get(route('client.viewLoan', $loan))->assertOk()->assertSee('Typed twice')->assertSee('Approved By');
        $this->get(route('client.recentHistory', $this->client))->assertOk()->assertSee('Reversed');
        $this->get(route('payments.create', ['search' => 'Jane']))->assertOk()->assertSee('Paid by');
        $this->get('/')->assertOk();
        $this->pendingLoan();
        $this->get(route('loans.pending'))->assertOk()->assertSee('rejection_reason');
    }
}
