<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;

final class AuthController extends Controller
{
    public function login(): void
    {
        if (App::auth()->check()) {
            $this->redirect('dashboard');
        }
        $this->view('auth/login', [
            'error'     => '',
            'csrf'      => $this->csrfToken(),
            'activated' => isset($_GET['activated']),
        ], 'auth');
    }

    public function loginPost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $email = (string)$this->input('email', '');
        $password = (string)$this->input('password', '');

        if (App::auth()->attempt($email, $password)) {
            if (App::auth()->user()['must_change_password'] ?? false) {
                $this->redirect('profile&password_required=1');
            }
            $this->redirect('dashboard');
        }

        $this->view('auth/login', [
            'error'     => 'Invalid email or password.',
            'csrf'      => $this->csrfToken(),
            'activated' => false,
        ], 'auth');
    }

    public function logout(): void
    {
        App::auth()->logout();
        $this->redirect('login');
    }
}
