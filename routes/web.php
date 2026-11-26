<?php

declare(strict_types=1);

use App\Controllers\Admin\AnalyticsController;
use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\ConversationController as AdminConversationController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\EnquiryController as AdminEnquiryController;
use App\Controllers\Admin\KnowledgeController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\ChatController;
use App\Controllers\EnquiryController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;

return static function (Router $router): void {
    $router->get('/', [ChatController::class, 'index']);
    $router->get('/chat', [ChatController::class, 'index']);
    $router->post('/chat/message', [ChatController::class, 'send']);
    $router->post('/chat/regenerate', [ChatController::class, 'regenerate']);
    $router->post('/chat/feedback', [ChatController::class, 'feedback']);
    $router->post('/chat/conversations', [ChatController::class, 'create']);
    $router->post('/chat/clear', [ChatController::class, 'clear']);
    $router->post('/chat/switch', [ChatController::class, 'switchConversation']);

    $router->get('/support', [EnquiryController::class, 'create']);
    $router->post('/support', [EnquiryController::class, 'store']);

    $router->group('/admin', [GuestMiddleware::class], static function (Router $router): void {
        $router->get('/login', [AuthController::class, 'show']);
        $router->post('/login', [AuthController::class, 'login']);
    });

    $router->group('/admin', [AuthMiddleware::class], static function (Router $router): void {
        $router->get('', [DashboardController::class, 'index']);
        $router->get('/analytics', [AnalyticsController::class, 'index']);
        $router->post('/logout', [AuthController::class, 'logout']);

        $router->get('/knowledge', [KnowledgeController::class, 'index']);
        $router->get('/knowledge/create', [KnowledgeController::class, 'create']);
        $router->post('/knowledge', [KnowledgeController::class, 'store']);
        $router->get('/knowledge/{id}/edit', [KnowledgeController::class, 'edit']);
        $router->post('/knowledge/{id}/toggle', [KnowledgeController::class, 'toggle']);
        $router->post('/knowledge/{id}/delete', [KnowledgeController::class, 'destroy']);
        $router->post('/knowledge/{id}', [KnowledgeController::class, 'update']);

        $router->get('/categories', [CategoryController::class, 'index']);
        $router->get('/categories/create', [CategoryController::class, 'create']);
        $router->post('/categories', [CategoryController::class, 'store']);
        $router->get('/categories/{id}/edit', [CategoryController::class, 'edit']);
        $router->post('/categories/{id}/delete', [CategoryController::class, 'destroy']);
        $router->post('/categories/{id}', [CategoryController::class, 'update']);

        $router->get('/conversations', [AdminConversationController::class, 'index']);
        $router->get('/conversations/{id}', [AdminConversationController::class, 'show']);

        $router->get('/enquiries', [AdminEnquiryController::class, 'index']);
        $router->get('/enquiries/{id}', [AdminEnquiryController::class, 'show']);
        $router->post('/enquiries/{id}/notify', [AdminEnquiryController::class, 'notify']);
        $router->post('/enquiries/{id}', [AdminEnquiryController::class, 'update']);

        $router->get('/settings', [SettingsController::class, 'index']);
        $router->post('/settings/password', [SettingsController::class, 'password']);
        $router->post('/settings', [SettingsController::class, 'update']);
    });
};
