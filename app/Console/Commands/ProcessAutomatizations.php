<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\AutomatizationProcessor;
use Illuminate\Console\Command;

class ProcessAutomatizations extends Command
{
    protected $signature = 'automatizations:process';

    protected $description = 'Process all due automatizations and queue their notification e-mails';

    public function handle(AutomatizationProcessor $processor): int
    {
        $results = $processor->processDueAutomatizations();

        $this->info('Processed automatizations: '.count($results));

        if ($results !== []) {
            $this->table(
                ['ID', 'Type', 'Success', 'Next trigger', 'Error'],
                array_map(fn (array $result): array => [
                    $result['automatization_id'],
                    $result['type'],
                    $result['success'] ? 'yes' : 'no',
                    $result['next_trigger'] ?? '-',
                    $result['error'] ?? '-',
                ], $results),
            );
        }

        return self::SUCCESS;
    }
}
