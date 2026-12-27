<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Loan;
use App\Models\LoanProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Needs an empty MySQL database named as in phpunit.xml. */
class LoanProductTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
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
        Storage::fake('local');
        $this->admin = User::create(['name' => 'Admin', 'username' => 'a', 'email' => 'a@example.test', 'phone' => '1', 'password' => 'x', 'role' => 'admin', 'status' => 'active']);
        $this->client = Client::create(['name' => 'Jane', 'lname' => 'Doe', 'phone' => '0700', 'id_no' => '111', 'laf_balance' => 10000]);
        $this->actingAs($this->admin);
    }

    private function product(array $changes = []): LoanProduct
    {
        $product = LoanProduct::where('name', 'Standard')->first();
        $product->update($changes);

        return $product;
    }

    private function apply(LoanProduct $product, array $changes = [])
    {
        return $this->post(route('client.loan.store'), $changes + [
            'client_id' => $this->client->id, 'loan_product_id' => $product->id, 'amount' => 20000, 'period' => 4,
            'interest_rate' => 12, 'start_date' => now()->toDateString(), 'end_date' => now()->addMonths(4)->toDateString(),
        ]);
    }

    private function addGuarantor(Loan $loan, string $id = '222')
    {
        return $this->post(route('guarantor.store'), ['loanId' => $loan->id, 'name' => 'G', 'phone' => '1', 'id_number' => $id, 'relationship' => 'Friend', 'address' => 'Town']);
    }

    private function addCollateral(Loan $loan, int $value)
    {
        return $this->post(route('collateral.store', $loan), ['security_type' => 'Logbook', 'description' => 'Car', 'estimated_value' => $value]);
    }

    private function addDocument(Loan $loan, string $type)
    {
        return $this->post(route('document.upload', $loan), ['document_type' => $type, 'document_file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]);
    }

    public function test_the_first_products_keep_the_fees_that_were_fixed_in_the_code(): void
    {
        $this->apply($this->product())->assertSessionHasNoErrors();
        $this->assertEquals(8000, $this->client->fresh()->laf_balance);

        $manual = LoanProduct::where('name', 'Manual Fee')->first();
        $this->apply($manual)->assertSessionHasErrors('application_fee_percentage');
        $this->apply($manual, ['application_fee_percentage' => 6])->assertSessionHasErrors('application_fee_percentage');
        $this->apply($manual, ['application_fee_percentage' => 3])->assertSessionHasNoErrors();
        $loan = Loan::latest('id')->first();
        $this->assertSame('manual_fee', $loan->loan_type);
        $this->assertEquals(600, $loan->application_fee);
        $this->assertEquals(8000, $this->client->fresh()->laf_balance);
    }

    public function test_an_application_must_be_within_the_products_limits(): void
    {
        $product = $this->product(['amount_min' => 5000, 'amount_max' => 30000, 'period_max' => 6, 'interest_min' => 10, 'interest_max' => 15]);

        $this->apply($product, ['amount' => 4999])->assertSessionHasErrors('amount');
        $this->apply($product, ['amount' => 30001])->assertSessionHasErrors('amount');
        $this->apply($product, ['period' => 7])->assertSessionHasErrors('period');
        $this->apply($product, ['interest_rate' => 9])->assertSessionHasErrors('interest_rate');
        $this->apply($product, ['interest_rate' => 16])->assertSessionHasErrors('interest_rate');
        $this->apply($product, ['loan_product_id' => ''])->assertSessionHasErrors('loan_product_id');
        $product->update(['is_active' => false]);
        $this->apply($product)->assertSessionHasErrors('loan_product_id');

        $this->assertSame(0, Loan::count());
        $this->assertEquals(10000, $this->client->fresh()->laf_balance);
    }

    public function test_a_fixed_fee_cannot_be_changed_from_the_form(): void
    {
        $this->apply($this->product(), ['application_fee_percentage' => 1])->assertSessionHasNoErrors();
        $this->assertEquals(8000, $this->client->fresh()->laf_balance);
    }

    public function test_requirements_are_enforced_at_submission_and_approval(): void
    {
        $this->apply($this->product(['guarantors_required' => 2, 'required_documents' => ['National ID Copy', 'Payslip']]));
        $loan = Loan::first();
        $submit = fn () => $this->post(route('loan.application.submit', $loan));

        $submit()->assertSessionHas('error');
        $this->addGuarantor($loan, '111')->assertSessionHasErrors('id_number'); // the client
        $this->addGuarantor($loan, '222')->assertSessionHasNoErrors();
        $this->addGuarantor($loan, '222')->assertSessionHasErrors('id_number'); // the same person again
        $this->addGuarantor($loan, '333')->assertSessionHasNoErrors();
        $this->addCollateral($loan, 19999);
        $this->addDocument($loan, 'National ID Copy');
        $submit()->assertSessionHas('error', fn ($m) => str_contains($m, 'Collateral') && str_contains($m, 'Payslip') && !str_contains($m, 'guarantor'));
        $this->assertSame('draft', $loan->fresh()->status);

        // Reaching pending some other way does not get it approved
        $loan->update(['status' => 'pending']);
        $this->post(route('approveLoan', $loan))->assertSessionHas('error');
        $this->assertSame('pending', $loan->fresh()->status);
        $loan->update(['status' => 'draft']);

        $this->addCollateral($loan, 1);
        $this->addDocument($loan, 'Payslip');
        $submit()->assertSessionHas('success');
        $this->post(route('approveLoan', $loan))->assertSessionHas('success');
        $this->assertSame('approved', $loan->fresh()->status);
        $this->assertSame(4, $loan->repaymentSchedules()->count());
    }

    public function test_editing_a_product_does_not_change_existing_loans(): void
    {
        $product = $this->product(['guarantors_required' => 0, 'collateral_percentage' => 0, 'required_documents' => []]);
        $this->apply($product);
        $product->update(['guarantors_required' => 5]);

        $this->post(route('loan.application.submit', Loan::first()))->assertSessionHas('success');
    }

    public function test_unpaid_loans_block_an_application_and_an_approval(): void
    {
        $product = $this->product(['guarantors_required' => 0, 'collateral_percentage' => 0, 'required_documents' => [], 'unpaid_loans_max' => 0]);
        $this->apply($product);
        $this->apply($product);
        [$first, $second] = Loan::orderBy('id')->get()->all();
        Loan::query()->update(['status' => 'pending']);

        $this->post(route('approveLoan', $first))->assertSessionHas('success');
        $this->post(route('approveLoan', $second))->assertSessionHas('error');
        $this->apply($product)->assertSessionHas('error');
        $this->assertSame(2, Loan::count());
        $this->assertEquals(6000, $this->client->fresh()->laf_balance);

        $first->fresh()->update(['status' => 'closed']);
        $this->post(route('approveLoan', $second))->assertSessionHas('success');
    }

    public function test_only_admins_manage_products_and_used_ones_cannot_be_deleted(): void
    {
        $form = [
            'name' => 'Emergency', 'is_active' => 1, 'fee_type' => 'manual_fee', 'fee_min' => 0, 'fee_max' => 0, 'interest_min' => 5,
            'amount_min' => 100, 'guarantors_required' => 0, 'collateral_percentage' => 0,
            'repayment_frequencies' => ['monthly'], 'insurance_percentage' => 0,
        ];
        $this->post(route('loan-products.store'), ['fee_max' => 0, 'fee_min' => 1] + $form)->assertSessionHasErrors('fee_max');
        $this->post(route('loan-products.store'), $form)->assertSessionHasNoErrors();
        $product = LoanProduct::where('name', 'Emergency')->first();
        $this->assertSame([], $product->required_documents);
        $this->put(route('loan-products.update', $product), ['interest_min' => 6] + $form)->assertSessionHasNoErrors();

        // No fee means there is nothing to pay before approval
        $this->apply($product->fresh());
        $loan = Loan::first();
        $this->post(route('loan.application.submit', $loan));
        $this->post(route('approveLoan', $loan))->assertSessionHas('success');

        $this->delete(route('loan-products.destroy', $product))->assertSessionHas('error');
        $this->delete(route('loan-products.destroy', $this->product()))->assertSessionHas('success');

        $this->admin->update(['role' => 'officer']);
        $this->actingAs($this->admin->fresh());
        $status = $this->get(route('loan-products.index'))->status();
        $this->assertNotSame(200, $status);
        $this->post(route('loan-products.store'), ['name' => 'Mine'] + $form);
        $this->assertFalse(LoanProduct::where('name', 'Mine')->exists());
    }

    public function test_the_pages_render(): void
    {
        $this->get(route('loan-products.index'))->assertOk()->assertSee('Manual Fee');
        $this->get(route('loan-products.create'))->assertOk();
        $this->get(route('loan-products.edit', $this->product()))->assertOk();
        $this->get(route('client.loan.create', $this->client))->assertOk()->assertSee('Standard');
        $this->apply($this->product());
        $loan = Loan::first();
        $this->get(route('loan.application.requirements', $loan))->assertOk()->assertSee('Not ready to submit yet');
        $this->get(route('client.viewLoan', $loan))->assertOk()->assertSee('Collateral worth at least Ksh 20,000');

        // A loan from before products existed
        $loan->update(['loan_product_id' => null, 'product_rules' => null]);
        $this->get(route('loan.application.requirements', $loan))->assertOk()->assertSee('Ready to submit?');
        $this->get(route('client.viewLoan', $loan))->assertOk();
    }
}
