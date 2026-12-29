<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Invoice;
use App\Models\Recipient;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecipientService
{
    public function __construct(
        private readonly CurrencyTotals $currencyTotals,
    ) {
    }

    /**
     * Clients with their invoiced and overdue amounts.
     *
     * @return EloquentCollection<int, Recipient>
     */
    public function listForUser(int $userId): EloquentCollection
    {
        $user = User::find($userId);
        $invoiced = $this->currencyTotals->sumByRecipient(Invoice::forUser($userId), $user);
        $overdue = $this->currencyTotals->sumByRecipient(Invoice::forUser($userId)->pastDue(), $user);

        return Recipient::forUser($userId)
            ->withCount('invoices')
            ->orderBy('company_name')
            ->orderBy('name')
            ->get()
            ->each(function (Recipient $recipient) use ($invoiced, $overdue): void {
                $recipient->invoicedAmounts = $invoiced->get($recipient->id, []);
                $recipient->overdueAmounts = $overdue->get($recipient->id, []);
            });
    }

    public function createForUser(int $userId, array $validated): Recipient
    {
        $validated['user_id'] = $userId;

        return Recipient::create($validated);
    }

    public function findForUserOrFail(int $userId, int $recipientId): Recipient
    {
        $recipient = Recipient::findOrFail($recipientId);

        if ($recipient->user_id !== $userId) {
            throw ValidationException::withMessages([
                'recipient_id' => __('messages.recipient_not_owned'),
            ]);
        }

        return $recipient;
    }

    /**
     * Clients the user already has, whether or not their company ID was typed with spaces.
     *
     * @param list<string> $companyIds without spaces
     * @return array<string, int> client ids by company ID
     */
    public function idsByCompanyId(int $userId, array $companyIds): array
    {
        return Recipient::forUser($userId)
            ->whereIn(DB::raw("REPLACE(ico, ' ', '')"), $companyIds)
            ->get(['id', 'ico'])
            ->mapWithKeys(fn (Recipient $recipient): array => [str_replace(' ', '', (string) $recipient->ico) => $recipient->id])
            ->all();
    }

    public function update(Recipient $recipient, array $validated): Recipient
    {
        $recipient->update($validated);

        return $recipient;
    }

    public function delete(Recipient $recipient): void
    {
        $recipient->delete();
    }
}
