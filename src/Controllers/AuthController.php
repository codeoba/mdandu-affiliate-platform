<?php

namespace App\Controllers;

use App\Auth;
use App\View;

class AuthController
{
    public function loginForm(): void
    {
        if (Auth::user()) {
            View::redirect('/');
        }
        View::render('login', ['title' => 'Ingia Kwenye Akaunti']);
    }

    public function login(): void
    {
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/login', null, 'Token ya usalama si sahihi.');
        }
        $user = Auth::login((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''));
        if (!$user) {
            View::redirect('/login', null, 'Barua pepe au nenosiri si sahihi.');
        }
        $dest = match ($user['role']) {
            'admin' => '/admin',
            'merchant' => '/merchant',
            'affiliate' => '/affiliate',
            default => '/',
        };
        View::redirect($dest, 'Karibu tena, ' . $user['name'] . '!');
    }

    public function registerForm(): void
    {
        if (Auth::user()) {
            View::redirect('/');
        }
        View::render('register', [
            'title' => 'Fungua Akaunti Bure',
            'sponsor' => strtoupper(trim((string)($_GET['sponsor'] ?? ''))),
        ]);
    }

    public function register(): void
    {
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/register', null, 'Token ya usalama si sahihi.');
        }
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? $password);
        if ($password !== $confirm) {
            View::redirect('/register', null, 'Nenosiri na uthibitisho wa nenosiri havifanani.');
        }
        try {
            $user = Auth::register(
                (string)($_POST['name'] ?? ''),
                (string)($_POST['email'] ?? ''),
                (string)($_POST['phone'] ?? ''),
                $password,
                (string)($_POST['role'] ?? 'affiliate'),
                (string)($_POST['sponsor_code'] ?? ''),
                (string)($_POST['location'] ?? ''),
                (string)($_POST['payout_method'] ?? 'M-Pesa'),
                (string)($_POST['payout_account'] ?? '')
            );
            $dest = $user['role'] === 'merchant' ? '/merchant' : ($user['role'] === 'affiliate' ? '/affiliate' : '/my-orders');
            View::redirect($dest, 'Akaunti yako imeundwa! Kodi yako ya mwaliko ni ' . $user['ref_code']);
        } catch (\Throwable $e) {
            View::redirect('/register', null, $e->getMessage());
        }
    }

    public function forgotPasswordForm(): void
    {
        View::render('forgot_password', ['title' => 'Weka Upya Nenosiri']);
    }

    public function resetPassword(): void
    {
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/forgot-password', null, 'Token ya usalama si sahihi.');
        }
        try {
            Auth::resetPasswordByEmailAndPhone(
                (string)($_POST['email'] ?? ''),
                (string)($_POST['phone'] ?? ''),
                (string)($_POST['new_password'] ?? '')
            );
            View::redirect('/login', 'Nenosiri limebadilishwa! Ingia sasa na nenosiri jipya.');
        } catch (\Throwable $e) {
            View::redirect('/forgot-password', null, $e->getMessage());
        }
    }

    public function logout(): void
    {
        Auth::logout();
        View::redirect('/', 'Umetoka kwenye akaunti.');
    }
}
