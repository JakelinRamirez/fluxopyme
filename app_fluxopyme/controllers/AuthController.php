<?php
declare(strict_types=1);

final class AuthController extends Controller
{
    protected bool $requiereAuth = false;

    public function login(): void
    {
        if (Auth::check()) {
            $this->redirect('dashboard/index');
        }
        $this->view('auth/login', ['titulo' => 'Iniciar sesión'], 'auth');
    }

    public function autenticar(): void
    {
        $this->requirePost();
        $email = (string) $this->input('email', '');
        $password = (string) ($_POST['password'] ?? '');

        $errores = Validator::make(['email' => $email, 'password' => $password], [
            'email'    => 'required|email|max:150',
            'password' => 'required|max:100',
        ], ['email' => 'El correo', 'password' => 'La contraseña']);
        if ($errores) {
            $this->backWithErrors($errores, 'auth/login');
        }

        [$ok, $mensaje] = Auth::attempt($email, $password);
        if (!$ok) {
            $_SESSION['_old'] = ['email' => $email];
            flash('danger', $mensaje);
            $this->redirect('auth/login');
        }

        $intended = $_SESSION['_intended'] ?? null;
        unset($_SESSION['_intended']);
        if (is_string($intended) && str_contains($intended, 'index.php') && !str_contains($intended, 'auth/')) {
            header('Location: ' . $intended);
            exit;
        }
        $this->redirect(Auth::can('dashboard.ver') ? 'dashboard/index' : 'perfil/index');
    }

    public function salir(): void
    {
        $this->requirePost();
        Auth::logout();
        session_start();
        flash('success', 'Sesión cerrada correctamente.');
        $this->redirect('auth/login');
    }
}
