<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Recipient;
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

#[Name('list-recipients')]
#[IsReadOnly]
#[Description('Lists the clients (recipients of invoices) of the user, or finds them by name or company ID (IČO). Returns at most 20 clients; "total" says how many match.')]
class ListRecipientsTool extends Tool
{
    private const LIMIT = 20;

    public function handle(Request $request): ResponseFactory
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $query = Recipient::forUser($request->user()->getAuthIdentifier())
            ->when($validated['search'] ?? null, function (Builder $query, string $search): void {
                $pattern = '%' . addcslashes($search, '%_\\') . '%';

                $query->where(fn (Builder $match) => $match
                    ->where('company_name', 'like', $pattern)
                    ->orWhere('name', 'like', $pattern)
                    ->orWhere('ico', 'like', $pattern));
            });

        return Response::structured([
            'total' => $query->count(),
            'recipients' => $query
                ->orderBy('company_name')
                ->orderBy('name')
                ->limit(self::LIMIT)
                ->get(['id', 'company_name', 'name', 'ico', 'city'])
                ->toArray(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()
                ->description('Part of the company name, the contact name or the company ID (IČO). Leave out to list all clients.'),
        ];
    }
}
