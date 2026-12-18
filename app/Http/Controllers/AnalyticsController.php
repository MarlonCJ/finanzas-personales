<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $analyticsService
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $months = (int) $request->query('meses', 6);

        $report = $this->analyticsService->buildReport($user, $months);

        return view('analytics.index', $report);
    }
}
