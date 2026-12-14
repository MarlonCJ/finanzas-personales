<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\RecurrenceFrequency;
use App\Enums\TransactionType;
use App\Http\Requests\RecurringTransactions\StoreRecurringTransactionRequest;
use App\Http\Requests\RecurringTransactions\UpdateRecurringTransactionRequest;
use App\Models\RecurringTransaction;
use App\Models\User;
use App\Services\RecurringTransactionService;
use App\Support\Money;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RecurringTransactionController extends Controller
{
    public function __construct(
        private readonly RecurringTransactionService $recurringService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', RecurringTransaction::class);

        /** @var User $user */
        $user = $request->user();

        $items = $user->recurringTransactions()
            ->with(['account', 'destinationAccount', 'category.parent'])
            ->orderByDesc('is_active')
            ->orderBy('next_run_date')
            ->get();

        $monthlyExpenseCents = 0;
        $monthlyIncomeCents = 0;
        $dueSoonCount = 0;
        $soonCutoff = now()->addDays(7)->endOfDay();

        foreach ($items->where('is_active', true) as $item) {
            $estimated = (int) round(Money::toCents((string) $item->amount) * $item->frequency->monthlyMultiplier());

            if ($item->type === TransactionType::Expense) {
                $monthlyExpenseCents += $estimated;
            } elseif ($item->type === TransactionType::Income) {
                $monthlyIncomeCents += $estimated;
            }

            if ($item->next_run_date->lte($soonCutoff)) {
                $dueSoonCount++;
            }
        }

        return view('recurring.index', [
            'items' => $items,
            'monthlyExpenseEstimate' => Money::fromCents($monthlyExpenseCents),
            'monthlyIncomeEstimate' => Money::fromCents($monthlyIncomeCents),
            'dueSoonCount' => $dueSoonCount,
            'defaultCurrency' => $user->default_currency ?: 'COP',
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', RecurringTransaction::class);

        /** @var User $user */
        $user = $request->user();

        return view('recurring.create', [
            'accounts' => $user->accounts()->active()->orderBy('name')->get(),
            'categories' => $user->categories()->active()->with('parent')->orderBy('name')->get(),
            'frequencies' => RecurrenceFrequency::cases(),
        ]);
    }

    public function store(StoreRecurringTransactionRequest $request): RedirectResponse
    {
        Gate::authorize('create', RecurringTransaction::class);

        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();
        $validated['auto_create'] = $request->boolean('auto_create', true);
        $validated['is_active'] = $request->boolean('is_active', true);

        try {
            $this->recurringService->create($user, $validated);
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('recurring.index')
            ->with('status', 'Movimiento recurrente creado correctamente.');
    }

    public function edit(Request $request, RecurringTransaction $recurringTransaction): View
    {
        Gate::authorize('update', $recurringTransaction);

        /** @var User $user */
        $user = $request->user();

        return view('recurring.edit', [
            'recurring' => $recurringTransaction,
            'accounts' => $user->accounts()->orderByDesc('is_active')->orderBy('name')->get(),
            'categories' => $user->categories()->with('parent')->orderBy('name')->get(),
            'frequencies' => RecurrenceFrequency::cases(),
        ]);
    }

    public function update(
        UpdateRecurringTransactionRequest $request,
        RecurringTransaction $recurringTransaction
    ): RedirectResponse {
        Gate::authorize('update', $recurringTransaction);

        $validated = $request->validated();
        $validated['auto_create'] = $request->boolean('auto_create');
        $validated['is_active'] = $request->boolean('is_active');

        try {
            $this->recurringService->update($recurringTransaction, $validated);
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('recurring.index')
            ->with('status', 'Movimiento recurrente actualizado correctamente.');
    }

    public function execute(RecurringTransaction $recurringTransaction): RedirectResponse
    {
        Gate::authorize('update', $recurringTransaction);

        try {
            $this->recurringService->execute($recurringTransaction);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', 'Movimiento registrado en tu historial y próxima fecha actualizada.');
    }

    public function toggle(RecurringTransaction $recurringTransaction): RedirectResponse
    {
        Gate::authorize('update', $recurringTransaction);

        $updated = $this->recurringService->toggleActive($recurringTransaction);

        return redirect()
            ->route('recurring.index')
            ->with('status', $updated->is_active ? 'Movimiento recurrente reactivado.' : 'Movimiento recurrente pausado.');
    }

    public function destroy(RecurringTransaction $recurringTransaction): RedirectResponse
    {
        Gate::authorize('delete', $recurringTransaction);

        $this->recurringService->delete($recurringTransaction);

        return redirect()
            ->route('recurring.index')
            ->with('status', 'Movimiento recurrente eliminado correctamente.');
    }
}
