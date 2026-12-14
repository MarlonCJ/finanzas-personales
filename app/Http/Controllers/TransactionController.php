<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Http\Requests\Transactions\FilterTransactionRequest;
use App\Http\Requests\Transactions\StoreTransactionRequest;
use App\Http\Requests\Transactions\UpdateTransactionRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\TransactionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactionService,
        private readonly DashboardService $dashboardService
    ) {}

    public function index(FilterTransactionRequest $request): View
    {
        Gate::authorize('viewAny', Transaction::class);

        /** @var User $user */
        $user = $request->user();
        $filters = $request->validated();

        $transactions = $this->dashboardService
            ->filteredTransactionsQuery($user, $filters)
            ->paginate(20)
            ->withQueryString();

        return view('transactions.index', [
            'transactions' => $transactions,
            'accounts' => $user->accounts()->orderBy('name')->get(['id', 'name', 'is_active']),
            'categories' => $user->categories()->with('parent')->orderBy('name')->get(),
            'transactionTypes' => TransactionType::cases(),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Transaction::class);

        /** @var User $user */
        $user = $request->user();

        return view('transactions.create', [
            'accounts' => $user->accounts()->active()->orderBy('name')->get(),
            'categories' => $user->categories()->active()->with('parent')->orderBy('name')->get(),
            'transactionTypes' => TransactionType::cases(),
        ]);
    }

    public function store(StoreTransactionRequest $request): RedirectResponse
    {
        Gate::authorize('create', Transaction::class);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->transactionService->create($user, $request->validated());
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('transactions.index')
            ->with('status', 'Movimiento registrado y saldo actualizado correctamente.');
    }

    public function edit(Request $request, Transaction $transaction): View
    {
        Gate::authorize('update', $transaction);

        /** @var User $user */
        $user = $request->user();

        return view('transactions.edit', [
            'transaction' => $transaction,
            'accounts' => $user->accounts()->orderByDesc('is_active')->orderBy('name')->get(),
            'categories' => $user->categories()->with('parent')->orderBy('name')->get(),
            'transactionTypes' => TransactionType::cases(),
        ]);
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('update', $transaction);

        try {
            $this->transactionService->update($transaction, $request->validated());
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('transactions.index')
            ->with('status', 'Movimiento actualizado y saldos recalculados correctamente.');
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        Gate::authorize('delete', $transaction);

        try {
            $this->transactionService->delete($transaction);
        } catch (DomainException $exception) {
            return redirect()
                ->route('transactions.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('transactions.index')
            ->with('status', 'Movimiento eliminado y saldo revertido correctamente.');
    }
}
