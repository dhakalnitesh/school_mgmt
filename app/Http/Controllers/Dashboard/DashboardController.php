<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function __invoke(Request $request)
    {
        $stats = $this->dashboardService->getAll();

        return Inertia::render('Dashboard/Index', [
            'stats' => $stats,
        ]);
    }
}
