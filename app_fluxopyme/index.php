<?php
/**
 * FluxoPyme - Punto de entrada único (Front Controller)
 * Universidad de El Salvador - Análisis Financiero (ANF115) - Grupo 2
 */
declare(strict_types=1);

require __DIR__ . '/config/config.php';
require __DIR__ . '/core/bootstrap.php';

$ruta = is_string($_GET['r'] ?? null) ? $_GET['r'] : (Auth::check() ? 'dashboard/index' : 'home/index');
Router::dispatch($ruta);
