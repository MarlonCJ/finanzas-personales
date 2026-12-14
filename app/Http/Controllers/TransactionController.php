<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Http\Requests\Transactions\FilterTransactionRequest;
use App\Http\Requests\Transactions\ImportTransactionsRequest;
use App\Http\Requests\Transactions\StoreTransactionRequest;
use App\Http\Requests\Transactions\UpdateTransactionRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\TransactionCsvService;
use App\Services\TransactionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactionService,
        private readonly DashboardService $dashboardService,
        private readonly TransactionCsvService $csvService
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
        $payload = $request->validated();
        if ($request->hasFile('attachment')) {
            $payload['attachment'] = $request->file('attachment');
        }

        try {
            $this->transactionService->create($user, $payload);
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

        $payload = $request->validated();
        $payload['remove_attachment'] = $request->boolean('remove_attachment');
        if ($request->hasFile('attachment')) {
            $payload['attachment'] = $request->file('attachment');
        }

        try {
            $this->transactionService->update($transaction, $payload);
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

    public function attachment(Transaction $transaction): StreamedResponse
    {
        Gate::authorize('view', $transaction);

        if ($transaction->attachment_path === null || ! Storage::disk('local')->exists($transaction->attachment_path)) {
            abort(404, 'El comprobante no existe.');
        }

        return Storage::disk('local')->response($transaction->attachment_path);
    }

    public function export(FilterTransactionRequest $request): StreamedResponse
    {
        Gate::authorize('viewAny', Transaction::class);

        /** @var User $user */
        $user = $request->user();

        return $this->csvService->streamExport($user, $request->validated());
    }

    public function template(): StreamedResponse
    {
        Gate::authorize('create', Transaction::class);

        return $this->csvService->streamTemplate();
    }

    public function importForm(): View
    {
        Gate::authorize('create', Transaction::class);

        return view('transactions.import');
    }

    public function import(ImportTransactionsRequest $request): RedirectResponse
    {
        Gate::authorize('create', Transaction::class);

        /** @var User $user */
        $user = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('csv_file');

        try {
            $count = $this->csvService->importFromFile($user, $file);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('transactions.index')
            ->with('status', "Se importaron {$count} movimientos correctamente y se actualizaron los saldos.");
    }
}
