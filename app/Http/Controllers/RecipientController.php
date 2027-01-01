<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Output\RecipientData;
use App\Services\RecipientService;
use App\Http\Requests\StoreRecipientRequest;
use App\Http\Requests\UpdateRecipientRequest;
use App\Models\Recipient;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RecipientController extends Controller
{
    public function __construct(
        private readonly RecipientService $recipientService,
    ) {
    }

    public function index(Request $request): Response
    {
        return Inertia::render('Recipients/Index', $this->indexProps($request->user()));
    }

    /**
     * @return array<string, mixed>
     */
    private function indexProps(User $user): array
    {
        return [
            'recipients'      => $this->recipientService->listForUser($user->id)->map(RecipientData::fromModel(...))->all(),
            'currency_symbol' => $user->mainCurrency()->symbol ?? '€',
        ];
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Recipients/Index', [
            ...$this->indexProps($request->user()),
            'creating' => true,
            'from_first_steps' => $request->boolean('from_first_steps'),
        ]);
    }

    public function store(StoreRecipientRequest $request): RedirectResponse
    {
        $recipient = $this->recipientService->createForUser(
            $request->user()->id,
            $request->validated()
        );

        if ($request->boolean('from_invoice')) {
            return to_route('invoices.create', ['created_recipient_id' => $recipient->id])
                ->with('success', __('messages.recipient_created'));
        }

        // One of the first steps on the dashboard, which continue there.
        return to_route($request->boolean('from_first_steps') ? 'dashboard' : 'recipients.index')
            ->with('success', __('messages.recipient_created'));
    }

    public function edit(Request $request, Recipient $recipient): Response
    {
        $this->authorize('update', $recipient);

        return Inertia::render('Recipients/Index', [
            ...$this->indexProps($request->user()),
            'editing_recipient' => RecipientData::fromModel($recipient),
        ]);
    }

    public function update(UpdateRecipientRequest $request, Recipient $recipient): RedirectResponse
    {
        $this->authorize('update', $recipient);
        $this->recipientService->update($recipient, $request->validated());

        return to_route('recipients.index')
            ->with('success', __('messages.recipient_updated'));
    }

    public function destroy(Recipient $recipient): RedirectResponse
    {
        $this->authorize('delete', $recipient);
        $this->recipientService->delete($recipient);

        return to_route('recipients.index')
            ->with('success', __('messages.recipient_deleted'));
    }
}
