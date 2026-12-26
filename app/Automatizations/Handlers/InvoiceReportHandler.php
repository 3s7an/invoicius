<?php

declare(strict_types=1);

namespace App\Automatizations\Handlers;

use App\Contracts\AutomatizationHandlerInterface;
use App\DTOs\AutomatizationResultDTO;
use App\Enums\AutomatizationType;
use App\Mail\InvoiceReportMail;
use App\Models\Automatization;
use App\Services\InvoiceReportService;
use Illuminate\Support\Facades\Mail;

class InvoiceReportHandler implements AutomatizationHandlerInterface
{
    public function __construct(
        private readonly InvoiceReportService $invoiceReportService,
    ) {
    }

    public function type(): AutomatizationType
    {
        return AutomatizationType::InvoiceReport;
    }

    public function handle(Automatization $automatization): AutomatizationResultDTO
    {
        $reportData = $this->invoiceReportService->buildReportData($automatization);

        Mail::to($reportData['user_email'])->queue(new InvoiceReportMail($reportData));

        return AutomatizationResultDTO::success($reportData);
    }
}
