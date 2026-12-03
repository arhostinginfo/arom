<?php

namespace App\Support;

use App\Models\SalesInvoice;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Sample QR code on the tax invoice PDF (03/12/2026). Until the invoice is registered on the GST e-invoice portal (which
 * returns the signed IRN QR), it carries the same summary fields as the e-invoice QR: seller and buyer GSTIN, document
 * no, type and date, invoice value, item count and main HSN. Replace text() with the portal's signed QR when IRN comes.
 */
class InvoiceQr
{
    /** The text the QR code holds, one "Field: value" per line. */
    public static function text(SalesInvoice $inv, ?string $sellerGstin): string
    {
        $mainHsn = $inv->lines->sortByDesc(fn ($l) => (float) $l->taxable_value)->first()?->hsn_code;

        return implode("\n", [
            'SellerGstin: '.($sellerGstin ?: '-'),
            'BuyerGstin: '.($inv->party?->gstin ?: 'URP'),
            'DocNo: '.$inv->invoice_no,
            'DocTyp: '.match ($inv->invoice_type) { 'Credit' => 'CRN', 'Debit' => 'DBN', default => 'INV' },
            'DocDt: '.$inv->invoice_date?->format('d/m/Y'),
            'TotInvVal: '.number_format((float) $inv->grand_total, 2, '.', ''),
            'ItemCnt: '.$inv->lines->count(),
            'MainHsnCode: '.($mainHsn ?: '-'),
        ]);
    }

    /** A PNG data URI of the QR code, or null where PHP's GD extension is off (the PDF then prints without it). */
    public static function dataUri(SalesInvoice $inv, ?string $sellerGstin): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        return rescue(fn () => (new QRCode(new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG, // a PNG (image/png data URI) that dompdf draws
            'eccLevel' => EccLevel::M,
            'scale' => 5,
            'quietzoneSize' => 1,
            'outputBase64' => true,
        ])))->render(self::text($inv, $sellerGstin)), null, false);
    }
}
