<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Invoice;
use App\Services\InvoicePdfService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

/**
 * Returns a path on this computer, so only the local server has it. The public one has GetInvoicePdfLinkTool.
 */
#[Name('get-invoice-pdf')]
#[IsDestructive(false)]
#[Description('Saves the PDF of an invoice on this computer and returns the path to the file. The look follows the design set in the profile.')]
class GetInvoicePdfTool extends Tool
{
    public function handle(Request $request, InvoicePdfService $pdfService): Response|ResponseFactory
    {
        $validated = $request->validate(['id' => ['required', 'integer']]);
        $userId = $request->user()->getAuthIdentifier();
        $invoice = Invoice::forUser($userId)->find($validated['id']);

        if ($invoice === null) {
            return Response::error('Invoice not found. Use list-invoices to find it.');
        }

        return Response::structured([
            'number' => $invoice->number,
            'path' => $pdfService->saveToDisk($invoice, "mcp/{$userId}"),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('ID of the invoice from list-invoices.')->required(),
        ];
    }
}
