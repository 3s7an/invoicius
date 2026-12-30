<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\InvoicePresenter;
use App\Models\Invoice;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get-invoice')]
#[IsReadOnly]
#[Description('Returns one invoice with its items, client and links to the app. Find it by "id" or by the exact "number".')]
class GetInvoiceTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'id' => ['nullable', 'required_without:number', 'integer'],
            'number' => ['nullable', 'string', 'max:50'],
        ]);

        $invoice = Invoice::forUser($request->user()->getAuthIdentifier())
            ->when($validated['id'] ?? null, fn (Builder $query, int $id) => $query->whereKey($id))
            ->when($validated['number'] ?? null, fn (Builder $query, string $number) => $query->where('number', $number))
            ->first();

        if ($invoice === null) {
            return Response::error('Invoice not found. Use list-invoices to find it.');
        }

        return Response::structured(InvoicePresenter::detail($invoice));
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()
                ->description('ID of the invoice from list-invoices.'),
            'number' => $schema->string()
                ->description('Exact invoice number, for example 20261228-2.'),
        ];
    }
}
