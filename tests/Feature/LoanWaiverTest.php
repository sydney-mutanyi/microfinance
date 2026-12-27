<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Loan;
use App\Models\LoanProduct;
use App\Models\LoanWaiver;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Needs an empty MySQL database named as in phpunit.xml. */
class LoanWaiverTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Client $client;
    private Loan $loan;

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
        $this->admin = User::create(['name' => 'Admin', 'username' => 'a', 'email' => 'a@example.test', 'phone' => '1', 'password' => 'x', 'role' => 'admin', 'status' => 'active']);
        $this->client = Client::create(['name' => 'Jane', 'lname' => 'Doe', 'phone' => '0700', 'laf_balance' => 10000]);
        LoanProduct::where('name', 'Standard')->update(['required_documents' => json_encode(['National ID Copy', 'Payslip'])]);
        $this->actingAs($this->admin);
        $this->loan = $this->newLoan();
    }

    private function newLoan(): Loan
    {
        $this->post(route('client.loan.store'), [
            'client_id' => $this->client->id, 'loan_product_id' => LoanProduct::where('name', 'Standard')->value('id'), 'amount' => 20000,
            'period' => 4, 'interest_rate' => 12, 'start_date' => now()->toDateString(), 'end_date' => now()->addMonths(4)->toDateString(),
        ])->assertSessionHasNoErrors();

        return Loan::latest('id')->first();
    }

    private function waive(string $requirement, string $reason = 'Long-standing client')
    {
        return $this->post(route('loan-waivers.store', $this->loan), compact('requirement', 'reason'));
    }

    public function test_a_waiver_lets_one_requirement_go_on_one_loan(): void
    {
        $other = $this->newLoan();
        $submit = fn () => $this->post(route('loan.application.submit', $this->loan));

        $this->waive('guarantors')->assertSessionHas('success');
        $this->waive('collateral');
        $this->waive('documents:Payslip');
        $submit()->assertSessionHas('error', fn ($m) => str_contains($m, 'National ID Copy') && !str_contains($m, 'Payslip') && !str_contains($m, 'guarantor'));
        $this->waive('documents:National ID Copy');
        $submit()->assertSessionHas('success');
        $this->post(route('approveLoan', $this->loan))->assertSessionHas('success');

        $this->assertCount(4, array_filter($other->requirements(), fn ($item) => !$item['met']));
        $this->assertSame('1 guarantor', LoanWaiver::first()->label);
        $this->assertSame('Admin', LoanWaiver::first()->created_by_name);
    }

    public function test_a_withdrawn_waiver_no_longer_counts_but_stays_on_record(): void
    {
        $this->waive('guarantors');
        $waiver = LoanWaiver::first();
        $this->delete(route('loan-waivers.destroy', [$this->newLoan(), $waiver]))->assertNotFound();
        $this->delete(route('loan-waivers.destroy', [$this->loan, $waiver]))->assertSessionHas('success');

        $this->assertFalse(collect($this->loan->requirements())->firstWhere('id', 'guarantors')['met']);
        $this->assertSame('Admin', $waiver->fresh()->withdrawn_by_name);
        $this->waive('guarantors')->assertSessionHas('success');
        $this->assertSame(2, LoanWaiver::count());
    }

    public function test_mistakes_are_refused(): void
    {
        $this->waive('guarantors', '')->assertSessionHasErrors('reason');
        $this->waive('fee')->assertSessionHas('error');
        $this->waive('guarantors');
        $this->waive('guarantors')->assertSessionHas('error'); // already waived
        $this->assertSame(1, LoanWaiver::count());
    }

    public function test_waivers_are_fixed_once_the_loan_is_decided(): void
    {
        $this->waive('guarantors');
        foreach (['approved', 'rejected', 'closed'] as $status) {
            $this->loan->update(['status' => $status]);
            $this->waive('collateral')->assertSessionHas('error');
            $this->delete(route('loan-waivers.destroy', [$this->loan, LoanWaiver::first()]))->assertSessionHas('error');
        }
        $this->assertSame(1, LoanWaiver::whereNull('withdrawn_at')->count());
    }

    public function test_the_pages_show_waivers(): void
    {
        foreach (['loan.application.requirements', 'client.viewLoan'] as $page) {
            $this->get(route($page, $this->loan))->assertOk()->assertSee('Waive for This Loan');
        }
        $this->waive('guarantors', 'Known to the branch');
        foreach (['loan.application.requirements', 'client.viewLoan'] as $page) {
            $this->get(route($page, $this->loan))->assertOk()->assertSee('Withdraw Waiver')->assertSee('Known to the branch');
        }

        // The record stays on the loan after the decision
        $this->loan->update(['status' => 'approved']);
        $this->get(route('client.viewLoan', $this->loan))->assertOk()->assertSee('Known to the branch')->assertDontSee('Withdraw Waiver');
    }

    public function test_officers_cannot_waive(): void
    {
        $this->waive('guarantors');
        $officer = User::create(['name' => 'Officer', 'username' => 'o', 'email' => 'o@example.test', 'phone' => '2', 'password' => 'x', 'role' => 'officer', 'status' => 'active']);
        $this->loan->update(['created_by' => $officer->id]);
        $this->actingAs($officer);

        $this->get(route('client.viewLoan', $this->loan))->assertOk()->assertSee('Waived')->assertDontSee('Waive for This Loan')->assertDontSee('Withdraw Waiver');
        $this->waive('collateral')->assertRedirect('/');
        $this->delete(route('loan-waivers.destroy', [$this->loan, LoanWaiver::first()]))->assertRedirect('/');
        $this->assertSame(1, LoanWaiver::whereNull('withdrawn_at')->count());
    }
}
