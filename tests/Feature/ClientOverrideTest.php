<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientOverride;
use App\Models\Loan;
use App\Models\LoanProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Needs an empty MySQL database named as in phpunit.xml. */
class ClientOverrideTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Client $client;
    private LoanProduct $product;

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
        $this->client = $this->newClient('0700');
        $this->product = LoanProduct::where('name', 'Standard')->first();
        $this->product->update(['amount_max' => 30000]);
        $this->actingAs($this->admin);
    }

    private function newClient(string $phone): Client
    {
        return Client::create(['name' => 'Jane', 'lname' => 'Doe', 'phone' => $phone, 'laf_balance' => 10000]);
    }

    private function override(array $data)
    {
        return $this->put(route('client-overrides.update', [$this->client, $this->product]), $data + ['reason' => 'Good history']);
    }

    private function apply(?Client $client = null, array $changes = [])
    {
        return $this->post(route('client.loan.store'), $changes + [
            'client_id' => ($client ?? $this->client)->id, 'loan_product_id' => $this->product->id, 'amount' => 20000, 'period' => 4,
            'interest_rate' => 12, 'start_date' => now()->toDateString(), 'end_date' => now()->addMonths(4)->toDateString(),
        ]);
    }

    public function test_only_the_changed_rules_differ_and_only_for_that_client(): void
    {
        $this->override(['groups' => ['fee', 'collateral', 'documents'], 'fee_min' => 5, 'fee_max' => 5, 'collateral_percentage' => 0, 'guarantors_required' => 0])
            ->assertSessionHasNoErrors();

        $this->apply()->assertSessionHasNoErrors();
        $loan = Loan::first();
        $this->assertEquals(9000, $this->client->fresh()->laf_balance);
        // Guarantors were sent but not ticked, so the product's one still applies
        $this->assertSame(['guarantors'], array_column($loan->requirements(), 'key'));
        $this->assertSame(ClientOverride::first()->id, $loan->product_rules['client_override_id']);
        $this->apply(null, ['amount' => 30001])->assertSessionHasErrors('amount');

        $other = $this->newClient('0701');
        $this->apply($other);
        $this->assertEquals(8000, $other->fresh()->laf_balance);
        $this->assertCount(3, Loan::latest('id')->first()->requirements());

        $this->assertEquals(10, $this->product->fresh()->fee_min);
        $this->product->update(['guarantors_required' => 3]);
        $this->assertSame(3, $this->product->fresh()->withOverride($this->client->overrideFor($this->product))->guarantors_required);
    }

    public function test_an_empty_limit_removes_the_limit(): void
    {
        $this->override(['groups' => ['amount'], 'amount_min' => 1, 'amount_max' => ''])->assertSessionHasNoErrors();
        $this->apply(null, ['amount' => 90000])->assertSessionHasNoErrors();
        $this->assertSame(1, Loan::count());
    }

    public function test_an_override_ends_after_its_last_day_but_loans_keep_their_rules(): void
    {
        $this->override(['groups' => ['fee', 'collateral'], 'fee_min' => 5, 'fee_max' => 5, 'collateral_percentage' => 0, 'expires_on' => today()->addDays(2)->toDateString()]);
        $this->travelTo(today()->addDays(2)->setTime(23, 0));
        $this->apply();
        $this->assertEquals(9000, $this->client->fresh()->laf_balance);

        $this->travelTo(today()->addDay());
        $this->assertNull($this->client->overrideFor($this->product));
        $this->apply();
        $this->assertEquals(7000, $this->client->fresh()->laf_balance);
        $this->assertNotContains('collateral', array_column(Loan::first()->requirements(), 'key'));
        $this->get(route('client.recentHistory', $this->client))->assertOk()->assertSee('Expired');
    }

    public function test_mistakes_are_refused(): void
    {
        $this->override(['groups' => []])->assertSessionHasErrors('groups');
        $this->override(['groups' => ['name']])->assertSessionHasErrors('groups.0');
        $this->override(['groups' => ['period'], 'period_max' => 3, 'reason' => ''])->assertSessionHasErrors('reason');
        $this->override(['groups' => ['fee'], 'fee_min' => 6, 'fee_max' => 5])->assertSessionHasErrors('fee_max');
        $this->override(['groups' => ['documents'], 'required_documents' => ['Nonsense']])->assertSessionHasErrors('required_documents.0');
        $this->override(['groups' => ['period'], 'period_max' => 3, 'expires_on' => today()->subDay()->toDateString()])->assertSessionHasErrors('expires_on');
        $this->assertSame(0, ClientOverride::count());
    }

    public function test_every_change_stays_in_the_history(): void
    {
        $this->override(['groups' => ['period'], 'period_max' => 3, 'reason' => 'First reason']);
        $this->override(['groups' => ['period'], 'period_max' => 9, 'reason' => 'Second reason']);
        $this->assertSame(['period_max' => 9], $this->client->overrideFor($this->product)->rules);

        $remove = fn ($data) => $this->delete(route('client-overrides.destroy', [$this->client, $this->product]), $data);
        $remove([])->assertSessionHasErrors('removal_reason');
        $remove(['removal_reason' => 'Third reason'])->assertSessionHas('success');
        $remove(['removal_reason' => 'Again'])->assertSessionHas('error');
        $this->assertNull($this->client->overrideFor($this->product));

        $this->get(route('client.recentHistory', $this->client))->assertOk()
            ->assertSeeInOrder(['Third reason', 'Second reason', 'First reason'])->assertSee('3 months')->assertSee('Admin');

        // Deleting the product would delete the history
        $this->delete(route('loan-products.destroy', $this->product))->assertSessionHas('error');
        $this->assertSame(3, ClientOverride::count());
    }

    public function test_officers_see_the_rules_but_cannot_change_them(): void
    {
        $this->override(['groups' => ['period'], 'period_max' => 3]);
        $officer = User::create(['name' => 'Officer', 'username' => 'o', 'email' => 'o@example.test', 'phone' => '2', 'password' => 'x', 'role' => 'officer', 'status' => 'active']);
        $this->actingAs($officer);

        $this->get(route('client.recentHistory', $this->client))->assertOk()->assertSee('3 months')->assertDontSee('Change Rules');
        $this->get(route('client-overrides.edit', [$this->client, $this->product]))->assertRedirect('/');
        $this->override(['groups' => ['period'], 'period_max' => 60])->assertRedirect('/');
        $this->delete(route('client-overrides.destroy', [$this->client, $this->product]), ['removal_reason' => 'x'])->assertRedirect('/');
        $this->assertSame(1, ClientOverride::count());
    }

    public function test_the_forms_show_the_rules_in_force(): void
    {
        $this->override(['groups' => ['fee', 'documents'], 'fee_min' => 5, 'fee_max' => 5]);
        $this->get(route('client-overrides.edit', [$this->client, $this->product]))->assertOk()->assertSee('Product: 10%')->assertSee('Go back to the product');
        $this->get(route('client.loan.create', $this->client))->assertOk()->assertSee('Some rules are changed for this client')->assertSee('5% LAF');
        $this->get(route('client.loan.create', $this->newClient('0701')))->assertOk()->assertDontSee('Some rules are changed');
        $this->apply();
        $this->get(route('client.viewLoan', Loan::first()))->assertOk()->assertSee('With rules changed for this client');
    }
}
