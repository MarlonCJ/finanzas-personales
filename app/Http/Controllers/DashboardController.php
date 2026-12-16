<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\SavingsGoalStatus;
use App\Enums\TransactionType;
use App\Http\Requests\Transactions\FilterTransactionRequest;
use App\Models\User;
use App\Services\BudgetService;
use App\Services\DashboardService;
use App\Services\LocalAutoBackupService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly BudgetService $budgetService,
        private readonly LocalAutoBackupService $localAutoBackupService
    ) {}

    public function index(FilterTransactionRequest $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $this->localAutoBackupService->ensureDailyBackup($user);
        $filters = $request->validated();
        $summary = $this->dashboardService->buildMonthlySummary($user, $filters);
        $budgetSummary = $this->budgetService->getMonthlyProgress($user, (int) now()->year, (int) now()->month);
        $upcomingRecurring = $user->recurringTransactions()
            ->active()
            ->whereDate('next_run_date', '<=', now()->addDays(7)->toDateString())
            ->with(['account', 'category'])
            ->orderBy('next_run_date')
            ->limit(5)
            ->get();
        $activeGoals = $user->savingsGoals()
            ->where('status', SavingsGoalStatus::Active->value)
            ->orderBy('target_date')
            ->limit(3)
            ->get();

        return view('dashboard.index', [
            ...$summary,
            'budgetSummary' => $budgetSummary,
            'upcomingRecurring' => $upcomingRecurring,
            'activeGoals' => $activeGoals,
            'user' => $user,
            'filterAccounts' => $user->accounts()->orderBy('name')->get(['id', 'name']),
            'filterCategories' => $user->categories()->with('parent')->orderBy('name')->get(),
            'transactionTypes' => TransactionType::cases(),
            'filters' => $filters,
        ]);
    }
}
