<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Http\Requests\Transactions\FilterTransactionRequest;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService
    ) {}

    public function index(FilterTransactionRequest $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $request->validated();
        $summary = $this->dashboardService->buildMonthlySummary($user, $filters);

        return view('dashboard.index', [
            ...$summary,
            'user' => $user,
            'filterAccounts' => $user->accounts()->orderBy('name')->get(['id', 'name']),
            'filterCategories' => $user->categories()->with('parent')->orderBy('name')->get(),
            'transactionTypes' => TransactionType::cases(),
            'filters' => $filters,
        ]);
    }
}
