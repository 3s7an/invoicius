<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Currency;
use App\Models\Invoice;
use App\Models\User;
use App\Services\PaymentQrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class PaymentQrServiceTest extends TestCase
{
    use RefreshDatabase;

    private PaymentQrService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CurrencySeeder::class);
        $this->service = app(PaymentQrService::class);
    }

    public function test_slovak_code_has_payment_details_but_no_date(): void
    {
        $fields = $this->decode((string) $this->service->payload($this->invoice()));

        $this->assertCount(19, $fields);
        $this->assertSame('1', $fields[2]);
        $this->assertSame('123.45', $fields[3]);
        $this->assertSame('EUR', $fields[4]);
        $this->assertSame('', $fields[5], 'A due date would postpone the payment.');
        $this->assertSame('2026001', $fields[6]);
        $this->assertStringContainsString('2026-001', $fields[10]);
        $this->assertSame('SK3302000000000000012351', $fields[12]);
        $this->assertSame('Žltý kôň s.r.o.', $fields[16]);
    }

    public function test_slovak_code_does_not_depend_on_a_known_bank(): void
    {
        $fields = $this->decode((string) $this->service->payload($this->invoice(iban: 'SK31 1200 0000 1987 4263 7541')));

        $this->assertSame('SK3112000000198742637541', $fields[12]);
    }

    public function test_white_space_in_the_payee_does_not_shift_the_fields(): void
    {
        $fields = $this->decode((string) $this->service->payload($this->invoice(company: "Test\ts.r.o.\n")));

        $this->assertCount(19, $fields);
        $this->assertSame('Test s.r.o.', $fields[16]);
    }

    public function test_too_long_variable_symbol_is_left_out(): void
    {
        $fields = $this->decode((string) $this->service->payload($this->invoice(['varsym' => '12345678901'])));

        $this->assertSame('', $fields[6]);
    }

    public function test_foreign_account_gets_epc_code_in_euros_only(): void
    {
        $iban = 'CZ65 0800 0000 1920 0014 5399';
        $lines = explode("\n", (string) $this->service->payload($this->invoice(iban: $iban)));

        $this->assertSame('BCD', $lines[0]);
        $this->assertSame('CZ6508000000192000145399', $lines[6]);
        $this->assertSame('EUR123.45', $lines[7]);

        $koruna = Currency::where('symbol', 'Kč')->firstOrFail();
        $this->assertNull($this->service->payload($this->invoice(['currency_id' => $koruna->id], $iban)));
    }

    public function test_no_code_without_iban_or_amount(): void
    {
        $this->assertNull($this->service->dataUri($this->invoice(iban: null)));
        $this->assertNull($this->service->dataUri($this->invoice(['total_price' => 0])));
    }

    public function test_code_is_a_png_and_a_failure_only_leaves_it_out(): void
    {
        $invoice = $this->invoice();
        $this->assertStringStartsWith('data:image/png;base64,', (string) $this->service->dataUri($invoice));

        Process::fake(['*' => Process::result(errorOutput: 'xz: not found', exitCode: 127)]);
        $this->assertNull($this->service->dataUri($invoice));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function invoice(
        array $attributes = [],
        ?string $iban = 'SK33 0200 0000 0000 0001 2351',
        string $company = 'Žltý kôň s.r.o.',
    ): Invoice {
        return Invoice::factory()->create([
            'user_id' => User::factory()->create(['iban' => $iban, 'company_name' => $company])->id,
            'currency_id' => Currency::where('symbol', '€')->firstOrFail()->id,
            'total_price' => 123.45,
            'varsym' => '2026001',
            'number' => '2026-001',
            'due_date' => now()->addDays(14),
            ...$attributes,
        ]);
    }

    /**
     * Reads the code the way a banking app does.
     *
     * @return list<string>
     */
    private function decode(string $code): array
    {
        $bits = '';
        foreach (str_split($code) as $char) {
            $bits .= str_pad(decbin((int) strpos('0123456789ABCDEFGHIJKLMNOPQRSTUV', $char)), 5, '0', STR_PAD_LEFT);
        }

        $bytes = '';
        foreach (str_split(substr($bits, 0, intdiv(strlen($bits), 8) * 8), 8) as $byte) {
            $bytes .= chr((int) bindec($byte));
        }

        $this->assertSame("\x00\x00", substr($bytes, 0, 2));

        // Header of an .lzma file: lc/lp/pb, the dictionary size and the length of the data.
        $length = unpack('v', substr($bytes, 2, 2))[1];
        $file = "\x5d" . pack('V', 128 * 1024) . pack('P', $length) . substr($bytes, 4);
        $data = Process::input($file)->run(['xz', '--format=lzma', '--decompress', '--stdout'])->throw()->output();

        $this->assertSame(strrev(hash('crc32b', substr($data, 4), true)), substr($data, 0, 4));

        return explode("\t", substr($data, 4));
    }
}
