<?php
declare(strict_types=1);

final class HomeController extends Controller
{
    protected bool $requiereAuth = false;

    public function index(): void
    {
        if (Auth::check()) {
            $this->redirect('dashboard/index');
        }
        $this->view('home/index', [
            'titulo' => 'Plataforma de Análisis Financiero',
        ], 'auth');
    }
}
