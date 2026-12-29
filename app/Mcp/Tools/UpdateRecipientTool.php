<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\RecipientFields;
use App\Models\Recipient;
use App\Services\RecipientService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Arr;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('update-recipient')]
#[IsIdempotent]
#[Description('Changes details of an existing client. Send only the details to change, the others stay as they are; an empty text deletes the detail. Existing invoices keep the old details. To fill in a missing DIČ or IČ DPH, find them with lookup-company first. Show the changes to the user and call this only after they agree. Never guess details.')]
class UpdateRecipientTool extends Tool
{
    public function handle(Request $request, RecipientService $recipientService): Response|ResponseFactory
    {
        $id = $request->validate(['id' => ['required', 'integer']])['id'];
        $recipient = Recipient::forUser((int) $request->user()->getAuthIdentifier())->find($id);

        if ($recipient === null) {
            return Response::error('Client not found. Use list-recipients to find it.');
        }

        $changes = RecipientFields::normalize($request->all(RecipientFields::ALL));

        if ($changes === []) {
            return Response::error('Send at least one detail to change.');
        }

        $rules = Arr::only(RecipientFields::rules(), array_keys($changes));

        if (array_key_exists('name', $changes)) {
            // Deleting the person's name must not leave the client without any name.
            $rules['company_name'] = RecipientFields::rules()['company_name'];
        }

        // The rules need the current details too, for example to know whether any name is left.
        $request->merge([...$recipient->only(RecipientFields::ALL), ...$changes]);
        $validated = $request->validate($rules, RecipientFields::MESSAGES);

        return Response::structured([
            'recipient' => RecipientFields::present($recipientService->update($recipient, $validated)),
            'edit_url' => route('recipients.edit', $recipient),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('ID of the client from list-recipients.')->required(),
            ...RecipientFields::schema($schema),
        ];
    }
}
