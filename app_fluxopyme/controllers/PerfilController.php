<?php
declare(strict_types=1);

final class PerfilController extends Controller
{
    protected bool $requiereEmpresa = false;

    public function index(): void
    {
        $this->view('perfil/index', [
            'titulo'   => 'Mi perfil',
            'subtitulo'=> 'Información personal y seguridad de la cuenta',
            'usuario'  => Auth::user(),
            'empresas' => Auth::empresas(),
        ]);
    }

    public function cambiarPassword(): void
    {
        $this->requirePost();
        $actual = (string) ($_POST['password_actual'] ?? '');
        $nueva  = (string) ($_POST['password_nueva'] ?? '');
        $conf   = (string) ($_POST['password_confirmacion'] ?? '');

        $errores = Validator::make(['password_actual' => $actual, 'password_nueva' => $nueva], [
            'password_actual' => 'required',
            'password_nueva'  => 'required|password',
        ], ['password_actual' => 'La contraseña actual', 'password_nueva' => 'La nueva contraseña']);

        if (!$errores && $nueva !== $conf) {
            $errores['password_confirmacion'] = 'La confirmación no coincide con la nueva contraseña.';
        }
        $user = DB::one('SELECT password_hash FROM usuarios WHERE id_usuario = ?', [Auth::id()]);
        if (!$errores && (!$user || !password_verify($actual, $user['password_hash']))) {
            $errores['password_actual'] = 'La contraseña actual es incorrecta.';
        }
        if ($errores) {
            $this->backWithErrors($errores, 'perfil/index');
        }

        DB::exec('UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?', [password_hash($nueva, PASSWORD_DEFAULT), Auth::id()]);
        Auditoria::registrar('Seguridad', 'CAMBIO_PASSWORD', 'El usuario cambió su contraseña');
        flash('success', 'Contraseña actualizada correctamente.');
        $this->redirect('perfil/index');
    }
}
