<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\InvoicePdfService;
use Spatie\LaravelPdf\PdfBuilder;

/**
 * Downloads an invoice through a short-lived link from the MCP server, without signing in.
 */
class SignedInvoicePdfController extends Controller
{
    public function __invoke(int $invoiceId, InvoicePdfService $pdfService): PdfBuilder
    {
        // The issuer is missing once the account is deleted.
        $invoice = Invoice::whereHas('user')->findOrFail($invoiceId);

        return $pdfService->getPdfDownloadResponse($invoice);
    }
}
