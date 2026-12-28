<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\DashboardService;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoiceService,
        private readonly DashboardService $dashboardService,
    ) {
    }

    public function index(Request $request): Response
    {
        $user = $request->user();

        $invoiceStats = $this->invoiceService->getInvoiceStats($user->id);
        $userId = $user->id;

        $todo = $this->dashboardService->getTodo($userId);

        $recentInvoices = $this->dashboardService->getRecentInvoices($userId, 6);
        $automatizations = $this->dashboardService->getAutomatizationOverview($userId);

        $currencySymbol = $user->mainCurrency()->symbol ?? '€';

        return Inertia::render('Dashboard/Dashboard', [
            'invoice_stats' => $invoiceStats,
            'currency_symbol' => $currencySymbol,
            'first_steps' => $this->dashboardService->getFirstSteps($user),
            'other_currency_count' => $this->dashboardService->countInOtherCurrencies($user),
            'todo' => $todo,
            'recent_invoices' => $recentInvoices,
            'automatizations' => $automatizations,
        ]);
    }
}
