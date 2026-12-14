<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AccountType;
use App\Http\Requests\Accounts\StoreAccountRequest;
use App\Http\Requests\Accounts\UpdateAccountRequest;
use App\Models\Account;
use App\Models\User;
use App\Services\AccountService;
use App\Support\Money;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(
        private readonly AccountService $accountService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Account::class);

        /** @var User $user */
        $user = $request->user();

        $accounts = $user->accounts()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $totalBalanceCents = 0;
        foreach ($accounts->where('is_active', true) as $account) {
            $totalBalanceCents += Money::toCents((string) $account->current_balance);
        }

        return view('accounts.index', [
            'accounts' => $accounts,
            'totalBalance' => Money::fromCents($totalBalanceCents),
            'defaultCurrency' => $user->default_currency ?: 'COP',
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Account::class);

        /** @var User $user */
        $user = $request->user();

        return view('accounts.create', [
            'accountTypes' => AccountType::cases(),
            'defaultCurrency' => $user->default_currency ?: 'COP',
        ]);
    }

    public function store(StoreAccountRequest $request): RedirectResponse
    {
        Gate::authorize('create', Account::class);

        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        $this->accountService->create($user, $validated);

        return redirect()
            ->route('accounts.index')
            ->with('status', 'Cuenta creada correctamente.');
    }

    public function edit(Account $account): View
    {
        Gate::authorize('update', $account);

        return view('accounts.edit', [
            'account' => $account,
            'accountTypes' => AccountType::cases(),
        ]);
    }

    public function update(UpdateAccountRequest $request, Account $account): RedirectResponse
    {
        Gate::authorize('update', $account);

        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active');

        $this->accountService->update($account, $validated);

        return redirect()
            ->route('accounts.index')
            ->with('status', 'Cuenta actualizada correctamente.');
    }

    public function destroy(Account $account): RedirectResponse
    {
        Gate::authorize('delete', $account);

        try {
            $this->accountService->delete($account);
        } catch (DomainException $exception) {
            return redirect()
                ->route('accounts.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('accounts.index')
            ->with('status', 'Cuenta eliminada correctamente.');
    }
}
