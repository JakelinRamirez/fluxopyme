<?php
/**
 * Pruebas HTTP de extremo a extremo contra XAMPP (http://localhost/fluxopyme).
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app_fluxopyme/config/config.php';
require dirname(__DIR__) . '/app_fluxopyme/core/bootstrap.php';

function req(string $url, ?array $post, string $jarFile): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_COOKIEJAR      => $jarFile,
        CURLOPT_COOKIEFILE     => $jarFile,
    ]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $eff  = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);
    return [$code, $body, $eff];
}

function loginAs(string $base, string $email, string $pass, string $jar): array {
    [, $b, ] = req($base . '?r=auth/login', null, $jar);
    preg_match('/name="_csrf" value="([^"]+)"/', $b, $m);
    return req($base . '?r=auth/autenticar', ['_csrf' => $m[1] ?? '', 'email' => $email, 'password' => $pass], $jar);
}

$empActiva = (int) DB::value('SELECT id_empresa FROM empresas WHERE estado = 1 ORDER BY nombre_comercial LIMIT 1');
$idPres = (int) DB::value('SELECT id_presupuesto FROM presupuestos WHERE id_empresa = ? LIMIT 1', [$empActiva]);
$idProy = (int) DB::value('SELECT id_proyeccion FROM proyecciones WHERE id_empresa = ? LIMIT 1', [$empActiva]);
$idPlan = (int) DB::value('SELECT id_planilla FROM planillas WHERE id_empresa = ? LIMIT 1', [$empActiva]);
$idPlanOtra = (int) DB::value('SELECT id_planilla FROM planillas WHERE id_empresa <> ? LIMIT 1', [$empActiva]);
$idGerente2 = (int) DB::value("SELECT id_usuario FROM usuarios WHERE email = 'gerente@pipil.sv'");

$base = 'http://localhost/fluxopyme/index.php';
$jar0 = tempnam(sys_get_temp_dir(), 'fx0_');
$jar1 = tempnam(sys_get_temp_dir(), 'fx1_');
$jar2 = tempnam(sys_get_temp_dir(), 'fx2_');
$jar3 = tempnam(sys_get_temp_dir(), 'fx3_');

$fails = 0;
function assertTrue(string $msg, bool $ok): void {
    global $fails;
    echo ($ok ? '  [OK] ' : '  [FALLO] ') . $msg . "\n";
    if (!$ok) $fails++;
}

// 1. Portada y Login
[$cHome, $bHome, ] = req($base, null, $jar0);
assertTrue('Portada pública (home/index) carga HTTP 200', $cHome === 200);
assertTrue('Portada muestra a los 5 integrantes (incl. Jaime Eduardo Vigil Cardona VC18049)', str_contains($bHome, 'VC18049') && str_contains($bHome, 'RH21014'));
assertTrue('Portada NO incluye botón de Registrarse', !stripos($bHome, 'Registrarse'));

[$cLog, $bLog, ] = req($base . '?r=auth/login', null, $jar0);
assertTrue('Login carga HTTP 200', $cLog === 200);
assertTrue('Login NO muestra accesos de demostración', !str_contains($bLog, 'Accesos de demostración'));

// 2. Administrador General
[$c, $b, $u] = loginAs($base, 'admin@fluxopyme.com', 'Admin2026!', $jar1);
assertTrue('Login Admin General entra al Dashboard', $c === 200 && str_contains($b, '¡Bienvenido/a'));
assertTrue('Admin General SÍ ve selector multi-empresa', str_contains($b, 'name="id_empresa"'));

$routes = [
    'dashboard/index', 'transaccion/index', 'transaccion/crear', 'categoria/index', 'categoria/crear',
    'reporte/index', 'reporte/imprimir', 'catalogo/index', 'catalogo/crear',
    'saldo/index', 'balance/index', 'balance/imprimir', 'resultados/index', 'resultados/imprimir',
    'analisis/horizontal', 'analisis/vertical', 'ratio/index', 'ratio/comparacion',
    'presupuesto/index', "presupuesto/comparativo&id=$idPres", "presupuesto/editar&id=$idPres",
    'proyeccion/index', "proyeccion/ver&id=$idProy",
    'empleado/index', 'empleado/crear', 'planilla/index', "planilla/ver&id=$idPlan", "planilla/imprimir&id=$idPlan",
    'empresa/index', 'empresa/crear', 'periodo/index', 'usuario/index', 'usuario/crear',
    'rol/index', 'rol/crear', 'sistema/parametros', 'sistema/auditoria', 'sistema/respaldo',
    'sistema/acerca', 'perfil/index',
];
$rFail = 0;
foreach ($routes as $r) {
    [$rc, $rb, $ru] = req($base . '?r=' . $r, null, $jar1);
    $bad = (bool) preg_match('/Fatal error|Parse error|Warning:|Notice:|Uncaught /i', $rb);
    if ($rc !== 200 || $bad || str_contains($ru, 'auth/login')) {
        echo "  [FALLO RUTA] $r -> HTTP $rc bad=" . ($bad ? '1' : '0') . "\n";
        $rFail++;
    }
}
assertTrue('40/40 rutas autenticadas (Admin General) HTTP 200 sin warnings (incl. Paginator)', $rFail === 0);

// Verificar márgenes 2026 saludables (<100% gastos)
$okMargen = true;
foreach (Empresa::listar() as $emp) {
    $res = Transaccion::resumenFinanciero((int) $emp['id_empresa'], ['desde' => '2026-01-01', 'hasta' => '2026-12-31']);
    if ($res['porcentaje_gastos'] === null || $res['porcentaje_gastos'] >= 100.0) {
        $okMargen = false;
    }
}
assertTrue('Todas las empresas demo tienen gastos 2026 < 100% de ingresos (superávit)', $okMargen);

// Aislamiento multi-empresa y .htaccess
[$cIso, , ] = req($base . "?r=planilla/ver&id=$idPlanOtra", null, $jar1);
assertTrue('Aislamiento multi-empresa (planilla de otra empresa devuelve 404)', $cIso === 404);
[$cCfg, , ] = req('http://localhost/fluxopyme/config/config.php', null, $jar0);
assertTrue('Protección .htaccess sobre config/config.php devuelve 403', $cCfg === 403);

// 3. Consultor (solo su empresa, sin selector ni empresas)
[, $bCons, ] = loginAs($base, 'consultor@elconstructor.sv', 'Consultor2026!', $jar2);
assertTrue('Consultor NO ve selector de cambio de empresas', !str_contains($bCons, 'name="id_empresa"'));
[$cEmpCons, , ] = req($base . '?r=empresa/index', null, $jar2);
[$cUsrCons, , ] = req($base . '?r=usuario/index', null, $jar2);
assertTrue('Consultor bloqueado en empresa/index (403) y usuario/index (403)', $cEmpCons === 403 && $cUsrCons === 403);

// 4. Administrador de Empresa (puede administrar usuarios de SU empresa, pero NO otras empresas ni otros admins)
[, $bGer, ] = loginAs($base, 'gerente@elconstructor.sv', 'Gerente2026!', $jar3);
assertTrue('Admin de Empresa NO ve selector de otras empresas', !str_contains($bGer, 'name="id_empresa"'));
[$cGerEmp, , ] = req($base . '?r=empresa/index', null, $jar3);
[$cGerUsr, $bGerUsr, ] = req($base . '?r=usuario/index', null, $jar3);
[$cGerRol, , ] = req($base . '?r=rol/index', null, $jar3);
[$cGerEditOtra, , ] = req($base . "?r=usuario/editar&id=$idGerente2", null, $jar3);
assertTrue('Admin de Empresa bloqueado en empresa/index (403) y rol/index (403)', $cGerEmp === 403 && $cGerRol === 403);
assertTrue('Admin de Empresa SÍ gestiona usuarios de su empresa (HTTP 200)', $cGerUsr === 200 && str_contains($bGerUsr, 'contador@elconstructor.sv') && !str_contains($bGerUsr, 'gerente@pipil.sv'));
assertTrue('Admin de Empresa bloqueado al intentar editar usuario de otra empresa (403)', $cGerEditOtra === 403);

// 5. Validar descargas nativas de Excel (.xlsx) en 8 módulos financieros
$p24 = (int) DB::value('SELECT id_periodo FROM periodos_fiscales WHERE id_empresa = ? AND anio = 2024', [$empActiva]);
$p25 = (int) DB::value('SELECT id_periodo FROM periodos_fiscales WHERE id_empresa = ? AND anio = 2025', [$empActiva]);
$excelUrls = [
    "balance/excel&periodo=$p25",
    "resultados/excel&periodo=$p25",
    "analisis/horizontalExcel&base=$p24&comp=$p25",
    "analisis/verticalExcel&periodo=$p25",
    "ratio/excel&periodo=$p25",
    "ratio/comparacionExcel&anio=2025",
    "reporte/excel&desde=2026-01-01&hasta=2026-12-31",
    "planilla/excel&id=$idPlan",
];
$excelOk = 0;
foreach ($excelUrls as $eu) {
    [$ec, $eb, ] = req($base . '?r=' . $eu, null, $jar1);
    $valid = false;
    if ($ec === 200 && substr($eb, 0, 2) === 'PK') {
        $tf = tempnam(sys_get_temp_dir(), 'fxx_');
        file_put_contents($tf, $eb);
        $z = new ZipArchive();
        if ($z->open($tf) === true) {
            $wb = $z->getFromName('xl/workbook.xml');
            $s1 = $z->getFromName('xl/worksheets/sheet1.xml');
            $st = $z->getFromName('xl/styles.xml');
            $valid = ($wb && $s1 && $st && @simplexml_load_string($wb) !== false && @simplexml_load_string($s1) !== false && @simplexml_load_string($st) !== false);
            $z->close();
        }
        @unlink($tf);
    }
    if ($valid) {
        $excelOk++;
    } else {
        echo "  [FALLO EXCEL] $eu (HTTP $ec, bytes=" . strlen($eb) . ")\n";
    }
}
assertTrue("8/8 descargas nativas Excel (.xlsx) válidas (OOXML ZIP + XML correcto)", $excelOk === count($excelUrls));

@unlink($jar0); @unlink($jar1); @unlink($jar2); @unlink($jar3);
echo "\nTotal fallos HTTP/Seguridad: $fails\n";
exit($fails > 0 ? 1 : 0);
