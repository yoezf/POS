<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Services\ReportService;
use App\Services\SaleService;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;
    private User $admin;
    private User $kasir;
    private SaleService $sales;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        Setting::put(['setup_completed_at' => now()->toDateTimeString(), 'payment_methods' => ['cash']]);
        $this->outlet = Outlet::create(['name' => 'A']);
        $this->admin = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $this->admin->assignRole('Admin');
        $this->kasir = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $this->kasir->assignRole('Kasir');
        $this->sales = app(SaleService::class);
    }

    private function add(array $extra = [])
    {
        return $this->actingAs($this->admin)->post(route('expenses.store', ['outlet' => $this->outlet->id]), $extra + [
            'category_id' => ExpenseCategory::where('name', 'Sewa')->value('id'), 'spent_on' => today()->toDateString(), 'amount' => 1000000,
        ]);
    }

    public function test_only_the_right_role_records_expenses_and_bad_input_is_refused(): void
    {
        $this->actingAs($this->kasir)->get(route('expenses.index'))->assertForbidden();
        $this->add(['amount' => 0])->assertSessionHasErrors('amount');
        $this->add(['spent_on' => today()->addDay()->toDateString()])->assertSessionHasErrors('spent_on');
        $this->assertSame(0, Expense::count());
        $this->add()->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->get(route('expenses.index'))->assertOk()->assertSee('Sewa')->assertSee('Rp1.000.000');
    }

    public function test_net_profit_subtracts_expenses_by_category_and_a_deleted_one_no_longer_counts(): void
    {
        $this->add();
        $this->add(['category_id' => ExpenseCategory::where('name', 'Gaji')->value('id'), 'amount' => 500000]);
        $this->add(['spent_on' => today()->subMonths(2)->toDateString(), 'amount' => 9999999]); // outside the range
        $p = app(ReportService::class)->profit([$this->outlet->id], today()->startOfMonth(), today());
        $this->assertEqualsWithDelta(1500000, $p['expenses'], 0.01);
        $this->assertEqualsWithDelta($p['profit'] - 1500000, $p['netProfit'], 0.01);
        $this->assertSame(['Sewa', 'Gaji'], $p['expenseRows']->pluck('name')->all());

        $this->actingAs($this->admin)->delete(route('expenses.destroy', Expense::where('amount', 1000000)->first()))->assertRedirect();
        $this->assertEqualsWithDelta(500000, app(ReportService::class)->profit([$this->outlet->id], today()->startOfMonth(), today())['expenses'], 0.01);
        $this->assertSame(3, Expense::withTrashed()->count()); // the trace stays
    }

    public function test_cash_taken_from_the_drawer_lowers_the_expected_cash_of_the_open_shift(): void
    {
        $this->add(['from_drawer' => 1])->assertSessionHasErrors('from_drawer'); // no open shift yet
        $shift = $this->sales->openShift($this->kasir, $this->outlet->id, 100000);
        $menu = Product::create(['name' => 'Es', 'type' => 'menu', 'unit_id' => Unit::where('name', 'Pcs')->value('id'), 'price' => 20000, 'track_stock' => false]);
        $this->sales->checkout($this->kasir, $this->outlet->id, ['items' => [['product_id' => $menu->id, 'qty' => 1]], 'payments' => [['method' => 'cash', 'amount' => 20000]]]);
        $this->assertEqualsWithDelta(120000, $this->sales->shiftSummary($shift)['expected_cash'], 0.01);

        $this->add(['from_drawer' => 1, 'amount' => 30000])->assertSessionHasNoErrors();
        $summary = $this->sales->shiftSummary($shift);
        $this->assertEqualsWithDelta(90000, $summary['expected_cash'], 0.01);
        $this->assertEqualsWithDelta(30000, $summary['drawer_expenses'], 0.01);

        $this->add(['amount' => 40000])->assertSessionHasNoErrors(); // not from the drawer: the cash count is untouched
        $this->assertEqualsWithDelta(90000, $this->sales->shiftSummary($shift)['expected_cash'], 0.01);
    }

    public function test_the_profit_page_shows_net_profit(): void
    {
        $this->add();
        $this->actingAs($this->admin)->get(route('reports.profit'))->assertOk()->assertSee('Laba bersih')->assertSee('Sewa');
    }
}
