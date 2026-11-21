<?php
/**
 * Suite de pruebas automatizadas de los servicios financieros de FluxoPyme.
 * Ejecutar: php tests/run.php
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app_fluxopyme/config/config.php';
require dirname(__DIR__) . '/app_fluxopyme/core/bootstrap.php';

$passed = 0;
$failed = 0;

function check(string $name, bool $cond, string $detail = ''): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [OK] $name\n";
    } else {
        $failed++;
        echo "  [FALLO] $name" . ($detail ? " -> $detail" : '') . "\n";
    }
}

echo "=== FluxoPyme · Pruebas automatizadas ===\n\n";

// 1. Cálculos de Dashboard (Criterio 5)
echo "1. Dashboard y % de gastos (Criterio 5)\n";
$r1 = Transaccion::calcularIndicadores(10000.00, 6500.00);
check('Ingresos=10000, Gastos=6500 -> Resultado=3500', $r1['resultado'] === 3500.0);
check('Porcentaje de gastos = 65.00%', $r1['porcentaje_gastos'] === 65.0);
$r0 = Transaccion::calcularIndicadores(0.00, 500.00);
check('Ingresos=0 -> % gastos es null (evita división por cero)', $r0['porcentaje_gastos'] === null);

// 2. Balance General y Ecuación Patrimonial en BD
echo "\n2. Balance General y Ecuación Patrimonial (5 empresas × 2024 y 2025)\n";
$empresas = Empresa::listar();
check('Existen 5 empresas demo', count($empresas) === 5);
foreach ($empresas as $emp) {
    foreach ([2024, 2025] as $anio) {
        $p = Periodo::porAnio((int) $emp['id_empresa'], $anio);
        $bg = BalanceGeneralService::calcular((int) $emp['id_empresa'], (int) $p['id_periodo']);
        check("{$emp['nombre_comercial']} $anio cuadra (A=P+C)", $bg['cuadra'] && $bg['tiene_datos'], "dif={$bg['diferencia']}");
    }
}

// 3. Estado de Resultados (Reserva legal 7% + ISR 25%/30%)
echo "\n3. Estado de Resultados (El Salvador: Reserva 7%, ISR 25%/30%)\n";
$cuentasMock = [
    ['id_cuenta' => 1, 'id_padre' => null, 'codigo' => '4', 'nombre' => 'ING', 'nivel' => 1, 'grupo' => 4, 'naturaleza' => 'ACREEDORA', 'rubro' => null, 'acepta_movimiento' => 0],
    ['id_cuenta' => 2, 'id_padre' => 1, 'codigo' => '4.1', 'nombre' => 'VENTAS', 'nivel' => 2, 'grupo' => 4, 'naturaleza' => 'ACREEDORA', 'rubro' => 'VENTAS', 'acepta_movimiento' => 0],
    ['id_cuenta' => 3, 'id_padre' => 2, 'codigo' => '4.1.01', 'nombre' => 'Ventas', 'nivel' => 3, 'grupo' => 4, 'naturaleza' => 'ACREEDORA', 'rubro' => null, 'acepta_movimiento' => 1],
    ['id_cuenta' => 4, 'id_padre' => null, 'codigo' => '5', 'nombre' => 'GAST', 'nivel' => 1, 'grupo' => 5, 'naturaleza' => 'DEUDORA', 'rubro' => null, 'acepta_movimiento' => 0],
    ['id_cuenta' => 5, 'id_padre' => 4, 'codigo' => '5.1', 'nombre' => 'CV', 'nivel' => 2, 'grupo' => 5, 'naturaleza' => 'DEUDORA', 'rubro' => 'COSTO_VENTAS', 'acepta_movimiento' => 0],
    ['id_cuenta' => 6, 'id_padre' => 5, 'codigo' => '5.1.01', 'nombre' => 'Costo', 'nivel' => 3, 'grupo' => 5, 'naturaleza' => 'DEUDORA', 'rubro' => null, 'acepta_movimiento' => 1],
    ['id_cuenta' => 7, 'id_padre' => 4, 'codigo' => '5.2', 'nombre' => 'GO', 'nivel' => 2, 'grupo' => 5, 'naturaleza' => 'DEUDORA', 'rubro' => 'GASTO_OPERACION', 'acepta_movimiento' => 0],
    ['id_cuenta' => 8, 'id_padre' => 7, 'codigo' => '5.2.01', 'nombre' => 'Gastos', 'nivel' => 3, 'grupo' => 5, 'naturaleza' => 'DEUDORA', 'rubro' => null, 'acepta_movimiento' => 1],
];
$erMock = EstadoResultadosService::calcularDesdeDatos($cuentasMock, [3 => 100000.0, 6 => 60000.0, 8 => 20000.0], ['capital_social' => 50000.0]);
check('Utilidad bruta = $40,000', $erMock['utilidad_bruta'] === 40000.0);
check('Utilidad operativa = $20,000', $erMock['utilidad_operativa'] === 20000.0);
check('Reserva legal (7% de 20,000) = $1,400', $erMock['reserva_legal'] === 1400.0);
check('Tasa ISR (ventas <= 150k) = 25%', $erMock['tasa_isr'] === 25.0);
check('ISR = 25% de 18,600 = $4,650', $erMock['isr'] === 4650.0);
check('Utilidad neta = $13,950', $erMock['utilidad_neta'] === 13950.0);

// 4. Análisis Horizontal y Vertical
echo "\n4. Análisis Horizontal y Vertical\n";
$vAum = AnalisisHorizontalService::variacion(1000.0, 1250.0, 1.0);
check('Horizontal 1000 -> 1250: Δ=250, %=25, Aumento', $vAum['delta'] === 250.0 && $vAum['pct'] === 25.0 && $vAum['estado'] === 'Aumento');
$vCero = AnalisisHorizontalService::variacion(0.0, 500.0, 1.0);
check('Horizontal base 0 -> pct=null (sin div/0)', $vCero['pct'] === null && $vCero['estado'] === 'Aumento');
$e1 = (int) $empresas[0]['id_empresa'];
$p25 = Periodo::porAnio($e1, 2025);
$av = AnalisisVerticalService::calcular($e1, (int) $p25['id_periodo']);
check('Vertical nivel 1 Activo = 100%', $av['balance'][1][0]['peso'] === 100.0);

// 5. 9 Ratios Financieros y Comparador Sectorial comparacion()
echo "\n5. Ratios financieros y comparacion() sectorial\n";
$ratios = RatioService::calcular($e1, (int) $p25['id_periodo']);
check('Calcula exactamente 9 ratios', count($ratios['ratios']) === 9);
check('Usa promedio con período anterior (2024)', $ratios['uso_promedio_prev'] === true);
$comp = RatioService::comparacion($e1, 2025);
check('comparacion() excluye a la empresa evaluada (2 competidoras en Comercio)', count($comp['competidoras']) === 2);
$idsComp = array_column($comp['competidoras'], 'id_empresa');
check('Empresa evaluada NO aparece en competidoras', !in_array($e1, $idsComp, true));

// 6. Planilla El Salvador (ISSS, AFP, Renta Decreto 10, Aguinaldo Dic y Quincena 25 Ene)
echo "\n6. Planilla El Salvador (ISSS, AFP, Renta, Aguinaldo y Quincena 25)\n";
$tabla = Parametro::tablaRenta();
$params = [
    'isss_laboral' => 3.0, 'isss_patronal' => 7.5, 'isss_tope' => 1000.0,
    'afp_laboral' => 7.25, 'afp_patronal' => 8.75, 'afp_tope' => 7045.06, 'insaforp' => 1.0,
    'aguinaldo_exento_renta' => 1500.0, 'quincena25_tope_salario' => 1500.0, 'quincena25_porcentaje' => 50.0,
];
// Salario $500 -> ISSS $15, AFP $36.25, Gravado $448.75 (<= $550 -> exento)
$pl1 = PlanillaService::calcularEmpleado(500.00, $params, $tabla, true, 2026, 10, '2023-01-01');
check('Salario $500 (Oct): ISSS=$15, AFP=$36.25, Renta=$0', $pl1['isss_laboral'] === 15.0 && $pl1['afp_laboral'] === 36.25 && $pl1['renta'] === 0.0);
// Salario $1,500 -> ISSS tope $30, AFP $108.75, Gravado $1,361.25 (Tramo III: (1361.25-895.24)*20% + 60 = 153.20)
$pl2 = PlanillaService::calcularEmpleado(1500.00, $params, $tabla, true, 2026, 10, '2022-01-01');
check('Salario $1,500 (Oct): ISSS tope=$30, AFP=$108.75, Renta=$153.20', $pl2['isss_laboral'] === 30.0 && $pl2['afp_laboral'] === 108.75 && $pl2['renta'] === 153.20, "renta={$pl2['renta']}");

// Aguinaldo diciembre: 1-3 años = 15d; 3-10 años = 19d; >= 10 años = 21d
$ag15 = PlanillaService::calcularAguinaldo(600.00, '2024-06-01', 2026);
$ag19 = PlanillaService::calcularAguinaldo(600.00, '2022-01-01', 2026);
$ag21 = PlanillaService::calcularAguinaldo(600.00, '2015-01-01', 2026);
check('Aguinaldo Dic ($600): 15d=$300, 19d=$380, 21d=$420', $ag15 === 300.0 && $ag19 === 380.0 && $ag21 === 420.0, "$ag15 / $ag19 / $ag21");
$plDic = PlanillaService::calcularEmpleado(1500.00, $params, $tabla, true, 2026, 12, '2022-01-01');
check('Aguinaldo Dic ($1,500 -> $950 <= $1,500 exento) no aumenta Renta', $plDic['aguinaldo'] === 950.0 && $plDic['renta'] === 153.20);

// Quincena 25 enero: 50% si salario <= $1,500 (libre deducciones); $0 si > $1,500
$plEneOk = PlanillaService::calcularEmpleado(1000.00, $params, $tabla, true, 2026, 1, '2024-01-01');
$plEneNo = PlanillaService::calcularEmpleado(1650.00, $params, $tabla, true, 2026, 1, '2024-01-01');
check('Quincena 25 Ene: $1,000 recibe $500 libres; $1,650 recibe $0', $plEneOk['quincena25'] === 500.0 && $plEneNo['quincena25'] === 0.0);

// Contabilización automática al aprobar planilla en gastos
$gastosAntes = Transaccion::resumenFinanciero($e1, ['desde' => '2026-01-01', 'hasta' => '2026-12-31'])['gastos'];
$lineasDic = PlanillaService::calcularParaEmpresa($e1, 2026, 12);
$idPlanTest = Planilla::crearConDetalle($e1, 2026, 12, 1, $lineasDic);
$resAprob = Planilla::aprobar($idPlanTest, $e1, 1, true);
$gastosDespues = Transaccion::resumenFinanciero($e1, ['desde' => '2026-01-01', 'hasta' => '2026-12-31'])['gastos'];
check('Aprobar planilla contabiliza automáticamente en Gastos', $resAprob['contabilizada'] && $resAprob['movimientos'] === 3 && abs(($gastosDespues - $gastosAntes) - $resAprob['total_gastos']) < 0.02);
DB::exec("DELETE FROM transacciones WHERE id_empresa = ? AND numero_comprobante LIKE 'PLAN-2026-12%'", [$e1]);
DB::exec('DELETE FROM planillas WHERE id_planilla = ?', [$idPlanTest]);

// 7. Proyecciones y Backup
echo "\n7. Proyecciones y Respaldo SQL\n";
$proys = Proyeccion::listar($e1);
$resProy = ProyeccionService::calcular($e1, $proys[0]);
check('Proyección genera 3 escenarios (pesimista, base, optimista)', count($resProy['escenarios']) === 3);
$sql = BackupService::generarSql();
check('BackupService genera SQL completo sin mysqldump', str_contains($sql, 'CREATE TABLE `empresas`') && str_contains($sql, 'INSERT INTO `usuarios`'));

echo "\n=========================================\n";
echo "Resultado: $passed pruebas OK, $failed fallos.\n";
exit($failed > 0 ? 1 : 0);
