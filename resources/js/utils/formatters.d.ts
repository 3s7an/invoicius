export function formatAmount(value: unknown): string;
export function toDateString(value: unknown): string;
export function formatDate(value: unknown): string;
export interface CurrencyAmount { amount: number; symbol: string }
export function formatAmounts(amounts: CurrencyAmount[], mainSymbol: string): string;
