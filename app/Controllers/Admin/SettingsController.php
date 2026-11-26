<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Admin;
use App\Services\BusinessSettings;

final class SettingsController extends Controller
{
    public function index(Request $request): void
    {
        require_ability('settings.manage');
        $this->render('admin/settings/index', [
            'title' => 'Settings',
            'settings' => BusinessSettings::managed(),
            'openaiConfigured' => openai_configured(),
            'model' => (string) config('openai.model'),
            'environment' => (string) config('app.env'),
            'appUrl' => (string) config('app.url'),
        ], 'layouts/admin');
    }

    public function update(Request $request): void
    {
        require_ability('settings.manage');
        $data = [
            'business_name' => $request->string('business_name'),
            'assistant_name' => $request->string('assistant_name'),
            'welcome_message' => $request->string('welcome_message'),
            'support_email' => $request->string('support_email'),
            'support_phone' => $request->string('support_phone'),
            'business_hours' => $request->string('business_hours'),
        ];
        $validator = Validator::make($data, [
            'business_name' => 'required|min:2|max:120',
            'assistant_name' => 'required|min:2|max:120',
            'welcome_message' => 'required|min:10|max:500',
            'support_email' => 'required|email|max:190',
            'support_phone' => 'required|phone|max:40',
            'business_hours' => 'required|min:3|max:255',
        ]);
        if ($validator->fails()) {
            $this->failValidation($request, $validator->errors());
        }

        BusinessSettings::save($data);
        log_activity('settings.update', 'Updated application settings.');
        set_flash('success', 'Settings saved. New conversations use the updated welcome message. Update the contact knowledge article if public details changed.');
        $this->redirect('/admin/settings');
    }

    public function password(Request $request): void
    {
        require_ability('settings.manage');
        $admin = current_admin();
        $data = [
            'current_password' => (string) $request->input('current_password', ''),
            'new_password' => (string) $request->input('new_password', ''),
            'new_password_confirmation' => (string) $request->input('new_password_confirmation', ''),
        ];
        $validator = Validator::make($data, [
            'current_password' => 'required|max:200',
            'new_password' => 'required|password|confirmed|max:200',
        ]);
        if ($validator->fails()) {
            $this->failValidation($request, $validator->errors());
        }

        if ($admin === null || !password_verify($data['current_password'], (string) $admin['password_hash'])) {
            $this->failValidation($request, ['current_password' => 'The current password is not correct.']);
        }

        Admin::updatePassword((int) $admin['id'], password_hash($data['new_password'], PASSWORD_DEFAULT));
        Session::regenerate();
        log_activity('settings.password', 'Changed the admin password.');
        set_flash('success', 'Password updated.');
        $this->redirect('/admin/settings');
    }
}
