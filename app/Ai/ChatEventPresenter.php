<?php

declare(strict_types=1);

namespace App\Ai;

use App\Ai\Agents\BobAgent;
use App\Ai\Tools\ConfirmedMcpTool;
use App\DTOs\Chat\ChatActionData;
use App\DTOs\Chat\ChatCardData;
use App\DTOs\Chat\ChatCardFieldData;
use App\DTOs\Chat\ChatCardItemData;
use App\DTOs\Chat\ChatCardTotalsData;
use App\DTOs\Chat\ChatLinkData;
use App\DTOs\Chat\ChatMessageData;
use App\Enums\ChatActionStatus;
use App\Mcp\RecipientFields;
use App\Models\Recipient;
use App\Models\User;
use Laravel\Ai\Approvals\PendingApproval;
use Laravel\Ai\Models\ConversationMessage;
use Laravel\Ai\Streaming\Events\StreamEvent;
use Laravel\Ai\Streaming\Events\TextDelta;
use Laravel\Ai\Streaming\Events\ToolApprovalRequest;
use Laravel\Ai\Streaming\Events\ToolCall;
use Laravel\Ai\Streaming\Events\ToolResult;

/**
 * Turns what the agent does into what the panel shows: events, cards and finished actions.
 *
 * @phpstan-type ChatEvent array<string, mixed>
 */
class ChatEventPresenter
{
    /** Tells apart two clients with the same name. */
    private const IDENTITY = ['city', 'ico'];

    /**
     * @param list<string> $answeredCallIds calls the user has just answered on a card
     * @return list<ChatEvent>
     */
    public function events(StreamEvent $event, User $user, array $answeredCallIds): array
    {
        if ($event instanceof TextDelta) {
            return [['type' => 'text', 'delta' => $event->delta]];
        }

        if ($event instanceof ToolCall) {
            return [['type' => 'tool', 'tool' => $event->toolCall->name]];
        }

        if ($event instanceof ToolApprovalRequest) {
            return array_values($event->pendingApprovals
                ->map(fn (PendingApproval $approval): array => ['type' => 'approval', 'card' => $this->card($approval, $user)])
                ->all());
        }

        if ($event instanceof ToolResult) {
            $result = $event->toolResult;
            $action = $this->action(
                $result->id,
                $result->name,
                $result->result,
                denied: $result->denied,
                confirmed: in_array($result->id, $answeredCallIds, true),
            );

            return $action === null ? [] : [['type' => 'action', 'action' => $action]];
        }

        return [];
    }

    public function message(ConversationMessage $message, bool $isLast): ChatMessageData
    {
        $actions = [];

        foreach ($message->steps ?? [] as $step) {
            foreach ($step['tool_calls'] ?? [] as $call) {
                $confirmed = array_key_exists('approval_reason', $call);
                $answered = array_key_exists('result', $call);

                // The last message shows these as cards. Anywhere else the user wrote something instead of answering.
                if ($confirmed && ! $answered && $isLast) {
                    continue;
                }

                $actions[] = $this->action(
                    $call['id'],
                    $call['name'],
                    $call['result'] ?? null,
                    denied: ! $answered || ($call['denied'] ?? false),
                    confirmed: $confirmed,
                );
            }
        }

        return new ChatMessageData(
            id: $message->id,
            role: $message->role === 'user' ? 'user' : 'assistant',
            text: (string) $message->content,
            actions: array_values(array_filter($actions)),
        );
    }

    public function card(PendingApproval $approval, User $user): ChatCardData
    {
        $tool = BobAgent::make()->confirmedTool($approval->tool);
        $preview = $tool?->preview($approval->arguments);

        $card = match (is_array($preview) ? $approval->tool : null) {
            'create-invoice' => $this->invoiceCard($approval, $preview),
            'create-recipient' => new ChatCardData($approval->id, $approval->tool, $this->recipientFields($preview['recipient'])),
            'update-recipient' => $this->recipientChangesCard($approval, $preview, $user),
            'update-invoice-status' => new ChatCardData($approval->id, $approval->tool, [
                new ChatCardFieldData('number', $preview['invoice']['number']),
                new ChatCardFieldData('recipient', $preview['invoice']['recipient_name']),
                new ChatCardFieldData('status', $preview['invoice']['status'], $preview['previous_status'], changed: true),
            ]),
            'set-invoice-design' => new ChatCardData($approval->id, $approval->tool, [
                new ChatCardFieldData('design', $preview['design'], $preview['previous_design'], changed: true),
            ]),
            // Details that stopped being valid, or a new tool nobody has prepared a card for yet.
            default => new ChatCardData($approval->id, $approval->tool, is_string($preview) ? [] : $this->plainFields($approval->arguments)),
        };

        return $card->sealed(
            outdated: $tool?->reasonNotToRun($preview) !== null,
            // An invoice belongs to the same client even if another card has just moved them to a new city.
            informative: $approval->tool === 'create-invoice' ? self::IDENTITY : [],
        );
    }

    /**
     * @param array<string, mixed> $invoice
     */
    private function invoiceCard(PendingApproval $approval, array $invoice): ChatCardData
    {
        return new ChatCardData(
            id: $approval->id,
            tool: $approval->tool,
            fields: [
                new ChatCardFieldData('recipient', $invoice['recipient_name']),
                ...$this->identity($invoice['recipient']),
                new ChatCardFieldData('issue_date', $invoice['issue_date']),
                new ChatCardFieldData('due_date', $invoice['due_date']),
            ],
            items: array_map(fn (array $item): ChatCardItemData => new ChatCardItemData(
                name: $item['name'],
                quantity: (float) $item['quantity'],
                unit: $item['unit'],
                unitPrice: (float) $item['unit_price_without_vat'],
                vatCode: $item['vat_code'],
                totalWithVat: (float) $item['total_with_vat'],
            ), $invoice['items']),
            totals: new ChatCardTotalsData(
                withoutVat: (float) $invoice['total_without_vat'],
                vat: (float) $invoice['vat'],
                total: (float) $invoice['total'],
                currency: (string) $invoice['currency'],
            ),
            incompleteProfile: $invoice['warnings'] !== [],
        );
    }

    /**
     * @param array<string, mixed> $preview
     */
    private function recipientChangesCard(PendingApproval $approval, array $preview, User $user): ChatCardData
    {
        $current = Recipient::forUser($user->id)->findOrFail($preview['recipient']['id']);
        $changes = [];

        foreach (RecipientFields::ALL as $name) {
            $new = $preview['recipient'][$name];

            if ($new !== $current->{$name}) {
                $changes[$name] = new ChatCardFieldData($name, $new, $current->{$name}, changed: true);
            }
        }

        return new ChatCardData($approval->id, $approval->tool, [
            new ChatCardFieldData('recipient', $current->company_name ?? $current->name),
            ...$this->identity(array_diff_key($current->only(self::IDENTITY), $changes)),
            ...array_values($changes),
        ]);
    }

    /**
     * @param array<string, mixed> $recipient
     * @return list<ChatCardFieldData>
     */
    private function identity(array $recipient): array
    {
        $fields = [];

        foreach (self::IDENTITY as $name) {
            if (filled($recipient[$name] ?? null)) {
                $fields[] = new ChatCardFieldData($name, $recipient[$name]);
            }
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $recipient
     * @return list<ChatCardFieldData>
     */
    private function recipientFields(array $recipient): array
    {
        $fields = [];

        foreach (RecipientFields::ALL as $name) {
            if (filled($recipient[$name])) {
                $fields[] = new ChatCardFieldData($name, $recipient[$name]);
            }
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $arguments
     * @return list<ChatCardFieldData>
     */
    private function plainFields(array $arguments): array
    {
        $fields = [];

        foreach ($arguments as $name => $value) {
            $fields[] = new ChatCardFieldData($name, is_scalar($value) ? (string) $value : (string) json_encode($value, JSON_UNESCAPED_UNICODE));
        }

        return $fields;
    }

    /**
     * Only confirmed changes and ready PDFs are shown; the rest, such as searching, is up to Bob to describe.
     */
    private function action(string $callId, string $tool, mixed $result, bool $denied, bool $confirmed): ?ChatActionData
    {
        if (! $confirmed && $tool !== 'get-invoice-pdf') {
            return null;
        }

        $data = is_string($result) ? json_decode($result, true) : null;

        if (is_array($data)) {
            return new ChatActionData($callId, $tool, ChatActionStatus::Done, $this->subject($data), $this->links($data));
        }

        if (! $confirmed) {
            return null;
        }

        return new ChatActionData($callId, $tool, match (true) {
            $denied => ChatActionStatus::Cancelled,
            $result === ConfirmedMcpTool::LOST_RESULT => ChatActionStatus::Done,
            $result === ConfirmedMcpTool::UNKNOWN_RESULT => ChatActionStatus::Started,
            default => ChatActionStatus::Failed,
        }, null, []);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function subject(array $data): ?string
    {
        return $data['number']
            ?? $data['invoice']['number']
            ?? $data['recipient']['company_name']
            ?? $data['recipient']['name']
            ?? $data['design']
            ?? null;
    }

    /**
     * @param array<string, mixed> $data
     * @return list<ChatLinkData>
     */
    private function links(array $data): array
    {
        $links = [];

        if (isset($data['edit_url'])) {
            $links[] = new ChatLinkData(isset($data['number']) ? 'invoice' : 'recipient', $data['edit_url']);
        }

        if (isset($data['invoice']['id'])) {
            $links[] = new ChatLinkData('invoice', route('invoices.edit', $data['invoice']['id']));
        }

        if (isset($data['pdf_url'])) {
            $links[] = new ChatLinkData('pdf', $data['pdf_url']);
        }

        return $links;
    }
}
