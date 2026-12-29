<?php

declare(strict_types=1);

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\InvoiciusServer;
use App\Mcp\Tools\LookupCompanyTool;
use App\Models\Recipient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Server\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LookupCompanyToolTest extends TestCase
{
    use RefreshDatabase;

    private const REGISTER = 'api.statistics.sk/*';

    private const STATEMENTS = 'www.registeruz.sk/cruz-public/api/uctovne-jednotky*';

    private const STATEMENTS_RECORD = 'www.registeruz.sk/cruz-public/api/uctovna-jednotka?*';

    private const VIES = 'ec.europa.eu/*';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->user = User::factory()->create();
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function lookup(array $arguments): TestResponse
    {
        return InvoiciusServer::actingAs($this->user)->tool(LookupCompanyTool::class, $arguments);
    }

    /**
     * @param list<array<string, mixed>> $records
     */
    private function fakeTaxNumbers(array $records = [], ?string $vies = null): void
    {
        $sequence = Http::sequence();
        array_walk($records, fn (array $record) => $sequence->push($record));

        Http::fake([
            self::STATEMENTS => Http::response(['id' => array_keys($records)]),
            self::STATEMENTS_RECORD => $sequence,
            self::VIES => Http::response(['isValid' => $vies === 'VALID', 'userError' => $vies]),
        ]);
    }

    /**
     * @param array<string, mixed> $address
     * @param array<string, mixed> $extra
     * @return array<string, mixed>
     */
    private function company(string $name, string $ico, array $address = [], array $extra = []): array
    {
        return [
            'identifiers' => [['value' => $ico]],
            'fullNames' => [['value' => 'Starý názov', 'validTo' => '2004-01-14'], ['value' => $name]],
            'addresses' => [
                ['street' => 'Stará', 'buildingNumber' => '9', 'validTo' => '2013-06-30'],
                [
                    'street' => 'Bajkalská',
                    'regNumber' => 0,
                    'buildingNumber' => '28',
                    'postalCodes' => ['81762'],
                    'municipality' => ['value' => 'Bratislava'],
                    'country' => ['code' => '703'],
                    ...$address,
                ],
            ],
            ...$extra,
        ];
    }

    public function test_it_returns_the_current_name_and_address(): void
    {
        $this->fakeTaxNumbers();
        Http::fake([self::REGISTER => Http::response(['results' => [$this->company('Alfa, a.s.', '35763469')]])]);

        $this->lookup(['ico' => '35 763 469'])
            ->assertOk()
            ->assertStructuredContent([
                'total' => 1,
                'companies' => [[
                    'company_name' => 'Alfa, a.s.',
                    'ico' => '35763469',
                    'street' => 'Bajkalská',
                    'street_num' => '28',
                    'city' => 'Bratislava',
                    'zip' => '81762',
                    'state' => 'SK',
                    'terminated' => false,
                    'dic' => null,
                    'ic_dph' => null,
                    'tax_checked' => true,
                    'client_id' => null,
                ]],
            ]);

        Http::assertSent(fn (Request $request): bool => ($request->data()['identifier'] ?? null) === '35763469');
        $this->assertDatabaseCount('recipients', 0);
    }

    public function test_it_handles_village_addresses_and_missing_details(): void
    {
        $this->fakeTaxNumbers();
        Http::fake([self::REGISTER => Http::response(['results' => [
            $this->company('Obec', '1', ['street' => null, 'regNumber' => 219, 'buildingNumber' => null, 'municipality' => ['value' => 'Bystrička']]),
            $this->company('Obec', '2', ['regNumber' => 951, 'buildingNumber' => '16', 'postalCodes' => ['0']]),
        ]])]);

        $this->lookup(['name' => 'Obec'])
            ->assertStructuredContentPath('companies.0.street', 'Bystrička')
            ->assertStructuredContentPath('companies.0.street_num', '219')
            ->assertStructuredContentPath('companies.1.street_num', '951/16')
            ->assertStructuredContentPath('companies.1.zip', null);
    }

    public function test_it_marks_closed_companies_and_existing_clients(): void
    {
        $this->fakeTaxNumbers();
        $client = Recipient::factory()->create(['user_id' => $this->user->id, 'ico' => '35 763 469']);
        Recipient::factory()->create(['ico' => '35763469']);
        Http::fake([self::REGISTER => Http::response(['results' => [$this->company('Alfa', '35763469', extra: ['termination' => '2020-01-01'])]])]);

        $this->lookup(['ico' => '35763469'])
            ->assertStructuredContentPath('companies.0.terminated', true)
            ->assertStructuredContentPath('companies.0.client_id', $client->id);
    }

    public function test_a_search_by_name_puts_the_best_matches_first_and_limits_them(): void
    {
        $this->fakeTaxNumbers();
        $others = array_map(fn (int $i): array => $this->company("Iná Štava {$i}", "1000000{$i}"), range(0, 9));
        Http::fake([self::REGISTER => Http::response(['results' => [...$others, $this->company('Štava s.r.o.', '20000000')]])]);

        $this->lookup(['name' => 'stava'])
            ->assertStructuredContentPath('total', 11)
            ->assertStructuredContentCount(10, 'companies')
            ->assertStructuredContentPath('companies.0.company_name', 'Štava s.r.o.')
            ->assertStructuredContentPath('companies.2.tax_checked', true)
            ->assertStructuredContentPath('companies.3.tax_checked', false);

        Http::assertSent(fn (Request $request): bool => ($request->data()['onlyActive'] ?? null) === 'true');
    }

    /**
     * @param list<array<string, mixed>> $records
     */
    #[DataProvider('taxNumbers')]
    public function test_it_adds_tax_numbers(array $records, ?string $vies, ?string $dic, ?string $icDph, bool $checked): void
    {
        $this->fakeTaxNumbers($records, $vies);
        Http::fake([self::REGISTER => Http::response(['results' => [$this->company('Alfa', '35763469')]])]);

        $this->lookup(['ico' => '35763469'])
            ->assertOk()
            ->assertStructuredContentPath('companies.0.dic', $dic)
            ->assertStructuredContentPath('companies.0.ic_dph', $icDph)
            ->assertStructuredContentPath('companies.0.tax_checked', $checked);
    }

    /**
     * @return array<string, array{list<array<string, mixed>>, ?string, ?string, ?string, bool}>
     */
    public static function taxNumbers(): array
    {
        $record = ['ico' => '35763469', 'dic' => '2020273893'];

        return [
            'VAT ID is valid' => [[$record], 'VALID', '2020273893', 'SK2020273893', true],
            'no VAT ID' => [[$record], 'INVALID', '2020273893', null, true],
            'VIES is down' => [[$record], 'MS_UNAVAILABLE', '2020273893', null, false],
            'deleted duplicate' => [[['stav' => 'ZMAZANÉ'], $record], 'VALID', '2020273893', 'SK2020273893', true],
            'two different tax IDs' => [[$record, [...$record, 'dic' => '1000000000']], 'VALID', null, null, true],
        ];
    }

    public function test_it_returns_the_company_even_if_tax_numbers_are_unavailable(): void
    {
        Http::fake([
            self::REGISTER => Http::response(['results' => [$this->company('Alfa', '35763469')]]),
            self::STATEMENTS => Http::response('', 503),
        ]);

        $this->lookup(['ico' => '35763469'])
            ->assertOk()
            ->assertStructuredContentPath('companies.0.company_name', 'Alfa')
            ->assertStructuredContentPath('companies.0.tax_checked', false);
    }

    public function test_it_reports_an_unavailable_register(): void
    {
        Http::fake([self::REGISTER => Http::response('Too Many Requests', 429)]);

        $this->lookup(['ico' => '35763469'])->assertHasErrors(['not available']);
    }

    public function test_it_requires_a_valid_company_id_or_a_name(): void
    {
        foreach ([[], ['ico' => 'abc'], ['name' => 'ab']] as $arguments) {
            $this->lookup($arguments)->assertHasErrors();
        }
    }

    public function test_found_companies_are_remembered_but_failures_are_not(): void
    {
        Http::fake([self::REGISTER => Http::sequence()
            ->push(null, 503)
            ->push(['results' => [$this->company('Firma', '12345678')]])]);
        $this->fakeTaxNumbers([['ico' => '12345678', 'dic' => '2020202020']], 'VALID');

        $this->lookup(['ico' => '12345678'])->assertHasErrors();
        $this->lookup(['ico' => '12345678'])->assertOk()->assertSee('SK2020202020');
        $sent = count(Http::recorded());

        $this->lookup(['ico' => '12345678'])->assertOk()->assertSee('SK2020202020');
        Http::assertSentCount($sent);
    }

    public function test_tax_numbers_are_left_out_when_the_time_is_up(): void
    {
        Http::fake([self::REGISTER => function () {
            $this->travel(16)->seconds();

            return Http::response(['results' => [$this->company('Firma', '12345678')]]);
        }]);

        $this->lookup(['ico' => '12345678'])->assertOk()->assertStructuredContentPath('companies.0.tax_checked', false);
        Http::assertSentCount(1);
    }
}
