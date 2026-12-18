<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CategoryType;
use App\Http\Requests\Categories\StoreCategoryRequest;
use App\Http\Requests\Categories\UpdateCategoryRequest;
use App\Models\Category;
use App\Models\User;
use App\Services\CategoryService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryService $categoryService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Category::class);

        /** @var User $user */
        $user = $request->user();

        $categories = $user->categories()
            ->whereNull('parent_id')
            ->withCount('transactions')
            ->with(['children' => fn ($query) => $query->withCount('transactions')->orderBy('name')])
            ->orderBy('name')
            ->get();

        return view('categories.index', [
            'incomeCategories' => $categories->where('type', CategoryType::Income)->values(),
            'expenseCategories' => $categories->where('type', CategoryType::Expense)->values(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Category::class);

        /** @var User $user */
        $user = $request->user();

        $parentCategories = $user->categories()
            ->whereNull('parent_id')
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        $presetType = $request->string('type')->value();
        $presetParentId = $request->string('parent_id')->value();

        return view('categories.create', [
            'categoryTypes' => CategoryType::cases(),
            'parentCategories' => $parentCategories,
            'presetType' => in_array($presetType, array_column(CategoryType::cases(), 'value'), true) ? $presetType : null,
            'presetParentId' => ctype_digit($presetParentId) ? $presetParentId : null,
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('create', Category::class);

        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        try {
            $this->categoryService->create($user, $validated);
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('categories.index')
            ->with('status', 'Categoría creada correctamente.');
    }

    public function edit(Request $request, Category $category): View
    {
        Gate::authorize('update', $category);

        /** @var User $user */
        $user = $request->user();

        $parentCategories = $user->categories()
            ->whereNull('parent_id')
            ->whereKeyNot($category->id)
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        return view('categories.edit', [
            'category' => $category,
            'categoryTypes' => CategoryType::cases(),
            'parentCategories' => $parentCategories,
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        Gate::authorize('update', $category);

        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active');

        try {
            $this->categoryService->update($category, $validated);
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('categories.index')
            ->with('status', 'Categoría actualizada correctamente.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        try {
            $this->categoryService->delete($category);
        } catch (DomainException $exception) {
            return redirect()
                ->route('categories.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('categories.index')
            ->with('status', 'Categoría eliminada correctamente.');
    }
}
