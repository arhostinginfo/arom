<?php

namespace Tests\Feature;

use App\Models\Currency;
use App\Models\FinancialYear;
use App\Models\Party;
use App\Models\Unit;
use App\Models\User;
use App\Services\PurchaseDashboard;
use App\Services\SalesDashboard;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Sales and Purchase dashboards (29/12/2026): figures of their own module, unit and year, and their rights. */
class ModuleDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Unit $unit;

    private FinancialYear $year;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->unit = Unit::first();
        $this->year = FinancialYear::forDate(now());
    }

    private function user(array $perms): User
    {
        $role = Role::findOrCreate('dash '.(++$this->n), 'web');
        $role->syncPermissions(Access::expand($perms));
        $u = User::create(['name' => 'D'.$this->n, 'email' => 'd'.$this->n.'@nursery.local', 'mobile' => '970000000'.$this->n, 'password' => 'Secret2026', 'status' => 'Active']);
        $u->assignRole($role);
        $u->units()->sync(Unit::pluck('id'));

        return $u;
    }

    private function row(string $table, array $data): int
    {
        return DB::table($table)->insertGetId($data + ['unit_id' => $this->unit->id, 'financial_year_id' => $this->year->id, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function invoice(Party $p, string $type, float $total, array $over = []): int
    {
        return $this->row('sales_invoices', $over + ['invoice_type' => $type, 'invoice_no' => $type.(++$this->n), 'invoice_date' => today()->toDateString(), 'party_id' => $p->id,
            'currency_id' => Currency::defaultId(), 'shipping_address' => 'x', 'supply_type' => 'Intra-state', 'grand_total' => $total]);
    }

    private function grn(Party $p, string $type, float $total, array $over = []): int
    {
        return $this->row('grns', $over + ['invoice_type' => $type, 'grn_no' => 'G'.(++$this->n), 'grn_date' => today()->toDateString(), 'party_id' => $p->id, 'currency_id' => Currency::defaultId(),
            'invoice_no' => 'S'.$this->n, 'invoice_date' => today()->toDateString(), 'invoice_amount' => $total, 'supply_type' => 'Intra-state', 'grand_total' => $total,
            'match_status' => 'Matched', 'quality_status' => 'Approved', 'status' => 'Saved']);
    }

    private function tiles(array $d): array
    {
        return array_column($d['tiles'], 'value', 'key');
    }

    public function test_sales_dashboard_figures(): void
    {
        $a = Party::create(['name' => 'Alpha', 'type' => 'Customer', 'status' => 'Active', 'currency_id' => Currency::defaultId()]);
        $b = Party::create(['name' => 'Beta', 'type' => 'Both', 'status' => 'Active']);
        $usd = Currency::where('code', 'USD')->value('id');
        $this->invoice($a, 'Sales', 1000.50);
        $this->invoice($b, 'Sales', 125000);
        $this->invoice($a, 'Sales', 999, ['status' => 'Cancelled']);
        $this->invoice($a, 'Sales', 500, ['currency_id' => $usd]);
        $this->invoice($a, 'Credit', 200);
        $other = Unit::whereKeyNot($this->unit->id)->first() ?? Unit::create(['code' => 'U9', 'name' => 'Other unit']);
        $this->invoice($b, 'Sales', 7777, ['unit_id' => $other->id]);
        $this->grn($b, 'Purchase', 4444); // another module: never in Sales
        $lastYear = FinancialYear::forDate(now()->subYear());
        $this->invoice($b, 'Sales', 8888, ['financial_year_id' => $lastYear->id, 'invoice_date' => now()->subYear()->toDateString()]);

        $item = $this->item();
        $so = $this->row('sales_orders', ['so_no' => 'SO1', 'party_id' => $a->id, 'po_number' => 'P1', 'start_date' => today()->toDateString(), 'status' => 'Approved', 'total_value' => 1000]);
        DB::table('sales_order_lines')->insert(['sales_order_id' => $so, 'line_no' => 1, 'item_id' => $item, 'quantity' => 10, 'rate' => 100, 'amount' => 1000, 'delivery_date' => today()->toDateString(), 'invoiced_quantity' => 4]);
        $this->row('sales_orders', ['so_no' => 'SO2', 'party_id' => $b->id, 'po_number' => 'P2', 'start_date' => today()->toDateString(), 'status' => 'Pending approval', 'total_value' => 50]);

        $d = app(SalesDashboard::class)->data($this->unit, $this->year);
        $t = $this->tiles($d);
        $this->assertSame(['₹1,26,001', '₹1,26,001', '2', '1', '1', '₹200', '₹0'], [$t['total'], $t['month'], $t['orders'], $t['pending'], $t['approval'], $t['credit'], $t['debit']]);
        $this->assertStringContainsString('₹600 still to bill', array_column($d['tiles'], 'hint', 'key')['pending']);
        $this->assertSame([['Beta', 125000.0], ['Alpha', 1000.5]], array_map(fn ($p) => [$p['name'], $p['value']], $d['top']));
        $this->assertEqualsWithDelta(126000.5, array_sum(array_map(fn ($r) => $r['values'][0], $d['monthly']['table'])), 0.001);
        $this->assertStringStartsWith('1 tax invoice in another currency is not', $d['foreign']);
        $this->assertCount(12, $d['monthly']['table']);

        // the page follows the unit on the top bar
        $u = $this->user(['sales-dashboard.view']);
        $page = $this->actingAs($u)->withSession(['unit_id' => $this->unit->id])->get(route('sales.dashboard'))->assertOk()->assertSee('₹1,26,001')->assertSee('Top customers')->assertSee($this->year->label());
        $page->assertDontSee(route('sales.orders.show', $so)); // no right to the order: no link
        $this->withSession(['unit_id' => $other->id])->get(route('sales.dashboard'))->assertOk()->assertSee('₹7,777')->assertDontSee('₹1,26,001');
        $this->get(route('purchase.dashboard'))->assertForbidden();
        $this->actingAs($this->user(['sales-dashboard.view', 'sales-order.view']))->withSession(['unit_id' => $this->unit->id])->get(route('sales.dashboard'))->assertSee(route('sales.orders.show', $so));
    }

    public function test_purchase_dashboard_figures(): void
    {
        $s = Party::create(['name' => 'Seeds Co', 'type' => 'Supplier', 'status' => 'Active']);
        $this->grn($s, 'Purchase', 3000);
        $this->grn($s, 'Purchase', 500, ['grn_no' => null, 'grn_date' => null, 'match_status' => 'Pending match', 'quality_status' => 'Pending']);
        $this->grn($s, 'Purchase', 600, ['quality_status' => 'Pending']);
        $this->grn($s, 'Purchase', 9999, ['status' => 'Cancelled']);
        $this->grn($s, 'Debit', 70);
        $this->invoice($s, 'Sales', 5555); // another module

        $po = $this->row('purchase_orders', ['po_no' => 'PO1', 'po_date' => today()->toDateString(), 'party_id' => $s->id, 'supply_type' => 'Intra-state', 'grand_total' => 1062, 'status' => 'Partly received']);
        $item = $this->item();
        DB::table('purchase_order_lines')->insert(['purchase_order_id' => $po, 'line_no' => 1, 'item_id' => $item, 'quantity' => 10, 'uom_id' => $this->id('uoms', ['code' => 'NOS', 'description' => 'Numbers']), 'rate' => 100, 'discount_percent' => 10,
            'taxable_value' => 900, 'tax_structure_id' => $this->id('tax_structures', ['name' => 'GST 18']), 'total' => 1062, 'received_quantity' => 4]);

        $d = app(PurchaseDashboard::class)->data($this->unit, $this->year);
        $t = $this->tiles($d);
        $this->assertSame(['₹4,100', '₹4,100', '1', '1', '0', '1', '1', '₹0 / ₹70'], [$t['total'], $t['month'], $t['orders'], $t['pending'], $t['approval'], $t['match'], $t['quality'], $t['notes']]);
        $this->assertStringContainsString('₹540 still to receive', array_column($d['tiles'], 'hint', 'key')['pending']);
        $this->assertSame('Seeds Co', $d['top'][0]['name']);

        $this->actingAs($this->user(['purchase-dashboard.view']))->get(route('purchase.dashboard'))->assertOk()->assertSee('₹4,100')->assertSee('Top suppliers');
        $this->get(route('sales.dashboard'))->assertForbidden();
    }

    public function test_empty_dashboards_and_menu(): void
    {
        $admin = User::where('email', 'admin@nursery.local')->first();
        $this->actingAs($admin)->get(route('sales.dashboard'))->assertOk()->assertSee('No sales orders this year yet.')->assertSee(route('purchase.dashboard'));
        $this->get(route('purchase.dashboard'))->assertOk()->assertSee('No purchase orders this year yet.');
        $this->actingAs($this->user(['tax-invoice.view']))->get(route('sales.invoices.index'))->assertOk()->assertDontSee(route('sales.dashboard'));
    }

    /** An id of a table: its first row, else a new one. */
    private function id(string $table, array $data): int
    {
        return (int) (DB::table($table)->value('id') ?? DB::table($table)->insertGetId($data));
    }

    private function item(): int
    {
        return DB::table('items')->insertGetId(['item_no' => 'I'.(++$this->n), 'description' => 'Item', 'type' => 'Both', 'status' => 'Active', 'hsn_sac_code_id' => $this->id('hsn_sac_codes', ['code' => '0602']),
            'uom_id' => $this->id('uoms', ['code' => 'NOS', 'description' => 'Numbers']), 'item_category_id' => $this->id('item_categories', ['name' => 'Plants']), 'tax_structure_id' => $this->id('tax_structures', ['name' => 'GST 18'])]);
    }
}
