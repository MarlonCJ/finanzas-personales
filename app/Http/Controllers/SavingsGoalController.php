<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\SavingsGoalStatus;
use App\Http\Requests\SavingsGoals\ContributeSavingsGoalRequest;
use App\Http\Requests\SavingsGoals\StoreSavingsGoalRequest;
use App\Http\Requests\SavingsGoals\UpdateSavingsGoalRequest;
use App\Http\Requests\SavingsGoals\WithdrawSavingsGoalRequest;
use App\Models\SavingsGoal;
use App\Models\User;
use App\Services\SavingsGoalService;
use App\Support\Money;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SavingsGoalController extends Controller
{
    public function __construct(
        private readonly SavingsGoalService $goalService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SavingsGoal::class);

        /** @var User $user */
        $user = $request->user();

        $goals = $user->savingsGoals()
            ->with('account')
            ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'completed' THEN 1 ELSE 2 END")
            ->orderBy('target_date')
            ->get();

        $totalSavedCents = 0;
        $totalTargetCents = 0;
        $completedCount = 0;

        foreach ($goals as $goal) {
            if ($goal->status !== SavingsGoalStatus::Cancelled) {
                $totalSavedCents += Money::toCents((string) $goal->current_amount);
                $totalTargetCents += Money::toCents((string) $goal->target_amount);
            }
            if ($goal->status === SavingsGoalStatus::Completed) {
                $completedCount++;
            }
        }

        return view('goals.index', [
            'goals' => $goals,
            'accounts' => $user->accounts()->active()->orderBy('name')->get(),
            'totalSaved' => Money::fromCents($totalSavedCents),
            'totalTarget' => Money::fromCents($totalTargetCents),
            'completedCount' => $completedCount,
            'defaultCurrency' => $user->default_currency ?: 'COP',
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', SavingsGoal::class);

        /** @var User $user */
        $user = $request->user();

        return view('goals.create', [
            'accounts' => $user->accounts()->active()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreSavingsGoalRequest $request): RedirectResponse
    {
        Gate::authorize('create', SavingsGoal::class);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->goalService->create($user, $request->validated());
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('goals.index')
            ->with('status', 'Meta de ahorro creada correctamente.');
    }

    public function edit(Request $request, SavingsGoal $savingsGoal): View
    {
        Gate::authorize('update', $savingsGoal);

        /** @var User $user */
        $user = $request->user();

        return view('goals.edit', [
            'goal' => $savingsGoal,
            'accounts' => $user->accounts()->orderByDesc('is_active')->orderBy('name')->get(),
            'statuses' => SavingsGoalStatus::cases(),
        ]);
    }

    public function update(UpdateSavingsGoalRequest $request, SavingsGoal $savingsGoal): RedirectResponse
    {
        Gate::authorize('update', $savingsGoal);

        try {
            $this->goalService->update($savingsGoal, $request->validated());
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('goals.index')
            ->with('status', 'Meta de ahorro actualizada correctamente.');
    }

    public function contribute(ContributeSavingsGoalRequest $request, SavingsGoal $savingsGoal): RedirectResponse
    {
        Gate::authorize('update', $savingsGoal);

        $validated = $request->validated();
        $fromAccountId = isset($validated['from_account_id']) && $validated['from_account_id'] !== ''
            ? (int) $validated['from_account_id']
            : null;

        try {
            $this->goalService->contribute($savingsGoal, (string) $validated['amount'], $fromAccountId);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('goals.index')
            ->with('status', 'Aporte registrado correctamente en la meta.');
    }

    public function withdraw(WithdrawSavingsGoalRequest $request, SavingsGoal $savingsGoal): RedirectResponse
    {
        Gate::authorize('update', $savingsGoal);

        try {
            $this->goalService->withdraw($savingsGoal, (string) $request->validated('amount'));
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('goals.index')
            ->with('status', 'Retiro aplicado correctamente a la meta.');
    }

    public function destroy(SavingsGoal $savingsGoal): RedirectResponse
    {
        Gate::authorize('delete', $savingsGoal);

        $this->goalService->delete($savingsGoal);

        return redirect()
            ->route('goals.index')
            ->with('status', 'Meta de ahorro eliminada correctamente.');
    }
}
