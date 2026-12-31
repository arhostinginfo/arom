<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Amc\AmcClient;
use App\Models\Amc\AmcClientLine;
use App\Models\Amc\AmcReturn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\AmcFixtures;
use Tests\TestCase;

/**
 * (24/11/2026) AMC Client Inventory: each entry has a Rate and Amount = Rate x Plant qty, with a total per Location and for
 * the customer. (28/11/2026) The Rate is typed on each entry (pre-filled from the Plant master, can be changed) and saved
 * on the entry; an entry saved before (NULL) shows the Plant master's. Return & Replace rows take the entry's Rate as
 * their default and can change it too.
 */
class AmcClientInventoryRateTest extends TestCase
{
    use AmcFixtures;
    use RefreshDatabase;

    protected $seed = true;

    private function clientHead(AmcClient $c): array
    {
        return ['party_id' => $c->party_id, 'amc_vertical_id' => $c->amc_vertical_id];
    }

    public function test_rate_box_is_prefilled_from_the_plant_master_for_old_entries(): void
    {
        $admin = $this->admin();
        $m = $this->amcMasters();
        $m['rose']->update(['rate' => '1200.50']);
        // entries saved before the Rate was typed: rate NULL
        $c = $this->amcClient('Smart Work', [
            ['location_1' => 'Tower A', 'location_2' => 'Floor 5', 'amc_planter_id' => $m['ceramic']->id, 'planter_qty' => 4, 'amc_plant_id' => $m['rose']->id, 'plant_qty' => 5],
            ['location_1' => 'Tower A', 'location_2' => 'Floor 6', 'amc_plant_id' => $m['money']->id, 'plant_qty' => 2],
            ['location_1' => 'Tower B', 'location_2' => 'Lobby', 'amc_plant_id' => $m['rose']->id, 'plant_qty' => 1],
        ]);
        $this->assertNull($c->lines()->first()->rate);

        $html = $this->actingAs($admin)->get(route('amc.clients.edit', $c))->assertOk()->getContent();
        $this->assertSame(3, substr_count($html, '<th class="r" style="min-width:90px">Rate (₹)</th>')); // 2 Locations + the new-Location template
        $this->assertStringContainsString('data-rate="1200.50"', $html);
        // an editable box on every entry, filled with the Plant master's rate
        $this->assertStringContainsString('name="lines[0][rate]" value="1200.50" inputmode="decimal" maxlength="15" aria-label="Rate (₹)" placeholder="0.00" data-inv-rate data-default="1200.50"', $html);
        $this->assertStringContainsString('name="lines[1][rate]" value="" inputmode="decimal"', $html);   // Money Plant has no rate
        $this->assertStringContainsString('<span data-inv-amount>6,002.50</span>', $html);   // 1200.50 x 5
        $this->assertStringContainsString('<span data-inv-amount></span>', $html);
        $this->assertStringContainsString('<b data-inv-loctotal>6,002.50</b>', $html);       // Tower A
        $this->assertStringContainsString('<b data-inv-loctotal>1,200.50</b>', $html);       // Tower B
        $this->assertStringContainsString('<span id="amcInvTotal">7,203.00</span>', $html);
        $this->assertStringNotContainsString('[amount]', $html); // Amount is calculated, never posted
        // the new-entry template: an empty box, filled by amc.js when a plant is chosen
        $tpl = substr($html, strpos($html, 'id="amcRowTpl"'));
        $tpl = substr($tpl, 0, strpos($tpl, '</template>'));
        $this->assertStringContainsString('name="lines[__i__][rate]" value=""', $tpl);
        $this->assertStringContainsString('data-default=""', $tpl);

        // the CSV and the customer info for Return & Replace show the fallback too
        $this->assertSame('1200.50', $this->actingAs($admin)->getJson(route('amc.clients.info', $c))->json('lines.0.plant_rate'));
        $csv = $this->actingAs($admin)->get(route('amc.clients.export'))->streamedContent();
        $rows = array_map('str_getcsv', array_filter(explode("\n", substr($csv, 3))));
        $this->assertSame('Rate', $rows[0][10]);
        $this->assertSame(['1,200.50', ''], [$rows[1][10], $rows[2][10]]);
    }

    public function test_new_client_page_and_refused_save_keep_the_typed_rate(): void
    {
        $admin = $this->admin();
        $m = $this->amcMasters();
        $m['rose']->update(['rate' => '10']);

        $html = $this->actingAs($admin)->get(route('amc.clients.create'))->assertOk()->getContent();
        $this->assertStringContainsString('<span id="amcInvTotal">0.00</span>', $html);
        $tpl = substr($html, strpos($html, 'id="amcRowTpl"'));
        $tpl = substr($tpl, 0, strpos($tpl, '</template>'));
        $this->assertStringContainsString('data-rate="10.00"', $tpl);
        $this->assertStringContainsString('<span data-inv-amount></span>', $tpl);

        // a refused save (no customer) keeps the typed entries and rate, and shows their amounts
        $this->actingAs($admin)->from(route('amc.clients.create'))->post(route('amc.clients.store'), [
            'lines' => [['location_1' => 'A', 'location_2' => 'B', 'amc_plant_id' => $m['rose']->id, 'plant_qty' => '3', 'rate' => '12.5']],
        ])->assertSessionHasErrors();
        $html = $this->actingAs($admin)->get(route('amc.clients.create'))->getContent();
        $this->assertStringContainsString('name="lines[0][rate]" value="12.5"', $html);
        $this->assertStringContainsString('data-default="10.00"', $html);
        $this->assertStringContainsString('<span data-inv-amount>37.50</span>', $html);
        $this->assertStringContainsString('<span id="amcInvTotal">37.50</span>', $html);
    }

    public function test_edited_rate_is_saved_and_used_for_amount_and_totals(): void
    {
        $admin = $this->admin();
        $m = $this->amcMasters();
        $m['rose']->update(['rate' => '100']);
        $m['money']->update(['rate' => '40']);
        $c = $this->amcClient('Smart Work', [['location_1' => 'Tower A', 'location_2' => 'Floor 5', 'amc_plant_id' => $m['rose']->id, 'plant_qty' => 5]]);
        $id = $c->lines()->value('id');

        $this->actingAs($admin)->put(route('amc.clients.update', $c), $this->clientHead($c) + ['lines' => [
            ['id' => $id, 'location_1' => 'Tower A', 'location_2' => 'Floor 5', 'amc_plant_id' => $m['rose']->id, 'plant_qty' => '5', 'rate' => '₹ 1,250.50'],
            ['location_1' => 'Tower A', 'location_2' => 'Floor 6', 'amc_plant_id' => $m['money']->id, 'plant_qty' => '2', 'rate' => ''],      // empty: the master's
            ['location_1' => 'Tower B', 'location_2' => 'Lobby', 'amc_planter_id' => $m['ceramic']->id, 'planter_qty' => '1', 'rate' => '75'], // no plant: no rate
            ['location_1' => 'Tower B', 'rate' => '99'] + ['location_2' => null],
        ]])->assertSessionHasNoErrors();
        $lines = $c->lines()->orderBy('line_no')->get();
        $this->assertSame($id, $lines[0]->id, 'the entry keeps its id');
        $this->assertSame([['1250.50', 6252.5], [null, 80.0], [null, null], [null, null]], $lines->map(fn (AmcClientLine $l) => [$l->rate, $l->amount()])->all());
        $this->assertSame('100.00', $m['rose']->fresh()->rate, 'the Plant master is not changed');

        $html = $this->actingAs($admin)->get(route('amc.clients.edit', $c))->getContent();
        $this->assertStringContainsString('name="lines[0][rate]" value="1250.50"', $html);
        $this->assertStringContainsString('data-default="100.00"', $html);
        $this->assertStringContainsString('name="lines[1][rate]" value="40.00"', $html);   // NULL: the master's
        $this->assertStringContainsString('<span data-inv-amount>6,252.50</span>', $html);
        $this->assertStringContainsString('<b data-inv-loctotal>6,332.50</b>', $html);    // 6252.50 + 80
        $this->assertStringContainsString('<span id="amcInvTotal">6,332.50</span>', $html);
        $this->assertStringContainsString('Rose (5 ft) × 5 @ ₹1,250.50', json_encode(ActivityLog::where('action', 'amc_client.updated')->latest('id')->first()->changes, JSON_UNESCAPED_UNICODE));

        // a later change in the Plant master does not change the typed rate; the entry without its own follows it
        $m['rose']->update(['rate' => '300']);
        $m['money']->update(['rate' => '45']);
        $html = $this->actingAs($admin)->get(route('amc.clients.edit', $c))->getContent();
        $this->assertStringContainsString('name="lines[0][rate]" value="1250.50"', $html);
        $this->assertStringContainsString('name="lines[1][rate]" value="45.00"', $html);
        $csv = $this->actingAs($admin)->get(route('amc.clients.export'))->streamedContent();
        $rows = array_map('str_getcsv', array_filter(explode("\n", substr($csv, 3))));
        $this->assertSame(['1,250.50', '45.00'], [$rows[1][10], $rows[2][10]]);

        // a post from a page without the Rate box (left open over the change) keeps the saved rate
        $this->actingAs($admin)->put(route('amc.clients.update', $c), $this->clientHead($c) + ['lines' => [
            ['id' => $id, 'location_1' => 'Tower A', 'location_2' => 'Floor 5', 'amc_plant_id' => $m['rose']->id, 'plant_qty' => '6'],
        ]])->assertSessionHasNoErrors();
        $this->assertSame('1250.50', AmcClientLine::find($id)->rate);
    }

    public function test_rate_validation_messages(): void
    {
        $admin = $this->admin();
        $m = $this->amcMasters();
        $c = $this->amcClient('Smart Work', [['location_1' => 'Tower A', 'amc_plant_id' => $m['rose']->id, 'plant_qty' => 5]]);
        foreach ([
            'abc' => 'Enter the rate as an amount, e.g. 120 or 120.50.',
            '12.345' => 'Enter the rate with at most 2 decimals, e.g. 120.50.',
            '-5' => 'The rate cannot be below 0.',
            '100000000' => 'The rate can be at most 9,99,99,999.99.',
        ] as $bad => $msg) {
            $this->actingAs($admin)->from(route('amc.clients.edit', $c))->put(route('amc.clients.update', $c), $this->clientHead($c) + ['lines' => [
                7 => ['location_1' => 'Tower A', 'amc_plant_id' => $m['rose']->id, 'plant_qty' => '5', 'rate' => $bad],
            ]])->assertSessionHasErrors(['lines.7.rate' => $msg]);
        }
        // the error shows under the row's Rate box
        $html = $this->actingAs($admin)->get(route('amc.clients.edit', $c))->getContent();
        $this->assertMatchesRegularExpression('/class="inp num\s+err\s*" name="lines\[7\]\[rate\]" value="100000000"/', $html);
        $this->assertStringContainsString('The rate can be at most 9,99,99,999.99.', $html);
        foreach (['0', '120', '120.5', '1,20,000.75'] as $ok) {
            $this->actingAs($admin)->put(route('amc.clients.update', $c), $this->clientHead($c) + ['lines' => [
                ['location_1' => 'Tower A', 'amc_plant_id' => $m['rose']->id, 'plant_qty' => '5', 'rate' => $ok],
            ]])->assertSessionHasNoErrors();
        }
        $this->assertSame('120000.75', $c->lines()->value('rate'));
    }

    public function test_import_reads_the_rate_column(): void
    {
        $admin = $this->admin();
        $m = $this->amcMasters();
        $m['rose']->update(['rate' => '100']);
        $csv = "Customer name,Business segment,Location 1,Location 2,Planter,Planter qty,Plant,Plant qty,Rate\n"
            ."Imported Co,AMC,Tower A,Floor 1,,,Rose,2,\"1,250.50\"\n"
            ."Imported Co,AMC,Tower A,Floor 2,,,Rose,3,\n";
        $file = UploadedFile::fake()->createWithContent('clients.csv', $csv);
        $this->actingAs($admin)->post(route('amc.clients.import'), ['file' => $file])->assertSessionHasNoErrors();
        $this->assertSame(['1250.50', null], AmcClient::where('name', 'Imported Co')->firstOrFail()->lines()->orderBy('line_no')->pluck('rate')->all());

        $bad = UploadedFile::fake()->createWithContent('bad.csv', "Customer name,Business segment,Location 1,Plant,Plant qty,Rate\nGood One,AMC,Tower A,Rose,2,abc\n");
        $this->actingAs($admin)->post(route('amc.clients.import'), ['file' => $bad])->assertSessionHasErrors(['file' => 'Row 2: Enter the rate as an amount, e.g. 120 or 120.50.']);
    }

    public function test_return_row_rate_defaults_from_the_entry_and_can_be_changed(): void
    {
        $admin = $this->admin();
        $m = $this->amcMasters();
        $m['rose']->update(['rate' => '100']);
        $c = $this->amcClient('Smart Work', [
            ['location_1' => 'Tower A', 'location_2' => 'Floor 5', 'amc_plant_id' => $m['rose']->id, 'plant_qty' => 5, 'rate' => '90'], // own rate
            ['location_1' => 'Tower A', 'location_2' => 'Floor 6', 'amc_plant_id' => $m['rose']->id, 'plant_qty' => 4],                  // NULL: the master's
            ['location_1' => 'Tower A', 'location_2' => 'Floor 7', 'amc_planter_id' => $m['ceramic']->id, 'planter_qty' => 2],          // no plant
        ]);
        $l = $c->lines()->orderBy('line_no')->get();
        $head = ['amc_client_id' => $c->id, 'location_1' => 'Tower A', 'request_date' => '20/11/2026'];

        // the entries offer their default rate (the page after a refused save, and the customer info)
        $this->actingAs($admin)->from(route('amc.returns.create'))->post(route('amc.returns.store'), $head)->assertSessionHasErrors('items');
        $html = $this->actingAs($admin)->get(route('amc.returns.create'))->getContent();
        $this->assertMatchesRegularExpression('/data-id="'.$l[0]->id.'"[^>]*data-rate="90.00"/', $html);
        $this->assertMatchesRegularExpression('/data-id="'.$l[1]->id.'"[^>]*data-rate="100.00"/', $html);
        $info = $this->actingAs($admin)->getJson(route('amc.clients.info', $c))->json('lines');
        $this->assertSame(['90.00', '100.00', null], array_column($info, 'plant_rate'));
        // the row template: an editable Rate box
        $tpl = substr($html, strpos($html, 'id="amcItemTpl"'));
        $this->assertStringContainsString('name="items[__N__][rate]"', substr($tpl, 0, strpos($tpl, '</template>')));

        // rows posted without a rate take the entry's (its own, else the master's); a typed one is saved as typed
        $this->actingAs($admin)->post(route('amc.returns.store'), $head + ['items' => [
            ['amc_client_line_id' => $l[0]->id, 'plant_qty' => '2', 'quality' => 'Dead'],
            ['amc_client_line_id' => $l[1]->id, 'plant_qty' => '3', 'rate' => '1,95.5', 'quality' => 'Reusable'],
            ['amc_client_line_id' => $l[2]->id, 'planter_qty' => '1', 'rate' => '50', 'quality' => 'Repairable'], // no plant: no rate
        ]])->assertSessionHasNoErrors();
        $r = AmcReturn::firstOrFail();
        $this->assertSame([['90.00', 180.0], ['195.50', 586.5], [null, null]], $r->items->map(fn ($i) => [$i->rate, $i->amount()])->all());

        // the edit page shows the saved rates in the boxes, with the amounts and total
        $html = $this->actingAs($admin)->get(route('amc.returns.edit', $r))->getContent();
        $this->assertStringContainsString('name="items[0][rate]" value="90.00"', $html);
        $this->assertStringContainsString('name="items[1][rate]" value="195.50"', $html);
        $this->assertMatchesRegularExpression('/name="items\[2\]\[rate\]" value=""[^>]*disabled/', $html);
        $this->assertStringContainsString('<span data-f="amount">586.50</span>', $html);
        $this->assertStringContainsString('<b id="amcItemTotal">766.50</b>', $html);

        // changed on edit: saved; the entry's own rate in the inventory is not changed
        $this->actingAs($admin)->put(route('amc.returns.update', $r), $head + ['items' => [
            ['amc_client_line_id' => $l[0]->id, 'plant_qty' => '2', 'rate' => '80', 'quality' => 'Dead'],
        ]])->assertSessionHasNoErrors();
        $this->assertSame([['80.00', 160.0]], $r->fresh()->items->map(fn ($i) => [$i->rate, $i->amount()])->all());
        $this->assertSame('90.00', $l[0]->fresh()->rate);
        // the history shows the saved rate and amount
        $this->actingAs($admin)->get(route('amc.returns.history', $c))->assertOk()
            ->assertSee('<td data-label="Rate (₹)" class="r num">80.00</td>', false)->assertSee('<td data-label="Amount (₹)" class="r num">160.00</td>', false);

        // validation, on the row's box
        $this->actingAs($admin)->from(route('amc.returns.edit', $r))->put(route('amc.returns.update', $r), $head + ['items' => [
            4 => ['amc_client_line_id' => $l[0]->id, 'plant_qty' => '2', 'rate' => 'abc', 'quality' => 'Dead'],
        ]])->assertSessionHasErrors(['items.4.rate' => 'Enter the rate as an amount, e.g. 120 or 120.50.']);
        $html = $this->actingAs($admin)->get(route('amc.returns.edit', $r))->getContent();
        $this->assertMatchesRegularExpression('/class="inp num\s+err\s*" name="items\[4\]\[rate\]" value="abc"/', $html);
        $this->assertStringContainsString('<b id="amcItemTotal">0.00</b>', $html);
        $this->actingAs($admin)->put(route('amc.returns.update', $r), $head + ['items' => [
            ['amc_client_line_id' => $l[0]->id, 'plant_qty' => '2', 'rate' => '-1', 'quality' => 'Dead'],
        ]])->assertSessionHasErrors(['items.0.rate' => 'The rate cannot be below 0.']);
    }
}
