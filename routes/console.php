<?php

declare(strict_types=1);

use App\Console\Commands\MarkOverdueInvoices;
use App\Console\Commands\ProcessAutomatizations;
use Illuminate\Support\Facades\Schedule;

Schedule::command(MarkOverdueInvoices::class)
    ->daily()
    ->withoutOverlapping();

Schedule::command(ProcessAutomatizations::class)
    ->dailyAt('08:00')
    ->withoutOverlapping();
