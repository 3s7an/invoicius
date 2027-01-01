<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\AutomatizationDTO;
use App\DTOs\Output\AutomatizationData;
use App\DTOs\Output\AutomatizationTypeData;
use App\DTOs\Output\RecipientData;
use App\DTOs\Output\VatTypeData;
use App\Enums\AutomatizationType;
use App\Services\AutomatizationService;
use App\Services\RecipientService;
use App\Http\Requests\StoreAutomatizationRequest;
use App\Http\Requests\UpdateAutomatizationRequest;
use App\Models\Automatization;
use App\Models\User;
use App\Models\VatType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AutomatizationController extends Controller
{
    public function __construct(
        private readonly AutomatizationService $automatizationService,
        private readonly RecipientService $recipientService,
    ) {
    }

    public function index(Request $request): Response
    {
        return Inertia::render('Automatizations/Index', $this->indexProps($request->user()));
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Automatizations/Index', [
            ...$this->indexProps($request->user()),
            'creating' => true,
        ]);
    }

    public function edit(Request $request, Automatization $automatization): Response
    {
        $this->authorize('update', $automatization);

        return Inertia::render('Automatizations/Index', [
            ...$this->indexProps($request->user()),
            'editing_automatization' => AutomatizationData::fromModel($automatization->loadMissing('recipient')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function indexProps(User $user): array
    {
        return [
            'automatizations' => $this->automatizationService->listForUser($user->id)->map(AutomatizationData::fromModel(...))->all(),
            'recipients' => $this->recipientService->listForUser($user->id)->map(RecipientData::fromModel(...))->all(),
            'automatization_types' => array_map(AutomatizationTypeData::fromType(...), AutomatizationType::cases()),
            'vat_types' => VatType::standardFirst()->get()->map(VatTypeData::fromModel(...))->all(),
            'currency_symbol' => $user->mainCurrency()?->symbol,
        ];
    }

    public function store(StoreAutomatizationRequest $request): RedirectResponse
    {
        $this->automatizationService->store(
            AutomatizationDTO::fromValidated($request->validated(), $request->user()->id),
        );

        return to_route('automatizations.index')
            ->with('success', __('messages.automatization_created'));
    }

    public function update(UpdateAutomatizationRequest $request, Automatization $automatization): RedirectResponse
    {
        $this->authorize('update', $automatization);

        $this->automatizationService->update(
            $automatization,
            AutomatizationDTO::fromValidated($request->validated(), $automatization->user_id),
        );

        return to_route('automatizations.index')
            ->with('success', __('messages.automatization_updated'));
    }

    public function destroy(Automatization $automatization): RedirectResponse
    {
        $this->authorize('delete', $automatization);

        $this->automatizationService->delete($automatization);

        return to_route('automatizations.index')
            ->with('success', __('messages.automatization_deleted'));
    }
}
