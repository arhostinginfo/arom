<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LookupController;
use App\Http\Requests\Sales\InvoiceCancelRequest;
use App\Http\Requests\Sales\SalesInvoiceRequest;
use App\Models\Company;
use App\Models\Item;
use App\Models\Party;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\Unit;
use App\Services\SalesInvoiceService;
use App\Support\Csv;
use App\Support\Gst;
use App\Support\ListQuery;
use App\Support\SalesPage;
use App\Support\WorkContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Dompdf\Canvas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/*
| Sales › Tax invoice (SALES tab): tax invoices, credit notes and debit notes, one entry as a full form on the Sales
| page (A24), Generate PDF and Download CSV (no import, OTHER POINTS row 7), a list paged on the server (P1).
| Invoices are for the unit and financial year on the top bar; they are cancelled, never deleted (D16, C12).
*/
class SalesInvoiceController extends Controller
{
    public function __construct(private readonly SalesInvoiceService $invoices)
    {
    }

    public function index(Request $request): View|RedirectResponse
    {
        if ($request->filled('id')) {
            return redirect()->route('sales.invoices.show', (int) $request->query('id'));
        }

        return $this->page($request, SalesPage::invoiceSearch($request)->first() ?? self::blankInvoice());
    }

    public function create(Request $request): View
    {
        $inv = self::blankInvoice();
        // "Make invoice" from a sales order: its party and PO are filled in.
        if ($request->filled('order') && ($so = SalesOrder::where('unit_id', WorkContext::unit()?->id)->where('status', SalesOrder::APPROVED)->find((int) $request->query('order')))) {
            $inv->party_id = $so->party_id;
            $inv->sales_order_id = $so->id;
            $inv->shipping_address = $so->party?->shipping_address ?: $so->party?->billing_address;
        }

        return $this->page($request, $inv);
    }

    public function show(Request $request, SalesInvoice $invoice): View
    {
        $this->authorizeUnit($invoice);

        return $this->page($request, $invoice);
    }

    public function store(SalesInvoiceRequest $request): RedirectResponse
    {
        $inv = self::inBag(fn () => $this->invoices->create($request->payload(), $request->user(), $this->unit(), WorkContext::financialYear()));

        return redirect()->route('sales.invoices.show', $inv)->with('toast', $inv->title().' '.$inv->invoice_no.' saved');
    }

    public function update(SalesInvoiceRequest $request, SalesInvoice $invoice): RedirectResponse
    {
        $this->authorizeUnit($invoice);
        self::inBag(fn () => $this->invoices->update($invoice, $request->payload(), $request->user()));

        return redirect()->route('sales.invoices.show', $invoice)->with('toast', $invoice->title().' '.$invoice->invoice_no.' saved');
    }

    public function cancel(InvoiceCancelRequest $request, SalesInvoice $invoice): RedirectResponse
    {
        $this->authorizeUnit($invoice);
        self::inBag(fn () => $this->invoices->cancel($invoice, $request->validated('cancel_reason'), $request->user()));

        return redirect()->route('sales.invoices.show', $invoice)->with('toast', $invoice->invoice_no.' cancelled');
    }

    /**
     * The invoice PDF (02/11/2026): a standard GST tax invoice. Print / Download (02/12/2026): ?copies[]=original&... picks
     * the copies (Original when none), each a full set of pages; ?print=1 opens it in the browser to print, otherwise it
     * downloads.
     */
    public function pdf(Request $request, SalesInvoice $invoice): Response
    {
        $this->authorizeUnit($invoice);
        $copies = SalesInvoice::copyNames($request->query('copies'));
        // ?qr=1 (03/12/2026): the "QR code" box ticked on the invoice page; without it the PDF has no QR code
        $pdf = self::invoicePdf($invoice, $copies, $request->boolean('qr'));
        $name = self::pdfName($invoice, $copies);

        return $request->boolean('print') ? $pdf->stream($name) : $pdf->download($name);
    }

    /** Email (02/12/2026): the ticked copies as one PDF, to the address in the pop-up (the party's email by default). */
    public function email(Request $request, SalesInvoice $invoice): RedirectResponse
    {
        $this->authorizeUnit($invoice);
        $data = $request->validate(['email_to' => ['required', 'email', 'max:191'], 'copies' => ['nullable', 'array'], 'copies.*' => ['string'], 'qr' => ['nullable', 'boolean']],
            ['email_to.required' => 'Enter the email address to send the invoice to.', 'email_to.email' => 'Enter a valid email address, for example accounts@customer.com.']);
        $copies = SalesInvoice::copyNames($data['copies'] ?? null);
        \App\Jobs\SendInvoiceMail::dispatch($invoice->id, $data['email_to'], $copies, $request->user()->id, (bool) ($data['qr'] ?? false));
        \App\Support\ActivityLogger::log('invoice.emailed', $invoice, 'Emailed '.$invoice->invoice_no.' ('.implode(', ', $copies).') to '.$data['email_to']);

        return back()->with('toast', $invoice->invoice_no.' ('.implode(', ', $copies).') is being emailed to '.$data['email_to']);
    }

    /** The PDF file name: the invoice no, plus the copy when only one is printed and it is not the Original. */
    public static function pdfName(SalesInvoice $invoice, array $copies): string
    {
        $suffix = count($copies) === 1 && $copies[0] !== SalesInvoice::COPIES['original'] ? '-'.Str::slug($copies[0]) : (count($copies) > 1 ? '-copies' : '');

        return str_replace('/', '-', $invoice->invoice_no).$suffix.'.pdf';
    }

    /**
     * The rendered invoice PDF (also used by the email, the tests and the sample PDF). One set of pages per copy: the view
     * marks each copy's first page (#pdf-copy-N); here, after layout, each page gets its copy name at the top right, the
     * invoice no and "Page X of Y" counted within its copy at the bottom right, and each copy's last page the footer line.
     */
    public static function invoicePdf(SalesInvoice $invoice, array $copies = ['Original'], bool $qr = false): \Barryvdh\DomPDF\PDF
    {
        $invoice->load(['lines.item.uom', 'party', 'salesOrder', 'transporter', 'currency', 'unit']);
        $company = Company::current();
        // The logo only when this server can draw it (JPG; PNG / WebP need GD). Any problem: the PDF prints without it.
        try {
            $logo = $company->pdfLogo();
        } catch (\Throwable) {
            $logo = null;
        }
        $pdf = Pdf::loadView('pdf.sales-invoice', ['inv' => $invoice, 'company' => $company, 'logo' => $logo, 'copies' => $copies, 'withQr' => $qr])
            ->setPaper('a4', 'portrait')->setOption('isFontSubsettingEnabled', true);
        $starts = [];
        $pdf->getDomPDF()->setCallbacks([['event' => 'end_frame', 'f' => function ($frame, $canvas) use (&$starts) {
            $node = $frame->get_node();
            if ($node->nodeName === 'div' && preg_match('/^pdf-copy-(\d+)$/', (string) $node->getAttribute('id'), $mt) && ! isset($starts[(int) $mt[1]])) {
                $starts[(int) $mt[1]] = $canvas->get_page_number();
            }
        }]]);
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $metrics = $dompdf->getFontMetrics();
        $font = $metrics->getFont('DejaVu Sans');
        $bold = $metrics->getFont('DejaVu Sans', 'bold');
        ksort($starts);
        $starts = array_values($starts) ?: [1];
        $dompdf->getCanvas()->page_script(function (int $page, int $pages, Canvas $c) use ($starts, $copies, $invoice, $font, $bold, $metrics) {
            $k = 0;
            foreach ($starts as $i => $first) {
                if ($first <= $page) {
                    $k = $i;
                }
            }
            $first = $starts[$k];
            $last = ($starts[$k + 1] ?? $pages + 1) - 1;
            self::drawPdfPage($c, $page - $first + 1, $last - $first + 1, $copies[$k] ?? $copies[0], $invoice, $font, $bold, $metrics);
        });

        return $pdf;
    }

    /**
     * What is drawn on each page of a copy (A4: 595 x 842 pt): the copy name in a box at the top right corner; the
     * invoice no and "Page X of Y" (within the copy) at the bottom right; on the copy's last page, the footer line
     * (02/12/2026: the company name and address are no longer in the footer; they are under the title).
     */
    public static function drawPdfPage(Canvas $canvas, int $page, int $pages, string $copy, SalesInvoice $invoice, string $font, string $bold, $metrics): void
    {
        $w = $canvas->get_width();
        $h = $canvas->get_height();
        $green = [0.02, 0.37, 0.27];
        $tw = $metrics->getTextWidth($copy, $bold, 9);
        // the copy name at the top right corner, above the header box, right-aligned with the page margin (03/12/2026: no
        // box around it)
        $canvas->text($w - 28 - $tw, 7, $copy, $bold, 9, $green);
        $text = $invoice->invoice_no.'  ·  Page '.$page.' of '.$pages;
        $canvas->text($w - 28 - $metrics->getTextWidth($text, $font, 7.5), $h - 22, $text, $font, 7.5, [0.42, 0.45, 0.5]);
        self::drawPdfFooter($canvas, $page, $pages, $invoice, $font, $bold);
    }

    /** The footer line, in the 50 pt bottom margin of a copy's last page only. */
    public static function drawPdfFooter(Canvas $canvas, int $page, int $pages, SalesInvoice $invoice, string $font, string $bold): void
    {
        if ($page !== $pages) {
            return;
        }
        $w = $canvas->get_width();
        $h = $canvas->get_height();
        $canvas->line(28, $h - 44, $w - 28, $h - 44, [0.61, 0.64, 0.69], 0.75);
        $canvas->text(28, $h - 36, 'This is a computer generated '.strtolower($invoice->title()).'.', $bold, 6.8, [0.29, 0.33, 0.39]);
    }

    /** Invoice list: all, tax invoices, credit notes, debit notes, cancelled. Paged on the server (P1). */
    public function list(Request $request): View
    {
        $views = ['all' => 'All', 'Sales' => 'Tax invoices', 'Credit' => 'Credit notes', 'Debit' => 'Debit notes', 'cancelled' => 'Cancelled'];
        $view = isset($views[$request->query('view')]) ? $request->query('view') : 'all';
        $query = SalesPage::invoiceSearch($request)->reorder();
        match ($view) {
            'Sales', 'Credit', 'Debit' => $query->where('invoice_type', $view)->where('status', 'Active'),
            'cancelled' => $query->where('status', 'Cancelled'),
            default => null,
        };
        [$sort, $dir] = ListQuery::sort($query, $request, ['date' => 'invoice_date', 'no' => 'invoice_no', 'total' => 'grand_total'], 'desc');

        return view('sales.invoices-list', [
            'rows' => $query->paginate(ListQuery::perPage($request))->withQueryString(),
            'view' => $view, 'views' => $views, 'q' => LookupController::term($request), 'sort' => $sort, 'dir' => $dir,
        ]);
    }

    public function lookup(Request $request): JsonResponse
    {
        return response()->json(SalesPage::invoiceSearch($request)->forPage(LookupController::page(), LookupController::LIMIT)->get()->map(fn (SalesInvoice $i) => [
            'id' => $i->id,
            'label' => $i->invoice_no.' · '.($i->party?->name ?? ''),
            'sub' => $i->title().' · '.Csv::date($i->invoice_date).($i->isCancelled() ? ' · Cancelled' : ''),
            'url' => route('sales.invoices.show', $i),
        ]));
    }

    /** Download CSV: one row per item of the year's invoices, 1,000 invoices at a time, in the order added (C13). */
    public function export(): StreamedResponse
    {
        $headers = ['Invoice no', 'Invoice type', 'Invoice date', 'Status', 'Party name', 'GST no', 'PO no', 'SO no', 'Shipping address', 'Mode of transport',
            'Transporter', 'Vehicle no', 'Distance (km)', 'P&F charges', 'Supply', 'Item no', 'Item description', 'HSN/SAC', 'Quantity', 'Rate', 'Taxable value',
            'CGST', 'SGST', 'IGST', 'Line total', 'Invoice taxable value', 'Invoice GST', 'Grand total', 'Currency'];
        $rows = SalesInvoice::query()->where('unit_id', WorkContext::unit()?->id)->where('financial_year_id', WorkContext::financialYear()->id)
            ->with(['party:id,name,gstin', 'salesOrder:id,so_no,po_number', 'transporter:id,name', 'currency:id,code', 'lines.item:id,item_no,description'])
            ->lazyById(1000)
            ->flatMap(fn (SalesInvoice $i) => $i->lines->map(fn ($l) => [
                $i->invoice_no, $i->invoice_type, Csv::date($i->invoice_date), $i->status, $i->party?->name, $i->party?->gstin, $i->salesOrder?->po_number,
                $i->salesOrder?->so_no, $i->shipping_address, $i->mode_of_transport, $i->transporter?->name, $i->vehicle_no, $i->distance_km, $i->pf_charges,
                $i->supply_type, $l->item?->item_no, $l->item?->description, $l->hsn_code, $l->quantity, $l->rate, $l->taxable_value, $l->cgst_amount,
                $l->sgst_amount, $l->igst_amount, $l->total, $i->taxable_value, number_format((float) $i->cgst_amount + (float) $i->sgst_amount + (float) $i->igst_amount, 2, '.', ''),
                $i->grand_total, $i->currency?->code ?? 'INR',
            ]));

        return Csv::download('sales-invoices-'.now()->format('Y-m-d').'.csv', $headers, $rows);
    }

    /**
     * Party picker data on the invoice: its shipping address, its approved sales orders (PO no), and the supply type and
     * currency the live totals use. Customers only (code review S7).
     */
    public function partyInfo(Party $party): JsonResponse
    {
        abort_unless(in_array($party->type, ['Customer', 'Both'], true), 404);
        $party->loadMissing('currency');

        return response()->json([
            'supply' => Company::current()->gstin ? Gst::supplyType($party, Company::current()) : '',
            'currency' => $party->currency?->code ?? 'INR',
            'shipping_address' => $party->shipping_address ?: $party->billing_address,
            'orders' => SalesPage::approvedOrders($party->id)->map(fn ($label, $id) => ['id' => $id, 'label' => $label])->values(),
            'items_url' => route('sales.items.lookup', ['party' => $party->id]),
        ]);
    }

    /** Customers for the party pickers (first 20 "starts with" matches). ?all=1: every party, for the Item master. */
    public function parties(Request $request): JsonResponse
    {
        $q = LookupController::term($request);
        $query = $request->boolean('all') ? Party::query()->orderBy('name') : Party::customers();
        $company = Company::current();

        return response()->json($query->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('name', 'like', LookupController::prefix($q))
            ->orWhere('gstin', 'like', LookupController::prefix(strtoupper($q)))))
            ->forPage(LookupController::page(), LookupController::LIMIT)->with('currency:id,code')->get(['id', 'name', 'gstin', 'type', 'currency_id'])
            ->map(fn ($p) => ['id' => $p->id, 'label' => $p->name, 'sub' => trim($p->type.' '.($p->gstin ?? '')),
                // For the Sales page while typing: the party's currency and the GST split it gets.
                'data' => ['cur' => $p->currency?->code ?? 'INR', 'supply' => $company->gstin ? Gst::supplyType($p, $company) : '']]));
    }

    /** A customer's sales items for the line pickers (A22), first 20 matching item no, IPN or description. */
    public function items(Request $request): JsonResponse
    {
        $q = LookupController::term($request);
        $party = $request->integer('party') ?: null;

        return response()->json(Item::forSale()->with(['uom:id,code', 'taxStructure', 'currency:id,code'])
            ->where(fn ($w) => $w->whereNull('party_id')->when($party, fn ($p) => $p->orWhere('party_id', $party)))
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('item_no', 'like', LookupController::prefix(strtoupper($q)))
                ->orWhere('internal_item_no', 'like', LookupController::prefix(strtoupper($q)))
                ->orWhere('description', 'like', LookupController::prefix($q))))
            ->orderBy('item_no')->forPage(LookupController::page(), LookupController::LIMIT)->get()
            ->map(fn (Item $i) => ['id' => $i->id, 'label' => $i->pickerLabel(), 'sub' => 'Rate '.rtrim(rtrim((string) $i->price, '0'), '.').' · '.$i->uom?->code,
                'data' => self::itemData($i)]));
    }

    /** What the Sales page needs to show amounts and GST while typing: price, its currency and the GST rates. */
    public static function itemData(Item $i): array
    {
        return ['price' => (string) (float) $i->price, 'cur' => $i->currency?->code ?? 'INR', 'cgst' => (string) (float) $i->taxStructure?->cgst_rate,
            'sgst' => (string) (float) $i->taxStructure?->sgst_rate, 'igst' => (string) (float) $i->taxStructure?->igst_rate];
    }

    public static function blankInvoice(): SalesInvoice
    {
        $inv = new SalesInvoice(['invoice_type' => 'Sales', 'invoice_date' => today(), 'mode_of_transport' => 'Road', 'pf_charges' => 0]);
        $inv->status = 'Active';

        return $inv;
    }

    private function page(Request $request, SalesInvoice $invoice): View
    {
        $order = $request->filled('so') ? SalesOrder::where('unit_id', WorkContext::unit()?->id)->find((int) $request->query('so')) : null;
        if (! $order) {
            $order = SalesPage::orderSearch($request)->first() ?? new SalesOrder(['start_date' => today(), 'revision_no' => '0']);
            $order->status ??= SalesOrder::DRAFT;
        }

        return SalesPage::render($request, $invoice, $order, $request->filled('so') ? 'order' : 'invoice');
    }

    /** Errors of the invoice's rules show on the Tax invoice card (the "invoice" error bag). */
    private static function inBag(callable $fn)
    {
        try {
            return $fn();
        } catch (ValidationException $e) {
            throw $e->errorBag('invoice');
        }
    }

    private function unit(): Unit
    {
        $unit = WorkContext::unit();
        abort_unless($unit, 403, 'No unit is allowed for your user, so you cannot make invoices.');

        return $unit;
    }

    private function authorizeUnit(SalesInvoice $i): void
    {
        abort_unless(in_array($i->unit_id, WorkContext::unitIds(), true), 403);
    }
}
