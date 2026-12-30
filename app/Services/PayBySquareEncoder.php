<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Process;
use RuntimeException;

/** Encodes a single payment order into the text of a PAY by square QR code (Slovak banking standard). */
class PayBySquareEncoder
{
    private const ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUV';

    /**
     * The code never carries a due date: banking apps would send the payment on that day instead of today.
     */
    public function encode(
        string $iban,
        float $amount,
        string $currency,
        string $variableSymbol,
        string $note,
        string $payeeName,
    ): string {
        $fields = [
            '', // invoice id
            '1', // number of payments
            '1', // type: payment order
            number_format($amount, 2, '.', ''),
            $currency,
            '', // due date
            $variableSymbol,
            '', // constant symbol
            '', // specific symbol
            '', // reference replacing the symbols
            $this->text($note, 140),
            '1', // number of bank accounts
            $iban,
            '', // BIC
            '0', // no standing order
            '0', // no direct debit
            $this->text($payeeName, 70),
            '', // payee address, line 1
            '', // payee address, line 2
        ];

        $data = implode("\t", $fields);
        $data = strrev(hash('crc32b', $data, true)) . $data;

        // Header: two bytes of type and version (all zeros), two bytes of the length before compression.
        return $this->toBase32("\x00\x00" . pack('v', strlen($data)) . $this->compress($data));
    }

    /** Tabs separate the fields, so no white space other than a plain space may stay in a value. */
    private function text(string $value, int $maxLength): string
    {
        return mb_substr(trim((string) preg_replace('/\s+/u', ' ', $value)), 0, $maxLength);
    }

    private function compress(string $data): string
    {
        $result = Process::timeout(5)
            ->input($data)
            ->run(['xz', '--format=raw', '--lzma1=lc=3,lp=0,pb=2,dict=128KiB', '--stdout', '-']);

        if ($result->failed() || $result->output() === '') {
            throw new RuntimeException('PAY by square compression failed: ' . $result->errorOutput());
        }

        return $result->output();
    }

    private function toBase32(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $text = '';
        foreach (str_split($bits, 5) as $chunk) {
            $text .= self::ALPHABET[(int) bindec(str_pad($chunk, 5, '0'))];
        }

        return $text;
    }
}
