<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CategoryType;
use App\Http\Requests\Budgets\CopyBudgetsRequest;
use App\Http\Requests\Budgets\StoreBudgetRequest;
use App\Http\Requests\Budgets\UpdateBudgetRequest;
use App\Models\Budget;
use App\Models\User;
use App\Services\BudgetService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function __construct(
        private readonly BudgetService $budgetService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Budget::class);

        /** @var User $user */
        $user = $request->user();

        $year = max(2020, min(2100, (int) $request->integer('year', (int) now()->year)));
        $month = max(1, min(12, (int) $request->integer('month', (int) now()->month)));

        $progress = $this->budgetService->getMonthlyProgress($user, $year, $month);

        return view('budgets.index', [
            ...$progress,
            'months' => $this->monthsList(),
            'years' => range((int) now()->year - 2, (int) now()->year + 2),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Budget::class);

        /** @var User $user */
        $user = $request->user();

        $year = max(2020, min(2100, (int) $request->integer('year', (int) now()->year)));
        $month = max(1, min(12, (int) $request->integer('month', (int) now()->month)));

        $expenseCategories = $user->categories()
            ->active()
            ->ofType(CategoryType::Expense)
            ->with('parent')
            ->orderBy('name')
            ->get();

        return view('budgets.create', [
            'categories' => $expenseCategories,
            'selectedYear' => $year,
            'selectedMonth' => $month,
            'months' => $this->monthsList(),
        ]);
    }

    public function store(StoreBudgetRequest $request): RedirectResponse
    {
        Gate::authorize('create', Budget::class);

        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        try {
            $budget = $this->budgetService->create($user, $validated);
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('budgets.index', ['year' => $budget->year, 'month' => $budget->month])
            ->with('status', 'Presupuesto creado correctamente.');
    }

    public function edit(Request $request, Budget $budget): View
    {
        Gate::authorize('update', $budget);

        /** @var User $user */
        $user = $request->user();

        $expenseCategories = $user->categories()
            ->ofType(CategoryType::Expense)
            ->with('parent')
            ->orderBy('name')
            ->get();

        return view('budgets.edit', [
            'budget' => $budget,
            'categories' => $expenseCategories,
            'months' => $this->monthsList(),
        ]);
    }

    public function update(UpdateBudgetRequest $request, Budget $budget): RedirectResponse
    {
        Gate::authorize('update', $budget);

        try {
            $updated = $this->budgetService->update($budget, $request->validated());
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('budgets.index', ['year' => $updated->year, 'month' => $updated->month])
            ->with('status', 'Presupuesto actualizado correctamente.');
    }

    public function destroy(Budget $budget): RedirectResponse
    {
        Gate::authorize('delete', $budget);

        $year = $budget->year;
        $month = $budget->month;

        $this->budgetService->delete($budget);

        return redirect()
            ->route('budgets.index', ['year' => $year, 'month' => $month])
            ->with('status', 'Presupuesto eliminado correctamente.');
    }

    public function copyPrevious(CopyBudgetsRequest $request): RedirectResponse
    {
        Gate::authorize('create', Budget::class);

        /** @var User $user */
        $user = $request->user();
        $year = (int) $request->validated('year');
        $month = (int) $request->validated('month');

        $copied = $this->budgetService->copyFromPreviousMonth($user, $year, $month);

        if ($copied === 0) {
            return redirect()
                ->route('budgets.index', ['year' => $year, 'month' => $month])
                ->with('error', 'No había presupuestos nuevos que copiar desde el mes anterior.');
        }

        return redirect()
            ->route('budgets.index', ['year' => $year, 'month' => $month])
            ->with('status', "Se copiaron {$copied} presupuestos desde el mes anterior.");
    }

    /**
     * @return array<int, string>
     */
    private function monthsList(): array
    {
        return [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];
    }
}
