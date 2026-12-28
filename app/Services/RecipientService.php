<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Invoice;
use App\Models\Recipient;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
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
