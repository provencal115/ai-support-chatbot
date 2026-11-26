<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Services\AnalyticsService;

final class AnalyticsController extends Controller
{
    public function index(Request $request): void
    {
        require_ability('analytics.view');
        $this->render('admin/analytics', [
            'title' => 'Analytics',
            'analytics' => (new AnalyticsService())->summary(),
            'useCharts' => true,
        ], 'layouts/admin');
    }
}
