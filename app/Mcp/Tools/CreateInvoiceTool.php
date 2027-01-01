<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Exceptions\DuplicateInvoiceNumberException;
use App\Mcp\InvoicePresenter;
use App\Models\User;
use App\Services\InvoiceDraftService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('create-invoice')]
#[IsDestructive(false)]
#[Description('Creates a draft invoice; nothing is sent to the client. The app fills in the number, variable symbol, currency, client details and totals. Every call creates a new invoice, so do not repeat it after a success. Give the user the total and "edit_url" for a check, and pass on the "warnings".')]
class CreateInvoiceTool extends Tool
{
    /** Codes of the units the invoice form offers; the PDF translates them. */
    private const UNITS = ['pcs', 'hrs', 'days', 'kg', 'm', 'm²'];

    /** Without VAT. With it the total still has to fit into the column, which takes less than 10 billion. */
    private const MAX_TOTAL = 8_000_000_000;

    public function handle(Request $request, InvoiceDraftService $draftService): Response|ResponseFactory
    {
        $validated = $request->validate([
            'recipient_id' => ['required', 'integer'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*' => ['array'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'max:9999999'],
            'items.*.unit' => ['required', Rule::in(self::UNITS)],
            'items.*.unit_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999'],
            'items.*.vat_code' => ['nullable', 'string', Rule::exists('vat_types', 'code')],
            'issue_date' => ['nullable', 'date_format:Y-m-d'],
            'due_days' => ['nullable', 'integer', 'min:0', 'max:365'],
        ]);

        /** @var User $user */
        $user = $request->user();

        if (! $user->recipients()->whereKey($validated['recipient_id'])->exists()) {
            return Response::error('Client not found. Use list-recipients to find the right "recipient_id".');
        }

        if (array_sum(array_map(fn (array $item): float => $item['quantity'] * $item['unit_price'], $validated['items'])) > self::MAX_TOTAL) {
            return Response::error('The total is too high for an invoice. Ask the user to check the quantities and prices.');
        }

        try {
            $invoice = $draftService->create(
                $user,
                (int) $validated['recipient_id'],
                array_values($validated['items']),
                isset($validated['issue_date']) ? Date::parse($validated['issue_date']) : null,
                isset($validated['due_days']) ? (int) $validated['due_days'] : null,
            );
        } catch (DuplicateInvoiceNumberException $e) {
            return Response::error($e->getMessage());
        }

        return Response::structured([
            ...InvoicePresenter::detail($invoice),
            'warnings' => $user->hasBillingDetails()
                ? []
                : ['The profile of the user lacks the company ID, address or IBAN, so the invoice is incomplete. They can be filled in at ' . route('profile.edit')],
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'recipient_id' => $schema->integer()->description('ID of the client from list-recipients.')->required(),
            'items' => $schema->array()->min(1)->items($schema->object([
                'name' => $schema->string()->description('What is invoiced.')->required(),
                'quantity' => $schema->number()->required(),
                'unit' => $schema->string()->enum(self::UNITS)->description('pcs = pieces, hrs = hours, m = metres.')->required(),
                'unit_price' => $schema->number()->description('Price of one unit without VAT, at most 2 decimal places.')->required(),
                'vat_code' => $schema->string()->description('VAT rate: 23, 19, 5, MIMO (outside VAT) or OSVO (exempt). Leave out to use the default rate from the profile.'),
            ]))->required(),
            'issue_date' => $schema->string()->description('YYYY-MM-DD. Leave out for today.'),
            'due_days' => $schema->integer()->description('Days from the issue date until payment is due. Leave out for ' . InvoiceDraftService::DEFAULT_DUE_DAYS . '.'),
        ];
    }
}
