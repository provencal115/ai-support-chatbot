<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Models\ActivityLog;
use App\Models\Conversation;
use App\Services\AnalyticsService;

final class DashboardController extends Controller
{
    public function index(Request $request): void
    {
        require_ability('dashboard.view');
        $analytics = (new AnalyticsService())->summary();
        $this->render('admin/dashboard', [
            'title' => 'Dashboard',
            'analytics' => $analytics,
            'activity' => ActivityLog::recent(6),
            'recentConversations' => Conversation::adminList('', 6, 0),
            'useCharts' => true,
        ], 'layouts/admin');
    }
}
