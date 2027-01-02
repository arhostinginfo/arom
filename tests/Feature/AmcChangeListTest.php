<?php

namespace Tests\Feature;

use App\Models\Amc\AmcClient;
use App\Models\Amc\AmcContract;
use App\Models\Amc\AmcPlant;
use App\Models\Amc\AmcPlanter;
use App\Models\Amc\AmcReturn;
use App\Models\Party;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\AmcFixtures;
use Tests\TestCase;

/** Client change list of 29/12/2026, points 1 to 7 and 10. */
class AmcChangeListTest extends TestCase
{
    use AmcFixtures;
    use RefreshDatabase;

    protected $seed = true;

    private function csvRows(string $content): array
    {
        return array_map(fn ($l) => str_getcsv($l), array_values(array_filter(explode("\n", trim(str_replace("\xEF\xBB\xBF", '', $content))))));
    }

    private function file(string $text): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'imp');
        file_put_contents($path, $text);

        return new UploadedFile($path, 'contracts.csv', 'text/csv', null, true);
    }

    public function test_planter_master_size_colour_rate(): void
    {
        $this->actingAs($this->admin());
        $old = AmcPlanter::create(['name' => 'Old planter']);
        $this->post(route('amc.masters.planters.store'), ['name' => 'Round pot', 'size' => '12 inch', 'colour' => 'White', 'rate' => '₹ 1,250.50', 'is_active' => 1])->assertSessionHasNoErrors();
        $p = AmcPlanter::where('name', 'Round pot')->first();
        $this->assertSame(['12 inch', 'White', '1250.50'], [$p->size, $p->colour, $p->rate]);
        $this->get(route('amc.masters.planters.index', ['edit' => $p->id]))->assertOk()
            ->assertSeeInOrder(['<th>Planter Size</th>', '<th>Planter Colour</th>', '<th>Planter Rate (₹)</th>'], false)
            ->assertSee('1,250.50')->assertSee('value="White"', false)->assertSee('value="1250.5"', false);
        // an old planter opens and saves without the new fields; a bad rate is refused; the name still cannot repeat
        $this->put(route('amc.masters.planters.update', $old->id), ['name' => 'Old planter', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->post(route('amc.masters.planters.store'), ['name' => 'X1', 'rate' => 'abc'])->assertSessionHasErrors('rate');
        $this->post(route('amc.masters.planters.store'), ['name' => 'Round pot', 'size' => '14 inch'])->assertSessionHasErrors('name');
    }

    public function test_plant_master_id_colour_category(): void
    {
        $this->actingAs($this->admin());
        $this->post(route('amc.masters.plants.store'), ['plant_code' => 'PL-01', 'name' => 'Areca Palm', 'size' => '4 ft', 'colour' => 'Green', 'category' => 'Indoor', 'rate' => '350', 'is_active' => 1])->assertSessionHasNoErrors();
        $p = AmcPlant::where('name', 'Areca Palm')->first();
        $this->assertSame(['PL-01', '4 ft', 'Green', 'Indoor', '350.00'], [$p->plant_code, $p->size, $p->colour, $p->category, $p->rate]);
        $this->get(route('amc.masters.plants.index', ['edit' => $p->id]))->assertOk()->assertSee('<th>Plant ID</th>', false)->assertSee('<th>Plant Colour</th>', false)
            ->assertSee('<th>Plant Category</th>', false)->assertSee('value="PL-01"', false)->assertSee('value="Indoor"', false);
    }

    public function test_party_poc_saves_lists_exports_and_shows_on_the_client_inventory(): void
    {
        $this->actingAs($this->admin());
        $this->amcMasters();
        $party = Party::where('name', 'Smart Work')->first();
        $data = ['name' => 'Smart Work', 'type' => 'Customer', 'billing_address' => 'Pune', 'status' => 'Active'];
        $this->put(route('admin.parties.update', $party), $data + ['client_poc_name' => ' Rahul Patil ', 'client_poc_number' => '+91 98220 00001'])->assertSessionHasNoErrors();
        $this->assertSame(['Rahul Patil', '+91 98220 00001'], [$party->fresh()->client_poc_name, $party->fresh()->client_poc_number]);
        $this->get(route('admin.parties.edit', $party))->assertSee('value="Rahul Patil"', false);
        $this->get(route('admin.parties.index'))->assertSee('Client POC Name')->assertSee('Rahul Patil');
        $this->put(route('admin.parties.update', $party), $data + ['client_poc_number' => 'call me'])->assertSessionHasErrors('client_poc_number');
        $csv = $this->csvRows($this->get(route('admin.parties.export'))->streamedContent());
        $this->assertSame(['Client POC Name', 'Client POC Number'], array_slice($csv[0], -2));

        // picked on the client page: its details; a customer without any: blank, no error
        $this->getJson(route('amc.lookup.party-poc', $party))->assertOk()->assertExactJson(['name' => 'Rahul Patil', 'number' => '+91 98220 00001']);
        $none = Party::where('name', 'Rich Next')->first();
        $this->getJson(route('amc.lookup.party-poc', $none))->assertOk()->assertExactJson(['name' => null, 'number' => null]);
        $c = $this->amcClient();
        $this->get(route('amc.clients.edit', $c))->assertOk()->assertSee('id="amcPocName" value="Rahul Patil"', false)->assertSee('id="amcPocNumber" value="+91 98220 00001"', false);
        $this->get(route('amc.clients.index'))->assertSee('Rahul Patil');
        $noPoc = $this->amcClient('Rich Next');
        $this->get(route('amc.clients.edit', $noPoc))->assertOk()->assertSee('id="amcPocName" value=""', false);
    }

    public function test_client_inventory_sizes_save_show_export_and_import(): void
    {
        $this->actingAs($this->admin());
        $c = $this->amcClient();
        $m = $this->amcMasters();
        $this->get(route('amc.clients.edit', $c))->assertOk()
            ->assertSeeInOrder(['>Location 2</th>', '>Planter</th>', '>Planter size</th>', '>Planter qty</th>', '>Plant</th>', '>Plant size</th>', '>Plant qty</th>', '>Rate (₹)</th>', '>Amount (₹)</th>'], false);
        $l = $c->lines()->get();
        $send = fn (array $lines) => $this->put(route('amc.clients.update', $c), ['party_id' => $c->party_id, 'amc_vertical_id' => $c->amc_vertical_id, 'lines' => $lines]);
        $send([
            ['id' => $l[0]->id, 'location_1' => 'Tower A', 'location_2' => 'Floor 5 - Lobby', 'amc_planter_id' => $m['ceramic']->id, 'planter_size' => '12 inch', 'planter_qty' => 10,
                'amc_plant_id' => $m['money']->id, 'plant_size' => '2 ft', 'plant_qty' => 10, 'rate' => '5'],
            ['location_1' => 'Tower A', 'location_2' => 'New row', 'amc_plant_id' => $m['rose']->id, 'plant_size' => '3 ft', 'plant_qty' => 1, 'rate' => ''],
        ])->assertSessionHasNoErrors();
        $l = $c->lines()->get();
        $this->assertSame([['12 inch', '2 ft'], [null, '3 ft']], $l->map(fn ($x) => [$x->planter_size, $x->plant_size])->all());
        $this->get(route('amc.clients.edit', $c))->assertSee('value="12 inch"', false)->assertSee('value="3 ft"', false);
        $csv = $this->csvRows($this->get(route('amc.clients.export'))->streamedContent());
        $this->assertSame(['Smart Work', 'AMC + Rental', 'Tower A', 'Floor 5 - Lobby', 'Ceramic round 12 inch', '12 inch', '10', 'Money Plant', '2 ft', '10', '5.00'], $csv[1]);
        // a size box left empty is not sent by the page: the size is cleared
        $send([['id' => $l[0]->id, 'location_1' => 'Tower A', 'amc_planter_id' => $m['ceramic']->id, 'planter_qty' => 10]])->assertSessionHasNoErrors();
        $this->assertNull($c->lines()->first()->planter_size);

        $this->post(route('amc.clients.import'), ['file' => $this->file("Customer name,Business segment,Location 1,Planter,Planter size,Planter qty,Plant,Plant size,Plant qty\nRich Next,AMC,Lobby,Ceramic round 12 inch,14 inch,2,Rose,6 ft,3\n")])->assertSessionHasNoErrors();
        $x = AmcClient::where('name', 'Rich Next')->first()->lines()->first();
        $this->assertSame(['14 inch', '6 ft'], [$x->planter_size, $x->plant_size]);
    }

    /** (31/12/2026) choosing the customer in the AMC Tracker fills the POC in from the Party master */
    public function test_tracker_gets_the_poc_of_the_customer_from_the_party_master(): void
    {
        $this->actingAs($this->admin());
        $c = $this->amcClient('Smart Work');
        $c->party->forceFill(['client_poc_name' => 'Rahul Patil', 'client_poc_number' => '+91 98220 00001'])->save();
        $this->getJson(route('amc.clients.info', $c))->assertOk()->assertJson(['poc_name' => 'Rahul Patil', 'poc_number' => '+91 98220 00001']);
        $this->get(route('amc.contract.create', ['client' => $c->id]))->assertOk()->assertSee('name="client_poc_name" value="Rahul Patil"', false)->assertSee('value="+91 98220 00001"', false);

        $none = $this->amcClient('Rich Next');
        $this->getJson(route('amc.clients.info', $none))->assertOk()->assertJson(['poc_name' => null, 'poc_number' => null]);
        $this->get(route('amc.contract.create', ['client' => $none->id]))->assertOk()->assertSee('name="client_poc_name" value=""', false);
    }

    public function test_tracker_poc_saves_and_shows(): void
    {
        $this->actingAs($this->admin());
        $c = $this->amcClient();
        $m = $this->amcMasters();
        $data = ['amc_client_id' => $c->id, 'amc_type_id' => $m['type']->id, 'start_date' => '01/04/2026', 'end_date' => '31/03/2027', 'billing_cycle' => 'Monthly', 'amount' => '5000', 'status' => 'Active'];
        $this->post(route('amc.contract.store'), $data + ['client_poc_name' => 'Asha', 'client_poc_number' => '98220 00001'])->assertSessionHasNoErrors();
        $k = AmcContract::first();
        $this->assertSame(['Asha', '98220 00001'], [$k->client_poc_name, $k->client_poc_number]);
        $this->get(route('amc.contract.show', $k))->assertOk()->assertSee('value="Asha"', false)->assertSee('value="98220 00001"', false);
        $this->put(route('amc.contract.update', $k), $data)->assertSessionHasNoErrors(); // optional
        $this->put(route('amc.contract.update', $k), $data + ['client_poc_number' => 'x'])->assertSessionHasErrors('client_poc_number');
        $this->get(route('amc.contract.show', $this->amcContract($c)))->assertOk(); // an old contract
    }

    public function test_return_planter_size_and_operation_manager(): void
    {
        $this->actingAs($this->admin());
        $c = $this->amcClient();
        $om = $this->amcEmployee('Mohan', 'Operation Manager');
        $g = $this->amcEmployee('Gopal', 'Gardener');
        $line = $c->lines()->first();
        $data = ['amc_client_id' => $c->id, 'location_1' => 'Tower A', 'request_date' => '01/12/2026', 'operation_manager_id' => $om->id,
            'items' => [['amc_client_line_id' => $line->id, 'planter_size' => '12 inch', 'planter_qty' => 2, 'plant_qty' => 1, 'rate' => '10', 'quality' => 'Dead']]];
        $this->post(route('amc.returns.store'), ['operation_manager_id' => $g->id] + $data)->assertSessionHasErrors('operation_manager_id');
        $this->post(route('amc.returns.store'), $data)->assertSessionHasNoErrors();
        $r = AmcReturn::first();
        $this->assertSame([$om->id, '12 inch'], [$r->operation_manager_id, $r->items->first()->planter_size]);
        $html = $this->get(route('amc.returns.edit', $r))->assertOk()->assertSee('value="12 inch"', false)->assertSee('Mohan')->getContent();
        $this->assertStringContainsString('<th>Location 2</th><th>Planter</th><th>Planter size</th><th>Planter qty</th><th>Plant</th><th>Plant size</th><th>Plant qty</th><th>Rate (₹)</th><th class="r">Amount (₹)</th><th>Quality', $html);
        $this->get(route('amc.returns.index'))->assertSee('Ceramic round 12 inch (12 inch) ×2');
        $this->get(route('amc.returns.history', $c))->assertOk()->assertSee('Mohan')->assertSee('(12 inch)');
        $csv = $this->csvRows($this->get(route('amc.returns.export'))->streamedContent());
        $row = array_combine($csv[0], $csv[1]);
        $this->assertSame(['12 inch', 'Mohan'], [$row['Planter size'], $row['Operation manager']]);
        // an operation manager in use cannot be deleted
        $this->delete(route('amc.employees.destroy', $om));
        $this->assertNotNull($om->fresh());
        // without the new fields
        unset($data['operation_manager_id'], $data['items'][0]['planter_size']);
        $this->put(route('amc.returns.update', $r), $data)->assertSessionHasNoErrors();
        $this->get(route('amc.returns.edit', $r))->assertOk();
    }

    public function test_tracker_import_adds_right_rows_and_reports_the_others(): void
    {
        $this->actingAs($this->admin());
        $c = $this->amcClient();
        $om = $this->amcEmployee('Mohan', 'Operation Manager');
        $this->amcEmployee('Gopal', 'Gardener', ['code' => 'G1']);
        $there = $this->amcContract($c, ['start_date' => '2025-04-01', 'end_date' => '2026-03-31', 'amount' => 777]);

        $tpl = $this->csvRows($this->get(route('amc.contract.template'))->assertOk()->streamedContent());
        $head = 'Customer,Client POC Name,Client POC Number,AMC start date,AMC end date,AMC type,Billing cycle,AMC amount,AMC status,Visit plan,Operation manager,Gardener';
        $this->assertSame(explode(',', $head), $tpl[0]);

        $csv = implode("\n", [$head,
            'Smart Work,Rahul,+91 98220 00001,01/04/2026,31/03/2027,Indoor maintenance,monthly,"1,250.50",active,Weekly,Mohan,G1', // 2: right
            'smart work,,,01/04/2026,31/03/2027,Indoor maintenance,Yearly,9,Active,,,',                                           // 3: same as row 2
            'Smart Work,,,01/04/2025,31/03/2026,Indoor maintenance,Monthly,1,Active,,,',                                          // 4: already there
            'Nobody,,,01/04/2026,31/03/2027,Indoor maintenance,Monthly,1,Active,,,',                                              // 5: no such customer
            'Smart Work,,,31/03/2027,01/04/2026,Indoor maintenance,Monthly,1,Active,,,',                                          // 6: end before start
            'Smart Work,,,2026-04-01,31/02/2027,Indoor maintenance,Monthly,,Active,,,',                                           // 7: two dates, amount
            'Smart Work,,abc,01/04/2026,31/03/2028,Outdoor maintenance,Weekly,1,Maybe,,Ravi,Mohan',                               // 8: number, cycle, status, two people
            ',,,,,,,,,x,,',                                                                                                        // 9: every mandatory cell empty
        ])."\n";
        $this->post(route('amc.contract.import'), ['file' => $this->file($csv)])->assertSessionHasNoErrors()->assertRedirect(route('amc.contract.create'));
        $res = session('amcImport');
        $this->assertSame([8, 1, [5, 6, 7, 8, 9], [3, 4]], [$res['total'], $res['added'], array_column($res['failed'], 'row'), array_column($res['skipped'], 'row')]);
        $this->assertSame(2, AmcContract::count());
        $k = AmcContract::latest('id')->first();
        $this->assertSame([$c->id, 'Rahul', '+91 98220 00001', '2026-04-01', '2027-03-31', 'Monthly', '1250.50', 'Active', 'Weekly', $om->id, 'G1'],
            [$k->amc_client_id, $k->client_poc_name, $k->client_poc_number, $k->start_date->toDateString(), $k->end_date->toDateString(), $k->billing_cycle, $k->amount, $k->status, $k->visit_plan, $k->operation_manager_id, $k->gardener->code]);
        $this->assertSame('777.00', $there->fresh()->amount); // never overwritten
        $why = array_column($res['failed'], 'reasons', 'row');
        $this->assertSame(['Customer "Nobody" is not in the AMC Client Inventory.'], $why[5]);
        $this->assertSame(['The end date must be on or after the start date.'], $why[6]);
        $this->assertSame([3, 5, 7], [count($why[7]), count($why[8]), count($why[9])]);
        $this->assertContains('Gardener "Mohan" is not an active AMC employee whose role is Gardener.', $why[8]);
        $this->withSession(['amcImport' => $res])->get(route('amc.contract.create'))->assertOk()->assertSee('1 imported, 5 failed, 2 skipped')
            ->assertSee('is not a valid date: use dd/mm/yyyy.', false)->assertSee($there->number());
        $this->get(route('amc.contracts.list'))->assertSee($k->number());

        // a file without the columns, and a user without Add
        $this->post(route('amc.contract.import'), ['file' => $this->file("a,b\n1,2\n")])->assertSessionHasErrors('file');
        $this->actingAs($this->amcUser(['amc-contract.view']))->post(route('amc.contract.import'), ['file' => $this->file($csv)])->assertForbidden();
        $this->get(route('amc.contract.show', $k))->assertOk()->assertDontSee('importLayer');
    }
}
