<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;
use Laravel\Passport\Token;

/**
 * Apps, such as Claude, that the user allowed to work with their account.
 *
 * @phpstan-type ConnectedApp array{id: string, name: string, last_active_at: ?string}
 */
class ConnectedAppService
{
    /**
     * @return list<ConnectedApp>
     */
    public function list(User $user): array
    {
        return array_values(Passport::token()->newQuery()
            ->with('client')
            ->where('user_id', $user->id)
            ->where('revoked', false)
            ->where(fn (Builder $query): Builder => $query
                ->where('expires_at', '>', now())
                // An app with an expired access token gets a new one with its refresh token.
                ->orWhereHas('refreshToken', fn (Builder $query): Builder => $query
                    ->where('revoked', false)
                    ->where('expires_at', '>', now())))
            ->latest()
            ->get()
            ->filter(fn (Token $token): bool => $token->client !== null)
            ->groupBy('client_id')
            ->map(fn (Collection $tokens, string $clientId): array => [
                'id' => $clientId,
                'name' => $tokens->first()->client->name,
                // An active app gets a new token every hour.
                'last_active_at' => $tokens->first()->created_at?->toIso8601String(),
            ])
            ->all());
    }

    /**
     * Cuts off one app, or all of them.
     */
    public function disconnect(User $user, ?string $clientId = null): void
    {
        DB::transaction(function () use ($user, $clientId): void {
            $ofUser = fn (Builder $query): Builder => $query
                ->where('user_id', $user->id)
                ->when($clientId !== null, fn (Builder $query): Builder => $query->where('client_id', $clientId));

            Passport::authCode()->newQuery()->where($ofUser)->update(['revoked' => true]);
            Passport::refreshToken()->newQuery()->whereHas('accessToken', $ofUser)->update(['revoked' => true]);
            Passport::token()->newQuery()->where($ofUser)->update(['revoked' => true]);
        });
    }
}
