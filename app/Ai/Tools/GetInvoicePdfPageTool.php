<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Models\Invoice;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * The chat's version of get-invoice-pdf. The user is signed in, so the link does not have to be public or expire.
 */
#[Name('get-invoice-pdf')]
#[IsReadOnly]
#[Description('Shows the user a button for downloading the PDF of an invoice. The look follows the design set in the profile.')]
class GetInvoicePdfPageTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate(['id' => ['required', 'integer']]);
        $invoice = Invoice::forUser($request->user()->getAuthIdentifier())->find($validated['id']);

        if ($invoice === null) {
            return Response::error('Invoice not found. Use list-invoices to find it.');
        }

        return Response::structured([
            'number' => $invoice->number,
            'pdf_url' => route('invoices.pdf', $invoice),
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
