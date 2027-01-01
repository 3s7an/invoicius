<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Enums\ChatActionStatus;
use App\Mcp\RecipientFields;
use App\Mcp\Tools\CreateInvoiceTool;
use App\Mcp\Tools\CreateRecipientTool;
use App\Mcp\Tools\SetInvoiceDesignTool;
use App\Mcp\Tools\UpdateInvoiceStatusTool;
use App\Mcp\Tools\UpdateRecipientTool;
use App\Models\ChatAction;
use App\Models\Recipient;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Approvals\Approval;
use Laravel\Ai\Tools\Request;
use Laravel\Mcp\Server\Tool;
use RuntimeException;
use Throwable;

/**
 * A tool that changes data. It runs only after the user confirms it on a card, and never twice.
 */
class ConfirmedMcpTool extends SafeMcpTool
{
    public const ERROR = 'The app could not finish the action. Tell the user to check whether the change was saved.';

    /** The server stopped in the middle of the action, so nobody knows how it ended. */
    public const UNKNOWN_RESULT = 'This action has already been started once and its result is not known. Do not repeat it. Tell the user to check the invoices or clients in the app.';

    /** The change was made, but the server stopped before the details of it were saved. */
    public const LOST_RESULT = 'This action is done, only its details were lost. Do not repeat it. Tell the user to find the result in the app.';

    /** Another change confirmed at the same time has changed this one. */
    public const CHANGED_RESULT = 'This action was not done: another change the user has just confirmed makes it different from what they saw. If it still makes sense, call the tool again, so they can confirm the new details.';

    /**
     * Tools that only write to the database, so they can be tried and rolled back. Never add one that sends
     * an e-mail or calls another service: a preview runs before the user confirms anything.
     */
    private const PREVIEWABLE = [
        CreateInvoiceTool::class,
        CreateRecipientTool::class,
        UpdateRecipientTool::class,
        UpdateInvoiceStatusTool::class,
        SetInvoiceDesignTool::class,
    ];

    /** @var array<string, string> answers to calls that have nothing to confirm, by the ID of the call */
    private array $refused = [];

    /**
     * @param list<string> $waitingCallIds calls the user is just answering
     * @param (Closure(string): bool)|null $isAsShown whether the call would still do what its card showed
     */
    public function __construct(
        Tool $tool,
        private readonly ?string $conversationId = null,
        private readonly array $waitingCallIds = [],
        private readonly ?Closure $isAsShown = null,
    ) {
        parent::__construct($tool);
    }

    /** The MCP server wants an agreement in the conversation; here the card asks, and asking twice would be annoying. */
    public function description(): string
    {
        return parent::description() . ' IMPORTANT, this replaces anything above about asking: in this app call the tool right away. The app itself shows the details to the user and runs the tool only after they confirm.';
    }

    /**
     * What the tool would do, without doing it.
     *
     * @param array<string, mixed> $arguments
     * @return array<string, mixed>|string|null data as the tool returns it, or a text saying what is wrong; null if it cannot be tried
     */
    public function preview(array $arguments): array|string|null
    {
        if (! in_array($this->tool::class, self::PREVIEWABLE, true)) {
            return null;
        }

        DB::beginTransaction();

        try {
            $result = parent::handle(new Request($arguments));
        } catch (ValidationException $exception) {
            return implode(' ', $exception->validator->errors()->all());
        } catch (Throwable) {
            // Already reported. Nothing was saved, so the text about checking the change would be wrong here.
            return parent::ERROR;
        } finally {
            DB::rollBack();
            $user = Auth::user();
            if ($user instanceof User) {
                // The tool may have changed this object too, for example the design of invoices.
                $user->refresh();
            }
        }

        $data = json_decode($result, true);

        return is_array($data) ? $data : $result;
    }

    /**
     * Why there is nothing to confirm, in words for the model.
     *
     * @param array<string, mixed>|string|null $preview
     */
    public function reasonNotToRun(array|string|null $preview): ?string
    {
        return match (true) {
            is_string($preview) => $preview,
            $preview === null => null,
            // The client exists already, nothing would be created.
            ($preview['created'] ?? null) === false => (string) json_encode($preview, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            $this->changesNothing($preview) => 'Nothing would change, the details are the same already. Tell it to the user.',
            default => null,
        };
    }

    public function handle(Request $request): string
    {
        $callId = (string) $request->toolCallId();

        if (isset($this->refused[$callId])) {
            return $this->refused[$callId];
        }

        if ($this->conversationId === null || ! in_array($callId, $this->waitingCallIds, true)) {
            throw new RuntimeException('The user has not confirmed this action.');
        }

        if ($this->isAsShown !== null && ! ($this->isAsShown)($callId)) {
            return self::CHANGED_RESULT;
        }

        // The record comes before the change, so a second confirmation finds it even while the first one still runs.
        try {
            $isFirst = ChatAction::query()->insertOrIgnore([
                'user_id' => Auth::id(),
                'conversation_id' => $this->conversationId,
                'tool_call_id' => $callId,
                'tool' => $this->name(),
                'status' => ChatActionStatus::Started->value,
                'created_at' => now(),
                'updated_at' => now(),
            ]) === 1;
        } catch (Throwable $exception) {
            $this->reportSafely($exception);

            throw new RuntimeException(self::ERROR);
        }

        if (! $isFirst) {
            return self::UNKNOWN_RESULT;
        }

        try {
            $result = parent::handle($request);
        } catch (Throwable $exception) {
            $this->finish($callId, ChatActionStatus::Failed);

            throw $exception;
        }

        $this->finish($callId, is_array(json_decode($result, true)) ? ChatActionStatus::Done : ChatActionStatus::Failed);

        return $result;
    }

    protected function needsApproval(Request $request): Approval|bool
    {
        $callId = (string) $request->toolCallId();

        // The card is already on the screen. If the data changed since, the tool itself says so after the answer.
        if (in_array($callId, $this->waitingCallIds, true)) {
            return true;
        }

        // A card with wrong details makes no sense, so the model gets the reason right away and can correct them.
        $answer = $this->reasonNotToRun($this->preview($request->toArray()));

        if ($answer === null) {
            return true;
        }

        $this->refused[$callId] = $answer;

        return false;
    }

    /**
     * @param array<string, mixed> $preview
     */
    private function changesNothing(array $preview): bool
    {
        return match ($this->tool::class) {
            UpdateInvoiceStatusTool::class => $preview['previous_status'] === $preview['invoice']['status'],
            SetInvoiceDesignTool::class => $preview['previous_design'] === $preview['design'],
            UpdateRecipientTool::class => $this->isSameRecipient($preview['recipient']),
            default => false,
        };
    }

    /**
     * @param array<string, mixed> $recipient
     */
    private function isSameRecipient(array $recipient): bool
    {
        $current = Recipient::forUser((int) Auth::id())->findOrFail($recipient['id']);

        foreach (RecipientFields::ALL as $name) {
            // Strictly: for == the postcodes 4001 and 04001 are the same number.
            if ($recipient[$name] !== $current->{$name}) {
                return false;
            }
        }

        return true;
    }

    private function finish(string $callId, ChatActionStatus $status): void
    {
        try {
            ChatAction::query()
                ->where('conversation_id', $this->conversationId)
                ->where('tool_call_id', $callId)
                ->update(['status' => $status->value]);
        } catch (Throwable $exception) {
            // The change itself is done, so the user has to get its real result.
            $this->reportSafely($exception);
        }
    }
}
