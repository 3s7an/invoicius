<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\AutomatizationType;
use Carbon\Carbon;

final readonly class AutomatizationDTO
{
    public function __construct(
        public int $userId,
        public ?int $recipientId,
        public AutomatizationType $type,
        public Carbon $dateTrigger,
        /** @var list<array{name: string, quantity: float, unit: string, unit_price: float, vat_type_id: int|null}>|null */
        public ?array $items,
        public bool $isActive,
    ) {
    }

    /**
     * @param array<string, mixed> $validated
     */
    public static function fromValidated(array $validated, int $userId): self
    {
        $recipientId = $validated['recipient_id'] ?? null;
        $type = AutomatizationType::from((string) $validated['type']);

        return new self(
            userId: $userId,
            recipientId: ($recipientId === null || $recipientId === '' || (int) $recipientId === 0)
                ? null
                : (int) $recipientId,
            type: $type,
            dateTrigger: $type->usesDailySchedule()
                ? today()
                : self::parseDateTrigger((string) $validated['date_trigger']),
            items: $type->requiresItems()
                ? array_map(self::normalizeItem(...), array_values($validated['items'] ?? []))
                : null,
            isActive: (bool) ($validated['is_active'] ?? true),
        );
    }

    /**
     * @param array<string, mixed> $item
     * @return array{name: string, quantity: float, unit: string, unit_price: float, vat_type_id: int|null}
     */
    private static function normalizeItem(array $item): array
    {
        return [
            'name' => (string) $item['name'],
            'quantity' => (float) $item['quantity'],
            'unit' => (string) $item['unit'],
            'unit_price' => (float) $item['unit_price'],
            'vat_type_id' => isset($item['vat_type_id']) ? (int) $item['vat_type_id'] : null,
        ];
    }

    private static function parseDateTrigger(string $date): Carbon
    {
        return \Illuminate\Support\Facades\Date::createFromFormat('Y-m-d', $date, config('app.timezone'))->startOfDay();
    }
}
