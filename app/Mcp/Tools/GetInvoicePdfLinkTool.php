<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Invoice;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\URL;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * The public server's version of get-invoice-pdf. The local one saves the file, see GetInvoicePdfTool.
 */
#[Name('get-invoice-pdf')]
#[IsReadOnly]
#[Description('Returns a link for downloading the PDF of an invoice. The link works for 10 minutes and for anyone who has it, without signing in, so give it only to the user and tell them when it expires. The look follows the design set in the profile.')]
class GetInvoicePdfLinkTool extends Tool
{
    private const VALID_MINUTES = 10;

    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate(['id' => ['required', 'integer']]);
        $invoice = Invoice::forUser($request->user()->getAuthIdentifier())->find($validated['id']);

        if ($invoice === null) {
            return Response::error('Invoice not found. Use list-invoices to find it.');
        }

        $expiresAt = now()->addMinutes(self::VALID_MINUTES);

        return Response::structured([
            'number' => $invoice->number,
            'url' => URL::temporarySignedRoute('invoices.shared-pdf', $expiresAt, ['invoiceId' => $invoice->id]),
            'expires_at' => $expiresAt->toIso8601String(),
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
