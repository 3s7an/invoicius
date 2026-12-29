<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Enums\InvoiceDesign;
use App\Models\User;
use App\Services\ProfileService;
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

#[Name('set-invoice-design')]
#[IsIdempotent]
#[Description('Changes the look of invoice PDFs in the profile. It applies to ALL invoices, including older ones; a single invoice cannot have its own design. Tell the user this and call the tool only after they agree.')]
class SetInvoiceDesignTool extends Tool
{
    public function handle(Request $request, ProfileService $profileService): ResponseFactory
    {
        $validated = $request->validate([
            'design' => ['required', Rule::enum(InvoiceDesign::class)],
        ]);

        /** @var User $user */
        $user = $request->user();
        $previous = $user->invoice_design;

        $profileService->updateDetails($user, ['invoice_design' => $validated['design']]);

        return Response::structured([
            'previous_design' => $previous->value,
            'design' => $user->invoice_design->value,
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'design' => $schema->string()
                ->enum(InvoiceDesign::values())
                ->description('Slovak names in the app: clean = Čistá, header = Zelená hlavička, receipt = Bloček, panel = Bočný panel, classic = Klasika, big_total = Veľká suma.')
                ->required(),
        ];
    }
}
