<?php

namespace Tests\Feature;

use App\Jobs\SendQuotationMail;
use App\Models\Company;
use App\Models\Currency;
use App\Models\CustomerPo;
use App\Models\Document;
use App\Models\Enquiry;
use App\Models\FinancialYear;
use App\Models\HsnSacCode;
use App\Models\Item;
use App\Models\Party;
use App\Models\Prospect;
use App\Models\Quotation;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\SiteVisit;
use App\Models\TaxStructure;
use App\Models\Unit;
use App\Models\Uom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * CRM and Sales end to end with 2 entries (03/11/2026), every step through the app's own routes as the pages post them.
 *
 * CRM (menu order): Prospect → 1 Enquiry / Lead (+ follow-up) → 2 Site visit (+ photo) → 3 BOQ, costing, quotation
 * (BOQ upload, cost details) → 4 Approval → 5 Quotation sent (+ customer status) → 6 PO / Agreement (Part master
 * items, documents with the new PO and on the saved PO) → Create Sales Order.
 *   Entry 1  Greenfield Interiors, Pune (Maharashtra, same state as the company): starts as a Prospect, is added to the
 *            Party master and the enquiry is moved to the customer; quotation below the approval limit (approved at
 *            once), marked sent by hand.
 *   Entry 2  Bangalore Botanica, Bengaluru (Karnataka, other state): existing customer; quotation above the limit
 *            waits in 4 Approval and Admin approves it; sent by email.
 *
 * Sales: Sales order (made from the CRM PO, edited, sent for approval by the Sales user, approved by Admin) → Tax
 * invoice against that PO (PO no list, lines with balances, CGST + SGST for entry 1 and IGST for entry 2) → PDF → CSV
 * → invoice list → Sales reports; invoice date locked to today for a Sales user, a past date kept for Admin; Invoice
 * type drop-down; one credit note against entry 1's invoice.
 *
 * SQLite in memory only (phpunit.xml), or a throwaway MariaDB database whose name ends in _tmp, never "nursery".
 */
class CrmSalesEndToEndTwoEntriesTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\CrmFixtures;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->assertStringEndsWith('_tmp', DB::connection()->getDatabaseName(), 'Only a throwaway database may be used.');
        }
        Storage::fake('local');
        config(['nursery.documents_disk' => 'local']);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@nursery.local')->first();
    }

    private function sales(): User
    {
        if ($u = User::where('email', 'priya@company.example')->first()) {
            return $u;
        }
        $u = User::create(['name' => 'Priya', 'email' => 'priya@company.example', 'mobile' => '9822077777', 'password' => 'Secret2026', 'status' => 'Active']);
        $u->assignRole('Sales');
        $u->units()->sync([Unit::first()->id]);

        return $u;
    }

    private function d($date): string
    {
        return \Illuminate\Support\Carbon::parse($date)->format('d/m/Y');
    }

    private function jpg(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP/////////////////////////////////////////////////////////////////////////////////////wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AKp//2Q=='));
    }

    /** Masters through Admin › Masters: company GSTIN (Maharashtra), the HSN code and the 4 parts. */
    private function masters(): array
    {
        $admin = $this->admin();
        $this->actingAs($admin)->put('/admin/masters/company', ['name' => 'Green Nursery Pvt Ltd', 'gstin' => '27AAACG1234F1Z5', 'pan' => 'AAACG1234F',
            'address' => "Plot 4, MIDC Chakan\nPune 410501"])->assertSessionHasNoErrors();
        $this->assertSame('27', Company::current()->stateCode());

        $gst18 = TaxStructure::where('name', 'GST 18%')->firstOrFail();
        $gst12 = TaxStructure::where('name', 'GST 12%')->firstOrFail();
        $this->actingAs($admin)->post('/admin/masters/lists/hsn-sac', ['code' => '0602', 'type' => 'HSN', 'description' => 'Live plants', 'tax_structure_id' => $gst18->id, 'is_active' => '1'])
            ->assertSessionHasNoErrors();
        $hsn = HsnSacCode::where('code', '0602')->firstOrFail();

        return ['gst18' => $gst18, 'gst12' => $gst12, 'hsn' => $hsn, 'nos' => Uom::where('code', 'NOS')->firstOrFail()];
    }

    private function newParty(array $data): Party
    {
        $this->actingAs($this->admin())->post('/admin/masters/parties', array_merge(['type' => 'Customer', 'status' => 'Active', 'currency_id' => Currency::defaultId()], $data))
            ->assertSessionHasNoErrors()->assertRedirect();

        return Party::where('name', $data['name'])->firstOrFail();
    }

    private function newItem(array $m, Party $party, string $no, string $desc, string $price, TaxStructure $tax): Item
    {
        $this->actingAs($this->admin())->post('/admin/masters/items', ['description' => $desc, 'item_no' => $no, 'type' => 'Sales', 'hsn_sac_code_id' => $m['hsn']->id,
            'uom_id' => $m['nos']->id, 'tax_structure_id' => $tax->id, 'status' => 'Active', 'party_id' => $party->id, 'price' => $price, 'currency_id' => Currency::defaultId()])
            ->assertSessionHasNoErrors();

        return Item::where('item_no', $no)->firstOrFail();
    }

    /** Quotation line as the Quotation page posts it. */
    private function qLine(Item $i, string $qty, string $rate, TaxStructure $tax): array
    {
        return ['item_no' => $i->item_no, 'description' => $i->description, 'qty' => $qty, 'uom' => 'NOS', 'rate' => $rate, 'discount_percent' => '', 'tax_structure_id' => (string) $tax->id];
    }

    private function poLine(Item $i, string $qty, string $rate): array
    {
        return ['item_id' => (string) $i->id, 'description' => '', 'quantity' => $qty, 'uom_id' => '', 'rate' => $rate];
    }

    private function invPayload(Party $party, SalesOrder $so, array $lines, array $over = []): array
    {
        return array_merge(['_form' => 'invoice', 'invoice_type' => 'Sales', 'invoice_date' => today()->format('d/m/Y'), 'party_id' => $party->id, 'sales_order_id' => $so->id,
            'shipping_address' => $party->shipping_address ?? $party->billing_address, 'mode_of_transport' => 'Road', 'transporter_id' => '', 'vehicle_no' => 'MH 14 GN 2026',
            'distance_km' => '35', 'pf_charges' => '', 'lines' => $lines], $over);
    }

    /** Order line id of the part on the order. */
    private function soLine(SalesOrder $so, Item $i): int
    {
        return (int) $so->lines()->where('item_id', $i->id)->value('id');
    }

    public function test_two_entries_go_through_crm_and_sales_end_to_end(): void
    {
        Queue::fake();
        $admin = $this->admin();
        $sales = $this->sales();
        $m = $this->masters();
        $today = today()->format('d/m/Y');
        $emp = $this->crmEmployee();

        // =====================================================================================================
        // CRM, entry 1: Greenfield Interiors (Prospect → customer, Maharashtra), below the approval limit
        // =====================================================================================================
        $this->actingAs($sales)->post('/crm/prospects', ['name' => 'Greenfield Interiors', 'market' => 'Domestic', 'contact_person' => 'Anjali Deshmukh',
            'position' => 'Facility manager', 'phone_1' => '+91 98220 61001', 'email' => 'anjali@greenfield.example', 'address' => 'Kharadi, Pune'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $p1 = Prospect::where('name', 'Greenfield Interiors')->firstOrFail();
        $this->actingAs($sales)->get('/crm/prospects/'.$p1->id)->assertOk()->assertSee('Greenfield Interiors');

        // 1 Enquiry / Lead, for the prospect: the contact comes from the prospect
        $this->actingAs($sales)->post('/crm/enquiries', $this->enquiryPayload(['prospect_id' => $p1->id, 'party_id' => '', 'enquiry_date' => $today,
            'lead_rating' => 'Hot', 'contact_name' => '', 'contact_no' => '', 'estimated_value' => '55000', 'approx_requirement' => 'Office plants for 2 floors',
            'next_action' => 'Call to fix site visit', 'next_action_date' => $this->d(today()->addDay())]))->assertSessionHasNoErrors()->assertRedirect();
        $e1 = Enquiry::latest('id')->firstOrFail();
        $this->assertMatchesRegularExpression('#^ENQ/\d{2}-\d{2}/\d{4}$#', $e1->enquiry_no);
        $this->assertSame('Anjali Deshmukh', $e1->contact_name);
        $this->assertSame('Open', $e1->status->value);

        // follow-up
        $this->actingAs($sales)->post("/crm/enquiries/{$e1->id}/activities", ['activity_type' => 'Call', 'activity_date' => $today,
            'details' => 'Visit agreed for tomorrow', 'followup_action' => 'Site visit', 'target_date' => $this->d(today()->addDay())])->assertSessionHasNoErrors();
        $this->assertSame('Site visit', $e1->fresh()->next_action);

        // the prospect becomes a customer: added to the Party master, the enquiry is moved to it
        $c1 = $this->newParty(['name' => 'Greenfield Interiors Pvt Ltd', 'gstin' => '27AAFCG5678K1Z2', 'billing_address' => "Kharadi\nPune 411014",
            'shipping_address' => 'Tower 2, EON IT Park, Kharadi, Pune', 'payment_terms' => '30 days']);
        $this->assertSame('27', $c1->stateCode());
        $this->actingAs($sales)->put('/crm/enquiries/'.$e1->id, $this->enquiryPayload(['prospect_id' => '', 'party_id' => $c1->id, 'prospect_type' => 'New',
            'enquiry_date' => $today, 'lead_rating' => 'Hot', 'contact_name' => 'Anjali Deshmukh', 'contact_no' => '+91 98220 61001', 'estimated_value' => '55000',
            'next_action' => 'Site visit', 'next_action_date' => $this->d(today()->addDay())]))->assertSessionHasNoErrors();
        $this->assertSame([$c1->id, null], [$e1->fresh()->party_id, $e1->fresh()->prospect_id]);

        // parts of the customer (Part master)
        $areca = $this->newItem($m, $c1, 'GF-ARC-5', 'Areca palm 5 ft with pot', '1450', $m['gst18']);
        $planter = $this->newItem($m, $c1, 'GF-PLT-14', 'Ceramic planter 14 in', '850', $m['gst12']);

        // 2 Site visit, with a site photo
        $this->actingAs($sales)->post('/crm/site-visits', ['enquiry_id' => $e1->id, 'visit_date' => $today, 'visit_time' => '11:00', 'status' => 'Done',
            'poc' => 'Anjali Deshmukh', 'technical_employee_id' => $emp->id, 'area_measurements' => 'Two floors, 8,000 sq ft each', 'floors' => '5th and 6th',
            'indoor_outdoor_area' => 'Indoor', 'lighting_condition' => 'Bright indirect', 'water_availability' => 'Pantry on each floor',
            'customer_requirement' => '20 palms with planters', 'next_action' => 'Prepare BOQ'])->assertSessionHasNoErrors()->assertRedirect();
        $v1 = SiteVisit::latest('id')->firstOrFail();
        $this->actingAs($sales)->post("/crm/documents/site_visit/{$v1->id}", ['category' => 'Site photo', 'file' => $this->jpg('floor5.jpg')])->assertSessionHasNoErrors();
        $this->actingAs($sales)->get('/crm/site-visits/'.$v1->id)->assertOk()->assertSee('floor5.jpg');

        // 3 BOQ, costing, quotation: lines, cost details, BOQ file
        $this->actingAs($sales)->get('/crm/quotations/create?enquiry='.$e1->id)->assertOk()->assertSee('Cost details');
        $this->actingAs($sales)->post('/crm/quotations', $this->newQuotationPayload(['enquiry_id' => $e1->id, 'contact_name' => 'Anjali Deshmukh', 'site' => 'EON IT Park, Tower 2',
            'quotation_date' => $today, 'valid_until' => $this->d(today()->addDays(30)), 'sales_person_id' => $sales->id,
            'lines' => [$this->qLine($areca, '20', '1450', $m['gst18']), $this->qLine($planter, '20', '850', $m['gst12'])],
            'cost' => ['material_cost' => '30000', 'labour_cost' => '6000', 'margin_percent' => '25']]))->assertSessionHasNoErrors()->assertRedirect();
        $q1 = Quotation::latest('id')->firstOrFail();
        $this->assertSame($c1->id, $q1->party_id);
        // 20 × 1,450 + 18% = 34,220; 20 × 850 + 12% = 19,040
        $this->assertSame('53260.00', $q1->grand_total);
        $this->assertSame('36000.00', $q1->cost->total_cost);
        $this->assertSame('45000.00', $q1->cost->proposed_selling_price);
        $this->actingAs($sales)->post("/crm/documents/quotation/{$q1->id}", ['category' => 'BOQ', 'file' => UploadedFile::fake()->create('greenfield-boq.pdf', 20, 'application/pdf')])
            ->assertSessionHasNoErrors();

        // 4 Approval: below 1,00,000, approved at once
        $this->actingAs($sales)->post("/crm/quotations/{$q1->id}/submit")->assertSessionHasNoErrors();
        $this->assertSame('Approved', $q1->fresh()->status->value);

        // 5 Quotation sent (by hand), customer feedback, accepted
        $this->actingAs($sales)->post("/crm/quotations/{$q1->id}/sent")->assertSessionHasNoErrors();
        $this->assertSame('Sent', $q1->fresh()->status->value);
        $this->actingAs($sales)->get('/crm/quotations/list?view=sent')->assertOk()->assertSee($q1->quotation_no);
        $this->actingAs($sales)->post("/crm/quotations/{$q1->id}/customer-status", ['status' => 'Customer Viewed/Feedback'])->assertSessionHasNoErrors();
        $this->actingAs($sales)->post("/crm/quotations/{$q1->id}/customer-status", ['status' => 'Accepted'])->assertSessionHasNoErrors();
        $this->assertSame('Accepted', $q1->fresh()->status->value);

        // 6 PO / Agreement: Part master items, a PO and an agreement chosen with the new PO, one more uploaded after
        $this->actingAs($sales)->get('/crm/pos/create?quotation='.$q1->id)->assertOk();
        $this->actingAs($sales)->post('/crm/pos', ['quotation_id' => $q1->id, 'po_no' => 'GFI/PO/2026/118', 'po_date' => $today, 'po_value' => '1',
            'valid_from' => $today, 'valid_to' => $this->d(today()->addMonths(3)), 'payment_terms' => '30 days', 'tax_terms' => 'GST extra',
            'contact_name' => 'Anjali Deshmukh', 'received_by' => $emp->id, 'received_date' => $today, 'remarks' => 'PO by email',
            'lines_json' => json_encode([$this->poLine($areca, '20', '1450'), $this->poLine($planter, '20', '')]),
            'doc_category' => 'Customer PO', 'doc_files' => [UploadedFile::fake()->create('GFI-PO-118.pdf', 30, 'application/pdf'), $this->jpg('GFI-PO-118-signed.jpg')],
        ])->assertSessionHasNoErrors()->assertRedirect()->assertSessionHas('toast', 'PO / agreement GFI/PO/2026/118 saved with 2 documents');
        $po1 = CustomerPo::latest('id')->with('lines')->firstOrFail();
        // with items the PO value is their sum (the typed 1 is ignored); a blank rate is the item price
        $this->assertSame('46000.00', $po1->po_value);
        $this->assertSame([$areca->id, $planter->id], $po1->lines->pluck('item_id')->all());
        $this->assertEquals([1450, 850], $po1->lines->pluck('rate')->map(fn ($r) => (float) $r)->all());
        $this->assertSame($c1->id, $po1->party_id);
        $this->actingAs($sales)->post("/crm/documents/customer_po/{$po1->id}", ['category' => 'Agreement', 'file' => UploadedFile::fake()->create('GFI-AMC-agreement.pdf', 25, 'application/pdf')])
            ->assertSessionHasNoErrors();
        $this->assertSame(3, Document::where('documentable_type', $po1->getMorphClass())->where('documentable_id', $po1->id)->count());
        $this->actingAs($sales)->get('/crm/pos/'.$po1->id)->assertOk()->assertSee('GFI/PO/2026/118')->assertSee('GF-ARC-5')->assertSee('GF-PLT-14')
            ->assertSee('GFI-PO-118.pdf')->assertSee('GFI-PO-118-signed.jpg')->assertSee('GFI-AMC-agreement.pdf')->assertSee('Create Sales Order');
        $this->assertSame('PO received', $e1->fresh()->status->value);

        // =====================================================================================================
        // CRM, entry 2: Bangalore Botanica (existing customer, Karnataka), above the approval limit
        // =====================================================================================================
        $c2 = $this->newParty(['name' => 'Bangalore Botanica LLP', 'gstin' => '29AAKFB4321M1Z8', 'billing_address' => "Whitefield\nBengaluru 560066",
            'shipping_address' => 'Prestige Tech Park, Whitefield, Bengaluru', 'payment_terms' => '45 days']);
        $this->assertSame('29', $c2->stateCode());
        $vg = $this->newItem($m, $c2, 'BB-VG-M1', 'Vertical garden module 1 x 1 m', '9500', $m['gst18']);
        $drip = $this->newItem($m, $c2, 'BB-DRIP-K', 'Drip irrigation kit', '6000', $m['gst18']);

        $this->actingAs($sales)->post('/crm/enquiries', $this->enquiryPayload(['prospect_id' => '', 'party_id' => $c2->id, 'prospect_type' => 'Existing Client',
            'lead_source_id' => \App\Models\LeadSource::where('name', 'Existing Client')->value('id'), 'enquiry_date' => $today, 'lead_rating' => 'Warm',
            'contact_name' => 'Ravi Shankar', 'contact_no' => '+91 98450 22002', 'estimated_value' => '120000', 'approx_requirement' => 'Green wall at reception',
            'service_category_id' => \App\Models\ServiceCategory::where('name', 'Vertical Garden / Green Wall')->value('id'),
            'next_action' => 'Site visit', 'next_action_date' => $this->d(today()->addDays(2))]))->assertSessionHasNoErrors()->assertRedirect();
        $e2 = Enquiry::latest('id')->firstOrFail();
        $this->assertSame(['Ravi Shankar', $c2->id], [$e2->contact_name, $e2->party_id]);
        $this->actingAs($sales)->post("/crm/enquiries/{$e2->id}/activities", ['activity_type' => 'WhatsApp', 'activity_date' => $today,
            'details' => 'Shared green wall photos', 'followup_action' => 'Measure the wall', 'target_date' => $this->d(today()->addDays(2))])->assertSessionHasNoErrors();
        $this->assertSame('Measure the wall', $e2->fresh()->next_action);

        $this->actingAs($sales)->post('/crm/site-visits', ['enquiry_id' => $e2->id, 'visit_date' => $today, 'visit_time' => '15:30', 'status' => 'Done',
            'poc' => 'Ravi Shankar', 'technical_employee_id' => $emp->id, 'area_measurements' => 'Reception wall 5 m x 2 m', 'floors' => 'Ground',
            'indoor_outdoor_area' => 'Indoor', 'lighting_condition' => 'Artificial', 'water_availability' => 'Tap 10 m away',
            'customer_requirement' => '10 sq m green wall with drip', 'next_action' => 'Prepare BOQ'])->assertSessionHasNoErrors()->assertRedirect();
        $v2 = SiteVisit::latest('id')->firstOrFail();
        $this->actingAs($sales)->post("/crm/documents/site_visit/{$v2->id}", ['category' => 'Site photo', 'file' => $this->jpg('reception-wall.jpg')])->assertSessionHasNoErrors();

        $this->actingAs($sales)->post('/crm/quotations', $this->newQuotationPayload(['enquiry_id' => $e2->id, 'contact_name' => 'Ravi Shankar', 'site' => 'Prestige Tech Park reception',
            'quotation_date' => $today, 'valid_until' => $this->d(today()->addDays(15)), 'sales_person_id' => $sales->id,
            'lines' => [$this->qLine($vg, '10', '9500', $m['gst18']), $this->qLine($drip, '2', '6000', $m['gst18'])],
            'cost' => ['material_cost' => '70000', 'labour_cost' => '15000', 'margin_percent' => '20']]))->assertSessionHasNoErrors()->assertRedirect();
        $q2 = Quotation::latest('id')->firstOrFail();
        // 1,07,000 + 18% IGST (other state)
        $this->assertSame('126260.00', $q2->grand_total);
        $this->assertSame('102000.00', $q2->cost->proposed_selling_price);
        $this->actingAs($sales)->post("/crm/documents/quotation/{$q2->id}", ['category' => 'BOQ', 'file' => UploadedFile::fake()->create('botanica-boq.pdf', 20, 'application/pdf')])
            ->assertSessionHasNoErrors();

        // 4 Approval: above 1,00,000 it waits; the Sales user cannot approve, Admin does
        $this->actingAs($sales)->post("/crm/quotations/{$q2->id}/submit")->assertSessionHasNoErrors();
        $this->assertSame('Internal Approval', $q2->fresh()->status->value);
        $this->actingAs($admin)->get('/crm/quotations/list?view=approval')->assertOk()->assertSee($q2->quotation_no)->assertDontSee($q1->quotation_no);
        $this->actingAs($sales)->post("/crm/quotations/{$q2->id}/approve")->assertForbidden();
        $this->actingAs($admin)->post("/crm/quotations/{$q2->id}/approve", ['remarks' => 'Margin OK'])->assertSessionHasNoErrors();
        $this->assertSame('Approved', $q2->fresh()->status->value);

        // 5 Quotation sent by email (queued), negotiation, accepted
        $this->actingAs($sales)->post("/crm/quotations/{$q2->id}/email", ['to' => 'ravi@botanica.example', 'cc' => '', 'message' => 'Please find our quotation.'])
            ->assertSessionHasNoErrors();
        Queue::assertPushed(SendQuotationMail::class);
        $this->assertSame('Sent', $q2->fresh()->status->value);
        $this->actingAs($sales)->get('/crm/quotations/list?view=sent')->assertOk()->assertSee($q2->quotation_no);
        $this->actingAs($sales)->post("/crm/quotations/{$q2->id}/customer-status", ['status' => 'Negotiation'])->assertSessionHasNoErrors();
        $this->actingAs($sales)->post("/crm/quotations/{$q2->id}/customer-status", ['status' => 'Accepted'])->assertSessionHasNoErrors();

        // 6 PO / Agreement with items and an agreement file
        $this->actingAs($sales)->post('/crm/pos', ['quotation_id' => $q2->id, 'po_no' => 'BB/WO/7781', 'po_date' => $today, 'po_value' => '',
            'valid_from' => '', 'valid_to' => '', 'payment_terms' => '45 days', 'contact_name' => 'Ravi Shankar', 'received_by' => $emp->id, 'received_date' => $today,
            'lines_json' => json_encode([$this->poLine($vg, '10', '9500'), $this->poLine($drip, '2', '6000')]),
            'doc_category' => 'Agreement', 'doc_files' => [UploadedFile::fake()->create('BB-WO-7781.pdf', 40, 'application/pdf')],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $po2 = CustomerPo::latest('id')->firstOrFail();
        $this->assertSame('107000.00', $po2->po_value);
        $this->actingAs($sales)->post("/crm/documents/customer_po/{$po2->id}", ['category' => 'Customer PO', 'file' => $this->jpg('BB-WO-7781-stamp.jpg')])->assertSessionHasNoErrors();
        $this->actingAs($sales)->get('/crm/pos/'.$po2->id)->assertOk()->assertSee('BB-VG-M1')->assertSee('BB-WO-7781.pdf')->assertSee('BB-WO-7781-stamp.jpg');
        $this->assertSame('PO received', $e2->fresh()->status->value);

        // lists, reports
        $this->actingAs($sales)->get('/crm/pos/list')->assertOk()->assertSee('GFI/PO/2026/118')->assertSee('BB/WO/7781');
        $this->actingAs($sales)->get('/crm/enquiries/list')->assertOk()->assertSee($e1->enquiry_no)->assertSee($e2->enquiry_no);
        Cache::flush();
        $year = FinancialYear::forDate(now());
        $range = ['from' => $year->starts_on->format('d/m/Y'), 'to' => $year->ends_on->format('d/m/Y')];
        $lead = $this->actingAs($sales)->get('/reports/crm/lead-report/download?'.http_build_query($range + ['format' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('Greenfield Interiors Pvt Ltd', $lead);
        $this->assertStringContainsString('Bangalore Botanica LLP', $lead);
        $this->assertStringContainsString('GFI/PO/2026/118', $lead);

        // ---- Create Sales Order from each CRM PO ----
        $this->actingAs($sales)->post("/crm/pos/{$po1->id}/sales-order")->assertSessionHasNoErrors();
        $so1 = SalesOrder::where('customer_po_id', $po1->id)->with('lines')->firstOrFail();
        $this->actingAs($sales)->post("/crm/pos/{$po2->id}/sales-order")->assertSessionHasNoErrors();
        $so2 = SalesOrder::where('customer_po_id', $po2->id)->with('lines')->firstOrFail();
        $this->assertSame([$c1->id, 'GFI/PO/2026/118', 'Draft', '46000.00'], [$so1->party_id, $so1->po_number, $so1->status, $so1->total_value]);
        $this->assertSame([$c2->id, 'BB/WO/7781', 'Draft', '107000.00'], [$so2->party_id, $so2->po_number, $so2->status, $so2->total_value]);
        $this->assertSame($this->d(today()->addMonths(3)), $so1->end_date->format('d/m/Y'));
        $this->actingAs($sales)->get('/crm/pos/'.$po1->id)->assertOk()->assertSee('Open sales order')->assertSee($so1->so_no);
        $this->actingAs($sales)->post("/crm/pos/{$po1->id}/sales-order")->assertSessionHasErrors('sales_order');

        // =====================================================================================================
        // Sales: sales order (edit, send for approval, Admin approves)
        // =====================================================================================================
        $this->actingAs($sales)->get('/sales/orders/'.$so1->id)->assertOk()->assertSee('GFI/PO/2026/118')->assertSee('From PO');
        // the Sales user checks the order and adds the revision before sending it
        $this->actingAs($sales)->put('/sales/orders/'.$so1->id, ['party_id' => $c1->id, 'po_number' => 'GFI/PO/2026/118', 'start_date' => $today,
            'end_date' => $this->d(today()->addMonths(3)), 'revision_no' => '0', 'revision_date' => $today,
            'lines' => $so1->lines->map(fn ($l) => ['id' => $l->id, 'item_id' => $l->item_id, 'quantity' => (string) (float) $l->quantity, 'rate' => (string) (float) $l->rate,
                'delivery_date' => $this->d(today()->addDays(7))])->all()])->assertSessionHasNoErrors();
        $this->assertSame('0', $so1->fresh()->revision_no);
        foreach ([$so1, $so2] as $so) {
            $this->actingAs($sales)->post("/sales/orders/{$so->id}/submit")->assertSessionHasNoErrors();
            $this->assertSame('Pending approval', $so->fresh()->status);
            $this->actingAs($sales)->post("/sales/orders/{$so->id}/approve")->assertForbidden();
            $this->actingAs($admin)->post("/sales/orders/{$so->id}/approve")->assertSessionHasNoErrors();
            $this->assertSame('Approved', $so->fresh()->status);
        }
        $this->actingAs($sales)->get('/sales/orders/list')->assertOk()->assertSee($so1->so_no)->assertSee($so2->so_no);

        // =====================================================================================================
        // Sales: tax invoice, entry 1 (Sales user, same state: CGST + SGST)
        // =====================================================================================================
        // invoice type is a drop-down; the date is today and read-only for a Sales user
        $html = $this->actingAs($sales)->get('/sales/invoices/create')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<select class="inp\s*" id="invoice_type" name="invoice_type" aria-required="true">\s*<option value="Sales"\s+selected>Sales</option><option value="Credit"\s*>Credit</option><option value="Debit"\s*>Debit</option>\s*</select>#', $html);
        $this->assertMatchesRegularExpression('#id="invoice_date" name="invoice_date"\s+value="'.preg_quote($today, '#').'"[^>]*readonly#', $html);
        $this->assertStringContainsString("Today's date, set automatically. Only an Admin can change it.", $html);

        // PO no list for the party, and the order's lines with their balances
        $label1 = 'PO GFI/PO/2026/118 · '.$so1->so_no;
        $this->assertSame([['id' => $so1->id, 'label' => $label1]], $this->actingAs($sales)->getJson("/sales/parties/{$c1->id}/info")->assertOk()->json('orders'));
        $this->actingAs($sales)->get('/sales/invoices/create?order='.$so1->id)->assertOk()->assertSee($label1, false);
        $lines = $this->actingAs($sales)->getJson("/sales/orders/{$so1->id}/po-lines")->assertOk()->json();
        $this->assertSame([$areca->id, $planter->id], array_column($lines, 'item_id'));
        $this->assertEquals([20, 20], array_column($lines, 'balance'));
        $this->assertEquals([1450, 850], array_column($lines, 'rate'));

        // the Sales user sends a past date: the invoice is dated today all the same
        $this->actingAs($sales)->post('/sales/invoices', $this->invPayload($c1, $so1, [
            ['sales_order_line_id' => $this->soLine($so1, $areca), 'quantity' => '12'],
            ['sales_order_line_id' => $this->soLine($so1, $planter), 'quantity' => '20'],
        ], ['invoice_date' => $this->d(today()->subDays(5)), 'pf_charges' => '500']))->assertSessionHasNoErrors()->assertRedirect();
        $inv1 = SalesInvoice::latest('id')->firstOrFail();
        $this->assertSame(today()->toDateString(), $inv1->invoice_date->toDateString());
        $this->assertMatchesRegularExpression('#^INV/#', $inv1->invoice_no);
        // 12 × 1,450 = 17,400 (18%) + 20 × 850 = 17,000 (12%) + P&F 500 (taxed at 18%)
        $this->assertSame(['Intra-state', '34900.00', '2631.00', '2631.00', '0.00', '40162.00'],
            [$inv1->supply_type, $inv1->taxable_value, $inv1->cgst_amount, $inv1->sgst_amount, $inv1->igst_amount, $inv1->grand_total]);
        $this->assertEquals([8, 0], array_column($this->actingAs($sales)->getJson("/sales/orders/{$so1->id}/po-lines")->json(), 'balance'));
        // more than the PO balance is refused
        $this->actingAs($sales)->post('/sales/invoices', $this->invPayload($c1, $so1, [['sales_order_line_id' => $this->soLine($so1, $areca), 'quantity' => '9']]))
            ->assertSessionHasErrorsIn('invoice', 'lines.0.quantity');
        $this->assertSame(1, SalesInvoice::count());
        // the browser follows the redirect back to the form, which shows the error once (and uses up the flashed entries)
        $this->actingAs($sales)->get('/sales/invoices/create')->assertOk()->assertSee('only 8 is left on the PO', false);

        // =====================================================================================================
        // Sales: tax invoice, entry 2 (Admin, past date, other state: IGST)
        // =====================================================================================================
        $past = $year->starts_on->copy()->max(today()->subDay());
        $html = $this->actingAs($admin)->get('/sales/invoices/create?order='.$so2->id)->assertOk()->assertSee('PO BB/WO/7781 · '.$so2->so_no, false)->getContent();
        $this->assertDoesNotMatchRegularExpression('#id="invoice_date"[^>]*readonly#', $html);
        $this->actingAs($admin)->post('/sales/invoices', $this->invPayload($c2, $so2, [
            ['sales_order_line_id' => $this->soLine($so2, $vg), 'quantity' => '10'],
            ['sales_order_line_id' => $this->soLine($so2, $drip), 'quantity' => '1'],
        ], ['invoice_date' => $past->format('d/m/Y'), 'vehicle_no' => 'KA 01 AB 7781', 'distance_km' => '840']))->assertSessionHasNoErrors()->assertRedirect();
        $inv2 = SalesInvoice::latest('id')->firstOrFail();
        $this->assertSame($past->toDateString(), $inv2->invoice_date->toDateString());
        // 10 × 9,500 + 1 × 6,000 = 1,01,000; IGST 18% = 18,180
        $this->assertSame(['Inter-state', '101000.00', '0.00', '0.00', '18180.00', '119180.00'],
            [$inv2->supply_type, $inv2->taxable_value, $inv2->cgst_amount, $inv2->sgst_amount, $inv2->igst_amount, $inv2->grand_total]);
        $this->assertEquals([0, 1], array_column($this->actingAs($admin)->getJson("/sales/orders/{$so2->id}/po-lines")->json(), 'balance'));
        // a future date is refused even for Admin
        $this->actingAs($admin)->post('/sales/invoices', $this->invPayload($c2, $so2, [['sales_order_line_id' => $this->soLine($so2, $drip), 'quantity' => '1']],
            ['invoice_date' => $this->d(today()->addDay())]))->assertSessionHasErrorsIn('invoice', 'invoice_date');

        // =====================================================================================================
        // Credit note against entry 1's invoice: 2 palms returned
        // =====================================================================================================
        $this->actingAs($sales)->post('/sales/invoices', $this->invPayload($c1, $so1, [['sales_order_line_id' => $this->soLine($so1, $areca), 'quantity' => '13']],
            ['invoice_type' => 'Credit']))->assertSessionHasErrorsIn('invoice', 'lines.0.quantity');
        $this->actingAs($sales)->post('/sales/invoices', $this->invPayload($c1, $so1, [['sales_order_line_id' => $this->soLine($so1, $areca), 'quantity' => '2']],
            ['invoice_type' => 'Credit']))->assertSessionHasNoErrors();
        $cn = SalesInvoice::latest('id')->firstOrFail();
        $this->assertMatchesRegularExpression('#^CN/#', $cn->invoice_no);
        // 2 × 1,450 = 2,900; CGST 261 + SGST 261
        $this->assertSame(['Credit', '2900.00', '261.00', '261.00', '0.00', '3422.00'],
            [$cn->invoice_type, $cn->taxable_value, $cn->cgst_amount, $cn->sgst_amount, $cn->igst_amount, $cn->grand_total]);
        $this->assertSame('2.000', $so1->lines()->where('item_id', $areca->id)->value('credited_quantity'));

        // =====================================================================================================
        // PDF, CSV, list, reports
        // =====================================================================================================
        Cache::flush();
        foreach ([$inv1, $inv2, $cn] as $i) {
            $this->actingAs($sales)->get('/sales/invoices/'.$i->id)->assertOk()->assertSee($i->invoice_no)->assertSee(route('sales.invoices.pdf', $i), false);
            $res = $this->actingAs($sales)->get("/sales/invoices/{$i->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $res->getContent());
        }
        $render = fn ($i) => view('pdf.sales-invoice', ['inv' => $i->fresh(['lines.item.uom', 'party', 'salesOrder', 'transporter', 'currency', 'unit']), 'company' => Company::current(), 'logo' => null])->render();
        $h = $render($inv1);
        foreach (['TAX INVOICE', 'CGST %', 'Maharashtra (27)', '27AAFCG5678K1Z2', 'GFI/PO/2026/118', '40,162.00'] as $s) {
            $this->assertStringContainsString($s, $h, "invoice 1 PDF: $s");
        }
        $h = $render($inv2);
        foreach (['TAX INVOICE', 'IGST %', 'Karnataka (29)', '29AAKFB4321M1Z8', 'BB/WO/7781', '1,19,180.00'] as $s) {
            $this->assertStringContainsString($s, $h, "invoice 2 PDF: $s");
        }
        $this->assertStringNotContainsString('CGST %', $h);
        $this->assertStringContainsString('CREDIT NOTE', $render($cn));

        $csv = $this->actingAs($sales)->get('/sales/invoices/export')->assertOk()->streamedContent();
        foreach ([$inv1->invoice_no, $inv2->invoice_no, $cn->invoice_no, 'GF-ARC-5', 'BB-VG-M1', '40162.00', '119180.00', '3422.00', 'Inter-state'] as $s) {
            $this->assertStringContainsString($s, $csv, "CSV: $s");
        }
        $this->assertSame(1 + 2 + 2 + 1, count(array_filter(explode("\n", trim($csv))))); // header + 2 + 2 + 1 lines

        $this->actingAs($sales)->get('/sales/invoices/list')->assertOk()->assertSee($inv1->invoice_no)->assertSee($inv2->invoice_no)->assertSee($cn->invoice_no);
        $this->actingAs($sales)->get('/sales/invoices/list?view=Credit')->assertOk()->assertSee($cn->invoice_no)->assertDontSee($inv1->invoice_no);
        $this->actingAs($sales)->get('/sales/invoices/list?view=Sales')->assertOk()->assertSee($inv2->invoice_no)->assertDontSee($cn->invoice_no);

        Cache::flush();
        foreach (['orders', 'sales', 'export', 'credit-debit'] as $r) {
            $this->actingAs($sales)->get('/reports/sales/'.$r)->assertOk();
        }
        $get = fn ($r, $extra = []) => $this->actingAs($sales)->get("/reports/sales/$r/download?".http_build_query($range + ['format' => 'csv'] + $extra))->assertOk()->streamedContent();
        $orders = $get('orders');
        foreach ([$so1->so_no, $so2->so_no, 'GFI/PO/2026/118', 'BB/WO/7781'] as $s) {
            $this->assertStringContainsString($s, $orders, "Sales order report: $s");
        }
        $salesRep = $get('sales');
        foreach ([$inv1->invoice_no, $inv2->invoice_no, '40162.00', '119180.00'] as $s) {
            $this->assertStringContainsString($s, $salesRep, "Sales report: $s");
        }
        $this->assertStringNotContainsString($cn->invoice_no, $salesRep);
        $this->assertStringContainsString($inv2->invoice_no, $get('sales', ['detail' => 'detailed']));
        $this->assertStringNotContainsString($inv1->invoice_no, $get('export'));
        $cd = $get('credit-debit');
        $this->assertStringContainsString($cn->invoice_no, $cd);
        $this->assertStringContainsString('3422.00', $cd);
        $this->assertStringNotContainsString($inv1->invoice_no, $cd);
        Cache::flush();
        foreach (['orders', 'sales', 'credit-debit'] as $r) {
            $this->actingAs($sales)->get("/reports/sales/$r/download?".http_build_query($range + ['format' => 'pdf']))->assertOk()->assertHeader('content-type', 'application/pdf');
        }

        // what the two entries left
        $this->assertSame([2, 2, 2, 2, 2, 3], [Enquiry::count(), SiteVisit::count(), Quotation::count(), CustomerPo::count(), SalesOrder::count(), SalesInvoice::count()]);
    }

    /** Render the invoice PDF and record, per page, every text dompdf draws (as in CombinedChangesReviewTest). */
    private function pdfTexts(SalesInvoice $inv): array
    {
        $inv->load(['lines.item.uom', 'party', 'salesOrder', 'transporter', 'currency', 'unit']);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.sales-invoice', ['inv' => $inv, 'company' => Company::current(), 'logo' => null])->setPaper('a4', 'portrait');
        $texts = [];
        $pdf->getDomPDF()->setCallbacks([['event' => 'end_frame', 'f' => function ($frame, $canvas) use (&$texts) {
            $node = $frame->get_node();
            if ($node->nodeName === '#text' && trim($node->nodeValue) !== '') {
                $texts[] = ['page' => $canvas->get_page_number(), 'text' => trim($node->nodeValue)];
            }
        }]]);
        $pdf->render();

        return array_column($texts, 'text');
    }

    private function money(float $v): string
    {
        return \App\Support\Money::indian($v, 2);
    }

    /**
     * Round of 29/11/2026: the 2 entries again, with the changes of 26-29/11/2026 on the way.
     *  CRM: menu "Prospects/Leads"; quotation form "+ New enquiry" link, Contact Person / Site Name, BOQ document uploaded
     *       with the quotation; "approved but not sent" message when a PO is opened from an unsent quotation; PO target
     *       delivery date (entry 1 overdue) and revised delivery date (entry 2); Plant deployment upload / download in the
     *       PO page header and the PO list; Dashboard Delivery overdue tile and Pending deliveries.
     *  Sales: Sales Order and Tax Invoice on separate pages; "PO No." label; the tax invoice PDF of 29/11/2026 (title box,
     *       Bill from / Bill to, no Ship to, GSTIN line always, CGST / SGST amounts off the rows, part no under the
     *       description, totals unchanged and right); Admin > Masters > Company "Bill from (tax invoice)".
     */
    public function test_two_entries_with_the_changes_of_26_to_29_november(): void
    {
        Queue::fake();
        $admin = $this->admin();
        $sales = $this->sales();
        $m = $this->masters();
        $today = today()->format('d/m/Y');
        $emp = $this->crmEmployee();

        // ---- Prospects/Leads (menu and page title)
        $this->actingAs($sales)->get('/crm/prospects')->assertOk()->assertSee('<h1>Prospects/Leads</h1>', false)->assertSee('Prospects/Leads');
        $this->actingAs($sales)->post('/crm/prospects', ['name' => 'Lotus Workspaces', 'market' => 'Domestic', 'contact_person' => 'Meera Joshi',
            'phone_1' => '+91 98220 71001', 'email' => 'meera@lotus.example', 'address' => 'Baner, Pune'])->assertSessionHasNoErrors();
        $prospect = Prospect::where('name', 'Lotus Workspaces')->firstOrFail();

        // ---- the quotation form without an enquiry: "+ New enquiry" link, Contact Person and Site Name, BOQ document box
        $qf = $this->actingAs($sales)->get('/crm/quotations/create')->assertOk()->getContent();
        $this->assertStringContainsString('Not in the list? <a href="'.route('crm.enquiries.create').'">+ New enquiry</a>, then make the quotation from it.', $qf);
        $this->assertStringContainsString('Client and enquiry details are auto-filled from the selected enquiry.', $qf);
        $this->assertStringContainsString('<label for="contact_name">Contact Person', $qf);
        $this->assertStringContainsString('<label for="site">Site Name', $qf);
        $this->assertStringContainsString('<label for="boq_file">BOQ document</label>', $qf);
        $this->actingAs($sales)->get(route('crm.enquiries.create'))->assertOk();

        // ---- customers and parts
        $c1 = $this->newParty(['name' => 'Lotus Workspaces Pvt Ltd', 'gstin' => '27AAFCL2468K1Z4', 'billing_address' => "Baner Road\nPune 411045",
            'shipping_address' => 'Lotus House, Baner, Pune', 'payment_terms' => '30 days']);
        $c2 = $this->newParty(['name' => 'Chennai Greens LLP', 'gstin' => '33AAKFC1357M1Z6', 'billing_address' => "OMR, Sholinganallur\nChennai 600119",
            'shipping_address' => 'Tidel Park, Chennai', 'payment_terms' => '45 days']);
        $fern = $this->newItem($m, $c1, 'LW-FERN-3', 'Boston fern 3 ft in pot', '1200', $m['gst18']);
        $pot = $this->newItem($m, $c1, 'LW-POT-12', 'FRP planter 12 in', '650', $m['gst12']);
        $wall = $this->newItem($m, $c2, 'CG-WALL-M2', 'Green wall panel 1 sq m', '11000', $m['gst18']);
        $pump = $this->newItem($m, $c2, 'CG-PUMP-1', 'Irrigation pump set', '8000', $m['gst18']);

        // ---- 1 Enquiry / Lead (entry 1 from the prospect, then moved to the customer; entry 2 an existing customer) + follow-up
        $this->actingAs($sales)->post('/crm/enquiries', $this->enquiryPayload(['prospect_id' => $prospect->id, 'party_id' => '', 'enquiry_date' => $today,
            'contact_name' => '', 'contact_no' => '', 'estimated_value' => '40000', 'next_action' => 'Site visit', 'next_action_date' => $this->d(today()->addDay())]))
            ->assertSessionHasNoErrors();
        $e1 = Enquiry::latest('id')->firstOrFail();
        $this->assertSame('Meera Joshi', $e1->contact_name);
        $this->actingAs($sales)->put('/crm/enquiries/'.$e1->id, $this->enquiryPayload(['prospect_id' => '', 'party_id' => $c1->id, 'enquiry_date' => $today,
            'contact_name' => 'Meera Joshi', 'contact_no' => '+91 98220 71001', 'estimated_value' => '40000', 'next_action' => 'Site visit',
            'next_action_date' => $this->d(today()->addDay())]))->assertSessionHasNoErrors();
        $this->actingAs($sales)->post('/crm/enquiries', $this->enquiryPayload(['prospect_id' => '', 'party_id' => $c2->id, 'prospect_type' => 'Existing Client',
            'enquiry_date' => $today, 'contact_name' => 'Karthik Raman', 'contact_no' => '+91 98400 22003', 'estimated_value' => '150000',
            'next_action' => 'Site visit', 'next_action_date' => $this->d(today()->addDays(2))]))->assertSessionHasNoErrors();
        $e2 = Enquiry::latest('id')->firstOrFail();
        foreach ([[$e1, 'Call', 'Measure the floors'], [$e2, 'WhatsApp', 'Measure the wall']] as [$e, $type, $next]) {
            $this->actingAs($sales)->post("/crm/enquiries/{$e->id}/activities", ['activity_type' => $type, 'activity_date' => $today, 'details' => 'Spoke to the client',
                'followup_action' => $next, 'target_date' => $this->d(today()->addDay())])->assertSessionHasNoErrors();
            $this->assertSame($next, $e->fresh()->next_action);
        }

        // ---- 2 Site visit
        foreach ([[$e1, 'Meera Joshi'], [$e2, 'Karthik Raman']] as [$e, $poc]) {
            $this->actingAs($sales)->post('/crm/site-visits', ['enquiry_id' => $e->id, 'visit_date' => $today, 'visit_time' => '11:00', 'status' => 'Done',
                'poc' => $poc, 'technical_employee_id' => $emp->id, 'area_measurements' => '2,000 sq ft', 'floors' => 'Ground', 'indoor_outdoor_area' => 'Indoor',
                'lighting_condition' => 'Bright', 'water_availability' => 'Yes', 'customer_requirement' => 'Plants', 'next_action' => 'Quotation'])->assertSessionHasNoErrors();
        }
        $this->assertSame(2, SiteVisit::count());

        // ---- 3 Quotation: Contact Person, Site Name, BOQ document uploaded with it, items
        $this->actingAs($sales)->post('/crm/quotations', $this->newQuotationPayload(['enquiry_id' => $e1->id, 'contact_name' => 'Meera Joshi', 'site' => 'Lotus House, 3rd floor',
            'quotation_date' => $today, 'valid_until' => $this->d(today()->addDays(30)), 'sales_person_id' => $sales->id,
            'lines' => [$this->qLine($fern, '15', '1200', $m['gst18']), $this->qLine($pot, '15', '650', $m['gst12'])],
            'boq_file' => UploadedFile::fake()->create('lotus-boq.pdf', 30, 'application/pdf')]))
            ->assertSessionHasNoErrors()->assertSessionHas('toast', fn ($t) => str_contains($t, 'with its BOQ document'));
        $q1 = Quotation::latest('id')->firstOrFail();
        $this->actingAs($sales)->post('/crm/quotations', $this->newQuotationPayload(['enquiry_id' => $e2->id, 'contact_name' => 'Karthik Raman', 'site' => 'Tidel Park atrium',
            'quotation_date' => $today, 'valid_until' => $this->d(today()->addDays(15)), 'sales_person_id' => $sales->id,
            'lines' => [$this->qLine($wall, '10', '11000', $m['gst18']), $this->qLine($pump, '1', '8000', $m['gst18'])],
            'boq_file' => UploadedFile::fake()->create('chennai-boq.xlsx', 20)]))->assertSessionHasNoErrors();
        $q2 = Quotation::latest('id')->firstOrFail();
        // 15 × 1,200 × 1.18 = 21,240; 15 × 650 × 1.12 = 10,920
        $this->assertSame(['Meera Joshi', 'Lotus House, 3rd floor', '32160.00'], [$q1->contact_name, $q1->site, $q1->grand_total]);
        // (1,10,000 + 8,000) × 1.18 = 1,39,240
        $this->assertSame(['Karthik Raman', 'Tidel Park atrium', '139240.00'], [$q2->contact_name, $q2->site, $q2->grand_total]);
        foreach ([[$q1, 'lotus-boq.pdf'], [$q2, 'chennai-boq.xlsx']] as [$q, $file]) {
            $this->assertSame(['BOQ', $file], Document::where('documentable_type', 'quotation')->where('documentable_id', $q->id)->get(['category', 'original_name'])
                ->map(fn ($d) => [$d->category, $d->original_name])->sole());
            $this->actingAs($sales)->get('/crm/quotations/'.$q->id)->assertOk()->assertSee($file);
        }

        // ---- 4 Approval: entry 1 below the limit (approved at once), entry 2 above (Admin approves)
        $this->actingAs($sales)->post("/crm/quotations/{$q1->id}/submit")->assertSessionHasNoErrors();
        $this->assertSame('Approved', $q1->fresh()->status->value);
        $this->actingAs($sales)->post("/crm/quotations/{$q2->id}/submit")->assertSessionHasNoErrors();
        $this->assertSame('Internal Approval', $q2->fresh()->status->value);
        $this->actingAs($sales)->post("/crm/quotations/{$q2->id}/approve")->assertForbidden();
        $this->actingAs($admin)->post("/crm/quotations/{$q2->id}/approve", ['remarks' => 'OK'])->assertSessionHasNoErrors();
        $this->assertSame('Approved', $q2->fresh()->status->value);

        // ---- 6 PO opened from an approved quotation that is not sent yet: the page says why; a save is refused
        $why = fn (Quotation $q) => $q->fresh()->activityLabel().' is Approved but not sent yet. Open the quotation and click Mark as sent, then enter the PO.';
        foreach ([$q1, $q2] as $q) {
            $this->actingAs($sales)->get('/crm/pos/create?quotation='.$q->id)->assertOk()->assertSee($why($q));
        }
        $poPayload = fn (Quotation $q, string $no, array $lines, array $over = []) => array_merge(['quotation_id' => $q->id, 'po_no' => $no, 'po_date' => $today, 'po_value' => '',
            'valid_from' => $today, 'valid_to' => $this->d(today()->addMonths(3)), 'payment_terms' => '30 days', 'contact_name' => $q->contact_name, 'received_by' => $emp->id,
            'received_date' => $today, 'lines_json' => json_encode($lines)], $over);
        $l1 = [$this->poLine($fern, '15', '1200'), $this->poLine($pot, '15', '650')];
        $l2 = [$this->poLine($wall, '10', '11000'), $this->poLine($pump, '1', '8000')];
        $this->actingAs($sales)->post('/crm/pos', $poPayload($q1, 'LW/PO/501', $l1))->assertSessionHasErrors(['quotation_id' => $why($q1)]);
        $this->assertSame(0, CustomerPo::count());

        // ---- 5 Quotation sent: Mark as sent
        foreach ([$q1, $q2] as $q) {
            $this->actingAs($sales)->post("/crm/quotations/{$q->id}/sent")->assertSessionHasNoErrors();
            $this->assertSame('Sent', $q->fresh()->status->value);
        }
        $this->actingAs($sales)->get('/crm/quotations/list?view=sent')->assertOk()->assertSee($q1->quotation_no)->assertSee($q2->quotation_no);
        $this->actingAs($sales)->get('/crm/pos/create?quotation='.$q1->id)->assertOk()->assertDontSee('Approved but not sent yet');

        // ---- 6 PO / Agreement: items, target delivery date (entry 1 already passed: overdue), entry 2 revised after its target passed
        $this->actingAs($sales)->post('/crm/pos', $poPayload($q1, 'LW/PO/501', $l1, ['target_delivery_date' => $this->d(today()->subDays(2))]))->assertSessionHasNoErrors();
        $po1 = CustomerPo::latest('id')->firstOrFail();
        $this->actingAs($sales)->post('/crm/pos', $poPayload($q2, 'CG/WO/77', $l2, ['payment_terms' => '45 days', 'target_delivery_date' => $this->d(today()->subDays(5))]))->assertSessionHasNoErrors();
        $po2 = CustomerPo::latest('id')->firstOrFail();
        $this->assertSame(['27750.00', '118000.00'], [$po1->po_value, $po2->po_value]);
        $this->assertTrue($po1->deliveryOverdue());
        $this->actingAs($sales)->put('/crm/pos/'.$po2->id, $poPayload($q2, 'CG/WO/77', $l2, ['payment_terms' => '45 days', 'target_delivery_date' => $this->d(today()->subDays(5)),
            'revised_delivery_date' => $this->d(today()->addDays(4)), 'revised_reason' => '']))->assertSessionHasErrors(['revised_reason' =>'Enter the reason for the revised delivery date.']);
        $this->actingAs($sales)->put('/crm/pos/'.$po2->id, $poPayload($q2, 'CG/WO/77', $l2, ['payment_terms' => '45 days', 'target_delivery_date' => $this->d(today()->subDays(5)),
            'revised_delivery_date' => $this->d(today()->addDays(4)), 'revised_reason' => 'Panels from the vendor late']))->assertSessionHasNoErrors();
        $po2->refresh();
        $this->assertSame([today()->addDays(4)->toDateString(), 'Panels from the vendor late', false], [$po2->revised_delivery_date->toDateString(), $po2->revised_reason, $po2->deliveryOverdue()]);
        $this->assertCount(2, $po2->lines, 'the items are kept on the update');

        // Plant deployment: Upload in the PO page header (entry 1) and from the PO list (entry 2); Download in the header
        foreach ([[$po1, 'lotus-deployment.pdf', route('crm.customer-pos.show', $po1)], [$po2, 'chennai-deployment.xlsx', route('crm.customer-pos.list')]] as [$po, $file, $from]) {
            $store = route('crm.documents.store', ['type' => 'customer_po', 'id' => $po->id]);
            $page = $this->actingAs($sales)->get(route('crm.customer-pos.show', $po))->assertOk()->getContent();
            $this->assertStringContainsString('data-deploy="'.$store.'"', $page);
            $this->assertStringNotContainsString('Download plant deployment', $page);
            $this->actingAs($sales)->from($from)->post($store, ['category' => 'Plant deployment details', 'file' => UploadedFile::fake()->create($file, 25, str_ends_with($file, 'pdf') ? 'application/pdf' : null)])
                ->assertRedirect($from)->assertSessionHasNoErrors();
            $doc = Document::where('original_name', $file)->sole();
            $this->assertSame('Plant deployment details', $doc->category);
            $this->actingAs($sales)->get(route('crm.customer-pos.show', $po))->assertSee(route('crm.documents.download', $doc))->assertSee('Download plant deployment');
            $this->actingAs($sales)->get(route('crm.documents.download', $doc))->assertOk();
        }
        $list = $this->actingAs($sales)->get('/crm/pos/list')->assertOk()->getContent();
        $this->assertSame(2, substr_count($list, '1 file'));
        $this->assertStringContainsString('<th>Plant deployment</th>', $list);

        // Dashboard: Delivery overdue 1 (entry 1); the tile opens the overdue ones; Pending deliveries lists both
        Cache::flush();
        $dash = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<a class="card kpi kpidue" href="'.preg_quote(e(route('crm.customer-pos.deliveries', ['show' => 'overdue'])), '#').'"><span class="ovl">Delivery overdue</span><span class="v"><svg[^>]*><use href="\#i-alert"/></svg>1</span>#', $dash);
        $over = $this->actingAs($admin)->get(route('crm.customer-pos.deliveries', ['show' => 'overdue']))->assertOk()->getContent();
        $this->assertStringContainsString('LW/PO/501', $over);
        $this->assertStringNotContainsString('CG/WO/77', $over);
        $all = $this->actingAs($admin)->get(route('crm.customer-pos.deliveries'))->assertOk()->getContent();
        $this->assertStringContainsString('LW/PO/501', $all);
        $this->assertStringContainsString('CG/WO/77', $all);
        $this->assertStringContainsString('Overdue 2 day(s)', $all);
        $this->assertStringContainsString('Panels from the vendor late', $all);

        // ---- Create Sales Order from each PO
        foreach ([$po1, $po2] as $po) {
            $this->actingAs($sales)->post("/crm/pos/{$po->id}/sales-order")->assertSessionHasNoErrors();
        }
        $so1 = SalesOrder::where('customer_po_id', $po1->id)->firstOrFail();
        $so2 = SalesOrder::where('customer_po_id', $po2->id)->firstOrFail();
        $this->assertSame(['27750.00', '118000.00'], [$so1->total_value, $so2->total_value]);

        // =====================================================================================================
        // Sales: Sales Order and Tax Invoice are separate pages
        // =====================================================================================================
        $sop = $this->actingAs($sales)->get('/sales/orders')->assertOk()->getContent();
        $this->assertStringContainsString('<h1>Sales Order</h1>', $sop);
        $this->assertStringContainsString('id="soCard"', $sop);
        $this->assertStringNotContainsString('id="invCard"', $sop);
        $this->assertStringContainsString('SO No. <b>'.$so2->so_no.'</b>', $sop); // the page opens the latest entry
        $this->assertStringContainsString('SO No. <b>(Auto-generated on save)</b>', $this->actingAs($sales)->get('/sales/orders/create')->assertOk()->getContent());
        $this->assertStringContainsString('href="'.route('sales.invoices.index').'"', $sop);
        $inp = $this->actingAs($sales)->get('/sales/invoices')->assertOk()->getContent();
        $this->assertStringContainsString('<h1>Tax Invoice</h1>', $inp);
        $this->assertStringContainsString('id="invCard"', $inp);
        $this->assertStringNotContainsString('id="soCard"', $inp);
        $this->assertStringContainsString('Tax Invoice No. <b>(Auto-generated on save)</b>', $inp);
        $this->assertStringContainsString('<label for="inv_sales_order_id">PO No.', $inp);
        $this->assertStringContainsString('<label for="vehicle_no">Vehicle No.', $inp);
        $this->actingAs($sales)->get('/sales/orders/'.$so1->id)->assertOk()->assertSee('LW/PO/501')->assertDontSee('id="invCard"', false);

        foreach ([$so1, $so2] as $so) {
            $this->actingAs($sales)->post("/sales/orders/{$so->id}/submit")->assertSessionHasNoErrors();
            $this->assertSame('Pending approval', $so->fresh()->status);
            $this->actingAs($sales)->post("/sales/orders/{$so->id}/approve")->assertForbidden();
            $this->actingAs($admin)->post("/sales/orders/{$so->id}/approve")->assertSessionHasNoErrors();
            $this->assertSame('Approved', $so->fresh()->status);
        }

        // Tax invoice from the SO: PO No. drop-down for the party, balances
        foreach ([[$c1, $so1, 'LW/PO/501'], [$c2, $so2, 'CG/WO/77']] as [$c, $so, $no]) {
            $this->assertSame([['id' => $so->id, 'label' => 'PO '.$no.' · '.$so->so_no]], $this->actingAs($sales)->getJson("/sales/parties/{$c->id}/info")->json('orders'));
        }
        $this->assertEquals([15, 15], array_column($this->actingAs($sales)->getJson("/sales/orders/{$so1->id}/po-lines")->json(), 'balance'));
        $this->assertEquals([10, 1], array_column($this->actingAs($sales)->getJson("/sales/orders/{$so2->id}/po-lines")->json(), 'balance'));

        // entry 1: same state (CGST + SGST): 10 ferns + 15 pots + P&F 300
        $this->actingAs($sales)->post('/sales/invoices', $this->invPayload($c1, $so1, [
            ['sales_order_line_id' => $this->soLine($so1, $fern), 'quantity' => '10'],
            ['sales_order_line_id' => $this->soLine($so1, $pot), 'quantity' => '15'],
        ], ['pf_charges' => '300']))->assertSessionHasNoErrors();
        $inv1 = SalesInvoice::latest('id')->firstOrFail();
        // 12,000 (18%) + 9,750 (12%) + 300 P&F (18%) = 22,050; CGST = SGST = (12,300 × 9%) + (9,750 × 6%) = 1,107 + 585 = 1,692
        $this->assertSame(['Intra-state', '22050.00', '1692.00', '1692.00', '0.00', '25434.00'],
            [$inv1->supply_type, $inv1->taxable_value, $inv1->cgst_amount, $inv1->sgst_amount, $inv1->igst_amount, $inv1->grand_total]);
        // entry 2: other state (IGST): 6 panels + 1 pump
        $this->actingAs($sales)->post('/sales/invoices', $this->invPayload($c2, $so2, [
            ['sales_order_line_id' => $this->soLine($so2, $wall), 'quantity' => '6'],
            ['sales_order_line_id' => $this->soLine($so2, $pump), 'quantity' => '1'],
        ], ['vehicle_no' => 'TN 09 AB 1234', 'distance_km' => '1200']))->assertSessionHasNoErrors();
        $inv2 = SalesInvoice::latest('id')->firstOrFail();
        // 66,000 + 8,000 = 74,000; IGST 18% = 13,320
        $this->assertSame(['Inter-state', '74000.00', '0.00', '0.00', '13320.00', '87320.00'],
            [$inv2->supply_type, $inv2->taxable_value, $inv2->cgst_amount, $inv2->sgst_amount, $inv2->igst_amount, $inv2->grand_total]);
        $this->assertEquals([5, 0], array_column($this->actingAs($sales)->getJson("/sales/orders/{$so1->id}/po-lines")->json(), 'balance'));
        $this->assertEquals([4, 0], array_column($this->actingAs($sales)->getJson("/sales/orders/{$so2->id}/po-lines")->json(), 'balance'));

        // credit note on entry 2: 1 panel back
        $this->actingAs($sales)->post('/sales/invoices', $this->invPayload($c2, $so2, [['sales_order_line_id' => $this->soLine($so2, $wall), 'quantity' => '1']], ['invoice_type' => 'Credit']))
            ->assertSessionHasNoErrors();
        $cn = SalesInvoice::latest('id')->firstOrFail();
        $this->assertSame(['Credit', '11000.00', '1980.00', '12980.00'], [$cn->invoice_type, $cn->taxable_value, $cn->igst_amount, $cn->grand_total]);

        // ---- the tax invoice PDF of 29/11/2026
        $render = fn (SalesInvoice $i) => view('pdf.sales-invoice', ['inv' => $i->fresh(['lines.item.uom', 'party', 'salesOrder', 'transporter', 'currency', 'unit']),
            'company' => Company::current(), 'logo' => null])->render();
        foreach ([[$inv1, $c1, true], [$inv2, $c2, false], [$cn, $c2, false]] as [$inv, $c, $intra]) {
            $res = $this->actingAs($sales)->get("/sales/invoices/{$inv->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $res->getContent());
            $h = $render($inv);
            $header = substr($h, strpos($h, 'id="pdf-header"'), strpos($h, '</div>', strpos($h, 'class="meta"')) - strpos($h, 'id="pdf-header"'));
            // title box centred between two equal cells; no company block in the header
            $this->assertMatchesRegularExpression('#<td style="width:194pt"></td>\s*<td style="width:150pt">\s*<div class="ttl">#', $h);
            $this->assertMatchesRegularExpression('#<div class="ttl">.*?</div>\s*</td>\s*<td style="width:194pt"></td>#s', $h);
            $this->assertStringNotContainsString('Green Nursery Pvt Ltd', $header);
            foreach (['Place of supply', $inv->invoice_no, 'LW/PO/501' === $inv->salesOrder?->po_number ? 'LW/PO/501' : 'CG/WO/77'] as $s) {
                $this->assertStringContainsString($s, $header, "header: $s");
            }
            // Bill from (the company) left, Bill to (recipient) right, with GSTIN; no Ship to
            $this->assertMatchesRegularExpression('#<span class="h">Bill from</span>\s*<b>Green Nursery Pvt Ltd</b>\s*<br>Plot 4, MIDC Chakan<br />\s*Pune 410501\s*<br><b>GSTIN</b> 27AAACG1234F1Z5\s*<br><b>State</b> Maharashtra \(27\)#', $h);
            $this->assertMatchesRegularExpression('#<span class="h">Bill to \(recipient\)</span>\s*<b>'.preg_quote(e($c->name), '#').'</b>.*?<br><b>GSTIN</b> '.$c->gstin.'#s', $h);
            $this->assertLessThan(strpos($h, 'Bill to (recipient)'), strpos($h, '>Bill from<'));
            $this->assertStringNotContainsString('Ship to', $h);
            $items = substr($h, strpos($h, 'id="pdf-items"'), strpos($h, '</table>', strpos($h, 'id="pdf-items"')) - strpos($h, 'id="pdf-items"'));
            foreach ($inv->lines as $l) {
                $this->assertStringContainsString(e($l->item->description).'<br><span class="muted">Part no:</span> <b>'.$l->item->item_no.'</b>', $items);
            }
            if ($intra) {
                $this->assertStringContainsString('CGST %', $items);
                $this->assertStringContainsString('SGST %', $items);
                $this->assertStringNotContainsString('>CGST</th>', $items);
                $this->assertStringNotContainsString('>SGST</th>', $items);
                foreach ($inv->lines as $l) {
                    $this->assertStringNotContainsString('<td class="r">'.$this->money((float) $l->cgst_amount).'</td>', $items, 'no CGST amount on the row');
                }
            } else {
                $this->assertStringContainsString('IGST %', $items);
                $this->assertStringContainsString('>IGST</th>', $items);
                $this->assertStringNotContainsString('CGST', $items);
                foreach ($inv->lines as $l) {
                    $this->assertStringContainsString('<td class="r">'.$this->money((float) $l->igst_amount).'</td>', $items, 'IGST amount on the row');
                }
            }
            // totals unchanged and right: taxable + GST (+ round off) = grand total; rows add up to the totals
            $this->assertEqualsWithDelta((float) $inv->taxable_value, $inv->lines->sum(fn ($l) => (float) $l->taxable_value) + (float) $inv->pf_charges, 0.001);
            $this->assertEqualsWithDelta((float) $inv->grand_total, round((float) $inv->taxable_value + (float) $inv->cgst_amount + (float) $inv->sgst_amount + (float) $inv->igst_amount), 0.5);
            foreach (array_filter([$inv->taxable_value, $inv->cgst_amount > 0 ? $inv->cgst_amount : null, $inv->igst_amount > 0 ? $inv->igst_amount : null, $inv->grand_total]) as $v) {
                $this->assertStringContainsString($this->money((float) $v), $h);
            }
            // the PDF as drawn by dompdf: Bill from / Bill to, Part no, no Ship to
            $texts = $this->pdfTexts($inv);
            $upper = array_map('mb_strtoupper', $texts); // the box headings are drawn in capitals (text-transform)
            $this->assertContains('BILL FROM', $upper);
            $this->assertContains('BILL TO (RECIPIENT)', $upper);
            $this->assertEmpty(array_filter($texts, fn ($t) => stripos($t, 'Ship to') !== false));
            $this->assertNotEmpty(array_filter($texts, fn ($t) => str_contains($t, 'Part no:')));
        }
        $this->assertStringContainsString('CREDIT NOTE', $render($cn));
        $this->assertStringContainsString('25,434.00', $render($inv1));
        $this->assertStringContainsString('87,320.00', $render($inv2));
        // Bill to always has a GSTIN line: "Unregistered" for a customer without one (as rendered, not saved)
        $unreg = $inv1->fresh(['lines.item.uom', 'party', 'salesOrder', 'transporter', 'currency', 'unit']);
        $unreg->party->gstin = null;
        $this->assertMatchesRegularExpression('#<span class="h">Bill to \(recipient\)</span>.*?<br><b>GSTIN</b> Unregistered#s',
            view('pdf.sales-invoice', ['inv' => $unreg, 'company' => Company::current(), 'logo' => null])->render());

        // ---- Admin > Masters > Company: Bill from (tax invoice)
        $this->actingAs($admin)->get('/admin/masters/company')->assertOk()->assertSee('Bill from (tax invoice)')->assertSee('name="bill_from_gstin"', false);
        $company = ['name' => 'Green Nursery Pvt Ltd', 'gstin' => '27AAACG1234F1Z5', 'pan' => 'AAACG1234F', 'address' => "Plot 4, MIDC Chakan\nPune 410501"];
        $this->actingAs($admin)->put('/admin/masters/company', $company + ['bill_from_name' => 'Green Nursery (Hinjewadi depot)', 'bill_from_address' => "Phase 2, Hinjewadi\nPune 411057",
            'bill_from_gstin' => '27aabcg9999h1z3'])->assertSessionHasNoErrors();
        $this->assertSame('27AABCG9999H1Z3', Company::current()->bill_from_gstin);
        $h = $render($inv2);
        $this->assertMatchesRegularExpression('#<span class="h">Bill from</span>\s*<b>Green Nursery \(Hinjewadi depot\)</b>\s*<br>Phase 2, Hinjewadi<br />\s*Pune 411057\s*<br><b>GSTIN</b> 27AABCG9999H1Z3\s*<br><b>State</b> Maharashtra \(27\)#', $h);
        $this->assertStringContainsString('For <b>Green Nursery (Hinjewadi depot)</b>', $h);
        $this->assertStringContainsString('87,320.00', $h, 'the totals do not change with the Bill from');
        $this->assertContains('Green Nursery (Hinjewadi depot)', $this->pdfTexts($inv2));
        // another state than the company GSTIN: refused, the saved one kept
        $this->actingAs($admin)->from('/admin/masters/company')->put('/admin/masters/company', $company + ['bill_from_name' => 'X', 'bill_from_address' => '', 'bill_from_gstin' => '29AABCG9999H1Z3'])
            ->assertSessionHasErrors(['bill_from_gstin' => 'The Bill from GSTIN must be of the same state as the company GSTIN (27): GST on invoices is worked out from the company\'s state.']);
        $this->assertSame(['Green Nursery (Hinjewadi depot)', '27AABCG9999H1Z3'], [Company::current()->bill_from_name, Company::current()->bill_from_gstin]);
        // only the name set: address and GSTIN fall back to the company's
        $this->actingAs($admin)->put('/admin/masters/company', $company + ['bill_from_name' => 'Green Nursery Sales', 'bill_from_address' => '', 'bill_from_gstin' => ''])->assertSessionHasNoErrors();
        $this->assertMatchesRegularExpression('#<b>Green Nursery Sales</b>\s*<br>Plot 4, MIDC Chakan<br />\s*Pune 410501\s*<br><b>GSTIN</b> 27AAACG1234F1Z5#', $render($inv1));
        // all blank: the company's own
        $this->actingAs($admin)->put('/admin/masters/company', $company + ['bill_from_name' => '', 'bill_from_address' => '', 'bill_from_gstin' => ''])->assertSessionHasNoErrors();
        $this->assertSame(['Green Nursery Pvt Ltd', "Plot 4, MIDC Chakan\nPune 410501", '27AAACG1234F1Z5'], array_slice(array_values(Company::current()->billFrom()), 0, 3));
        $this->assertStringContainsString('For <b>Green Nursery Pvt Ltd</b>', $render($inv1));

        $this->assertSame([2, 2, 2, 2, 2, 3], [Enquiry::count(), SiteVisit::count(), Quotation::count(), CustomerPo::count(), SalesOrder::count(), SalesInvoice::count()]);
    }

    /**
     * Bug found in the browser run (03/11/2026): against a PO the page lists every part of the order with an empty
     * quantity and no remove button, and posts all of them (lines_json). A part left empty used to stop the save with
     * "Item 2: enter the quantity.", so a credit note (or invoice) for only some of the PO's parts could not be saved.
     */
    public function test_a_po_part_left_empty_on_the_invoice_page_is_skipped(): void
    {
        $m = $this->masters();
        $sales = $this->sales();
        $party = $this->newParty(['name' => 'Skip Line Traders', 'gstin' => '27AAFCS1111K1Z2', 'billing_address' => 'Hadapsar, Pune']);
        $a = $this->newItem($m, $party, 'SK-A', 'Fern', '100', $m['gst18']);
        $b = $this->newItem($m, $party, 'SK-B', 'Pot', '50', $m['gst12']);
        $this->actingAs($sales)->post('/sales/orders', ['party_id' => $party->id, 'po_number' => 'SK/1', 'start_date' => today()->format('d/m/Y'), 'end_date' => '',
            'revision_no' => '0', 'revision_date' => '', 'lines' => [
                ['item_id' => $a->id, 'quantity' => '10', 'rate' => '', 'delivery_date' => today()->format('d/m/Y')],
                ['item_id' => $b->id, 'quantity' => '10', 'rate' => '', 'delivery_date' => today()->format('d/m/Y')],
            ]])->assertSessionHasNoErrors();
        $so = SalesOrder::latest('id')->firstOrFail();
        $this->actingAs($sales)->post("/sales/orders/{$so->id}/submit");
        $this->actingAs($this->admin())->post("/sales/orders/{$so->id}/approve")->assertSessionHasNoErrors();
        // as the page sends it: both PO parts, the second one left empty
        $page = fn (string $type, string $qa, string $qb) => $this->invPayload($party, $so, [], ['invoice_type' => $type, 'lines_json' => json_encode([
            ['sales_order_line_id' => (string) $this->soLine($so, $a), 'item_id' => (string) $a->id, 'quantity' => $qa, 'rate' => '100'],
            ['sales_order_line_id' => (string) $this->soLine($so, $b), 'item_id' => (string) $b->id, 'quantity' => $qb, 'rate' => '50'],
        ])]);

        $this->actingAs($sales)->post('/sales/invoices', $page('Sales', '4', ''))->assertSessionHasNoErrors();
        $inv = SalesInvoice::latest('id')->firstOrFail();
        $this->assertSame([1, '400.00', '472.00'], [$inv->lines()->count(), $inv->taxable_value, $inv->grand_total]);
        $this->actingAs($sales)->post('/sales/invoices', $page('Credit', '1', ''))->assertSessionHasNoErrors();
        $cn = SalesInvoice::latest('id')->firstOrFail();
        $this->assertSame(['Credit', 1, '118.00'], [$cn->invoice_type, $cn->lines()->count(), $cn->grand_total]);
        // nothing typed at all: still refused, with the usual message
        $this->actingAs($sales)->post('/sales/invoices', $page('Sales', '', ''))->assertSessionHasErrorsIn('invoice', ['lines' => 'Add at least one item with a quantity.']);
        // a typed quantity on the second part is still checked against its PO balance
        $this->actingAs($sales)->post('/sales/invoices', $page('Sales', '', '11'))->assertSessionHasErrorsIn('invoice', 'lines.0.quantity');
        $this->assertSame(2, SalesInvoice::count());
    }
}
