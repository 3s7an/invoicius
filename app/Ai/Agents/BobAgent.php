<?php

declare(strict_types=1);

namespace App\Ai\Agents;

use App\Ai\Middleware\WatchStep;
use App\Ai\Tools\ConfirmedMcpTool;
use App\Ai\Tools\GetInvoicePdfPageTool;
use App\Ai\Tools\SafeMcpTool;
use App\Mcp\Servers\InvoiciusServer;
use App\Mcp\Tools\GetInvoicePdfLinkTool;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Auth;
use Laravel\Ai\Attributes\CacheInstructions;
use Laravel\Ai\Attributes\CacheMessages;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Attributes\RepairToolCalls;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasMiddleware;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;
use Laravel\Mcp\Server\Tool;

/**
 * Bob, the assistant in the app. He has the tools and rules of the MCP server, but every change waits for a card.
 */
#[Provider(Lab::OpenRouter)]
#[MaxSteps(10)]
#[MaxTokens(3000)]
#[Timeout(45)]
#[CacheInstructions]
#[CacheMessages]
#[RepairToolCalls]
class BobAgent implements Agent, Conversational, HasMiddleware, HasProviderOptions, HasTools
{
    use Promptable, RemembersConversations;

    /** @var list<string> */
    private array $answeredCallIds = [];

    /** @var (Closure(string): bool)|null */
    private ?Closure $isAsShown = null;

    private ?WatchStep $watch = null;

    public function instructions(): string
    {
        $today = today();
        $user = Auth::user();
        $currency = ($user instanceof User ? $user->mainCurrency()?->symbol : null) ?? '€';
        $language = app()->getLocale() === 'en' ? 'English' : 'Slovak';

        return InvoiciusServer::INSTRUCTIONS . "\n\n" . <<<TEXT
            You are Bob, the assistant inside the app. You only help with invoices and clients in Invoicius; politely decline anything else.

            - Call a tool that changes something as soon as you have all the details. The app then shows the user a card with the details and waits until they confirm it. So never ask for agreement in the text, not even when the user corrects or changes a request, even if the description of a tool says to, and do not repeat the details from the card.
            - Nothing has changed until the tool returns a result. Never say that something is done before that.
            - Make one change at a time. Create a missing client first and the invoice after that.
            - One price for a piece of work without a quantity means 1 piece. Without a VAT rate use the default one from the profile. Do not ask about these, the user sees them on the card.
            - New invoices are always in {$currency}. If the user wants another currency, do not create the invoice: say that you cannot, and that they can choose the currency in the invoice form in the app.
            - After a change say in one short sentence what was done, with no amounts, prices, VAT or dates, because the user has just seen them on the card. It is enough to say for whom the invoice is and that it is a draft. Mention missing details in the profile only the first time.
            - Unpaid invoices are those with the status "sent" and also "overdue", so look for both. Drafts were not sent to anyone; when you sum up invoices, say how much of it are drafts.
            - Some things you cannot do. Users delete or edit an invoice, and delete a client, themselves in the lists of invoices and clients, whatever the status. The app does not send e-mails: users download the PDF and send it on their own. It has no credit notes or corrective invoices. Do not offer or guess anything else about the app.
            - The app shows buttons for opening and downloading what you created or found, so do not write links.
            - Write short answers in plain words, without headings and tables. Do not mention tools, IDs or other technical details.
            - Write answers and names of items in the language of the last message of the user, whatever the language of the data is. If it is not clear, use {$language}. In Slovak use the formal "vy".
            - Today is {$today->format('l')}, {$today->toDateString()}.
            TEXT;
    }

    /**
     * @return list<SafeMcpTool>
     */
    public function tools(): iterable
    {
        return array_map(function (string $class): SafeMcpTool {
            /** @var Tool $tool */
            $tool = resolve($class === GetInvoicePdfLinkTool::class ? GetInvoicePdfPageTool::class : $class);

            // Anything not marked as read-only needs a confirmation, so a new tool is safe even if nobody thinks of the chat.
            return ($tool->annotations()['readOnlyHint'] ?? false) === true
                ? new SafeMcpTool($tool)
                : new ConfirmedMcpTool($tool, $this->currentConversation(), $this->answeredCallIds, $this->isAsShown);
        }, InvoiciusServer::TOOLS);
    }

    public function confirmedTool(string $name): ?ConfirmedMcpTool
    {
        foreach ($this->tools() as $tool) {
            if ($tool instanceof ConfirmedMcpTool && $tool->name() === $name) {
                return $tool;
            }
        }

        return null;
    }

    /**
     * @param list<string> $callIds
     * @param Closure(string): bool $isAsShown see ConfirmedMcpTool
     */
    public function answering(array $callIds, Closure $isAsShown): static
    {
        $this->answeredCallIds = $callIds;
        $this->isAsShown = $isAsShown;

        return $this;
    }

    /**
     * Can end every call of the model. A change that is already running always finishes.
     */
    public function watchedBy(WatchStep $watch): static
    {
        $this->watch = $watch;

        return $this;
    }

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return $this->watch === null ? [] : [$this->watch];
    }

    /**
     * @return array<string, mixed>
     */
    public function providerOptions(Lab|string $provider): array
    {
        return [
            // Only companies that do not keep the data for training.
            'provider' => ['data_collection' => 'deny'],
            'reasoning' => ['effort' => 'low'],
        ];
    }

    /** The app ends a conversation earlier; cutting its start off would lose the calls waiting for a confirmation. */
    protected function maxConversationMessages(): int
    {
        return 1000;
    }
}
