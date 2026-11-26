<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Admin;
use App\Services\AuthService;
use App\Services\RateLimiter;

final class AuthController extends Controller
{
    public function show(Request $request): void
    {
        $this->render('admin/auth/login', [
            'title' => 'Admin sign in',
        ], 'layouts/minimal');
    }

    public function login(Request $request): void
    {
        $limiter = new RateLimiter();
        $key = 'login:' . client_ip();
        if ($limiter->tooMany($key, (int) config('app.login_limit'), (int) config('app.login_window'))) {
            set_flash('error', 'Too many sign-in attempts. Please wait a few minutes and try again.');
            $this->redirect('/admin/login');
        }

        $data = [
            'email' => $request->string('email'),
            'password' => (string) $request->input('password', ''),
        ];
        $validator = Validator::make($data, [
            'email' => 'required|email|max:190',
            'password' => 'required|max:200',
        ]);
        if ($validator->fails()) {
            $limiter->hit($key, (int) config('app.login_window'));
            $this->failValidation($request, $validator->errors());
        }

        $admin = (new AuthService())->attempt($data['email'], $data['password']);
        if ($admin === null) {
            $limiter->hit($key, (int) config('app.login_window'));
            set_flash('error', 'Those details were not recognised.');
            set_old(['email' => $data['email']]);
            $this->redirect('/admin/login');
        }

        $limiter->clear($key);
        Session::regenerate();
        Session::put('admin_id', (int) $admin['id']);
        reset_current_admin();
        Admin::touchLogin((int) $admin['id']);
        log_activity('auth.login', 'Signed in.');
        $this->redirect('/admin');
    }

    public function logout(Request $request): void
    {
        $admin = current_admin();
        if ($admin !== null) {
            log_activity('auth.logout', 'Signed out.');
        }
        Session::destroy();
        reset_current_admin();
        $this->redirect('/admin/login');
    }
}
