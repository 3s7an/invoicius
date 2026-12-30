<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Enums\InvoiceStatusCode;
use App\Mcp\InvoicePresenter;
use App\Models\Invoice;
use App\Models\InvoiceStatus;
use App\Services\InvoiceService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('update-invoice-status')]
#[IsIdempotent]
#[Description('Marks an invoice as sent or paid. It only changes the status, nothing is sent to the client. If several invoices could be meant, ask the user which one. The app marks invoices as overdue by itself, and an invoice cannot be returned to draft here.')]
class UpdateInvoiceStatusTool extends Tool
{
    /** Drafts can be edited, so returning a sent invoice to draft is left to the app. */
    private const ALLOWED = [InvoiceStatusCode::Sent->value, InvoiceStatusCode::Paid->value];

    public function handle(Request $request, InvoiceService $invoiceService): Response|ResponseFactory
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
            'status' => ['required', Rule::in(self::ALLOWED)],
        ]);

        $invoice = Invoice::forUser($request->user()->getAuthIdentifier())
            ->with(['invoiceStatus', 'currency'])
            ->find($validated['id']);

        if ($invoice === null) {
            return Response::error('Invoice not found. Use list-invoices to find it.');
        }

        $previous = $invoice->invoiceStatus?->code;
        $status = InvoiceStatus::where('code', $validated['status'])->firstOrFail();

        $invoiceService->updateStatus($invoice, $status->id);

        return Response::structured([
            'previous_status' => $previous,
            'invoice' => InvoicePresenter::summary($invoice->load('invoiceStatus')),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('ID of the invoice from list-invoices.')->required(),
            'status' => $schema->string()->enum(self::ALLOWED)->required(),
        ];
    }
}
