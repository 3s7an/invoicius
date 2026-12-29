<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\RecipientFields;
use App\Models\Recipient;
use App\Services\RecipientService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('create-recipient')]
#[IsDestructive(false)]
#[Description('Creates a client. Check with list-recipients first that the client does not exist yet. If there already is a client with the same company ID (IČO), returns that one unchanged with "created": false. Never guess missing details, ask the user for them.')]
class CreateRecipientTool extends Tool
{
    public function handle(Request $request, RecipientService $recipientService): ResponseFactory
    {
        $request->merge(RecipientFields::normalize($request->all(RecipientFields::ALL)));

        $validated = $request->validate(RecipientFields::rules(), RecipientFields::MESSAGES);

        $userId = (int) $request->user()->getAuthIdentifier();
        $companyId = $validated['ico'] ?? null;
        $existing = $companyId === null
            ? null
            : Recipient::find($recipientService->idsByCompanyId($userId, [$companyId])[$companyId] ?? null);
        $recipient = $existing ?? $recipientService->createForUser($userId, $validated);

        return Response::structured([
            'created' => $existing === null,
            'recipient' => RecipientFields::present($recipient),
            'edit_url' => route('recipients.edit', $recipient),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        $fields = RecipientFields::schema($schema);

        foreach (['street', 'street_num', 'city', 'zip', 'state'] as $field) {
            $fields[$field]->required();
        }

        return $fields;
    }
}
