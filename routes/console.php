<?php

declare(strict_types=1);

use App\Console\Commands\MarkOverdueInvoices;
use App\Console\Commands\ProcessAutomatizations;
use Illuminate\Support\Facades\Schedule;
use Laravel\Passport\Console\PurgeCommand;

Schedule::command(MarkOverdueInvoices::class)
    ->daily()
    ->withoutOverlapping();

// Old sign-ins of apps connected to the MCP server.
Schedule::command(PurgeCommand::class)
    ->daily();

Schedule::command(ProcessAutomatizations::class)
    ->dailyAt('08:00')
    ->withoutOverlapping();
