<?php
/**
 * Script de población de datos de demostración (El Salvador, USD) para FluxoPyme.
 * Ejecutar por CLI: php tools/generar_seed.php
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit('Solo ejecutable desde consola.');
}

require dirname(__DIR__) . '/app_fluxopyme/config/config.php';
require dirname(__DIR__) . '/app_fluxopyme/core/bootstrap.php';

echo "Cargando datos demo en " . DB_NAME . "...\n";

// Verificar si ya existen empresas para evitar duplicados
$existen = (int) DB::value('SELECT COUNT(*) FROM empresas');
if ($existen > 0) {
    echo "Limpiando tablas de datos operativos para regenerar seed limpio...\n";
    DB::exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ([
        'auditoria', 'proyecciones', 'presupuesto_detalle', 'presupuestos',
        'planilla_detalle', 'planillas', 'empleados', 'transacciones',
        'categorias', 'saldos_cuenta', 'cuentas_contables', 'periodos_fiscales',
        'usuario_empresa', 'empresas', 'usuarios',
    ] as $t) {
        DB::exec("TRUNCATE TABLE `$t`");
    }
    DB::exec('SET FOREIGN_KEY_CHECKS = 1');
}

// 1. Crear usuarios demo (Admin General + Administradores de Empresa + roles internos)
$usuariosDemo = [
    ['admin',     1, 'Administrador General',                'admin@fluxopyme.com',       'Admin2026!'],
    ['gerente1',  2, 'Jakelin Ramírez (Admin Empresa)',      'gerente@elconstructor.sv',  'Gerente2026!'],
    ['gerente2',  2, 'Jaime Vigil (Admin Empresa)',          'gerente@pipil.sv',          'Gerente2026!'],
    ['contador',  3, 'Stefany Hernández (Contador)',         'contador@elconstructor.sv', 'Contador2026!'],
    ['analista',  4, 'David Vásquez (Analista)',             'analista@elconstructor.sv', 'Analista2026!'],
    ['rrhh',      5, 'Santiago Del Pinal (RR. HH.)',         'rrhh@elconstructor.sv',     'Rrhh2026!'],
    ['consultor', 6, 'Consultor Externo',                    'consultor@elconstructor.sv','Consultor2026!'],
];
$userIds = [];
foreach ($usuariosDemo as [$clave, $idRol, $nombre, $email, $pass]) {
    $userIds[$clave] = DB::insert('usuarios', [
        'id_rol'        => $idRol,
        'nombre'        => $nombre,
        'email'         => $email,
        'password_hash' => password_hash($pass, PASSWORD_DEFAULT),
        'estado'        => 1,
    ]);
}

// 2. Definir 5 empresas salvadoreñas ficticias (3 Comercio, 2 Servicios)
$empresasDef = [
    [
        'id_sector' => 1,
        'razon_social' => 'Ferretería El Constructor, S.A. de C.V.',
        'nombre_comercial' => 'Ferretería El Constructor',
        'nit' => '0614-150318-101-4',
        'nrc' => '274815-3',
        'actividad_economica' => 'Venta al por menor de artículos de ferretería y materiales de construcción',
        'tipo_contribuyente' => 'PEQUEÑO',
        'direccion' => 'Alameda Juan Pablo II, Local 14',
        'municipio' => 'San Salvador',
        'telefono' => '2225-4100',
        'email' => 'finanzas@elconstructor.sv',
        'capital_social' => 60000.00,
        'aplica_reserva_legal' => 1,
        'escala' => 1.0,
        'margen_bruto' => 0.34,
        'gasto_op_pct' => 0.21,
        'deuda_pct' => 0.42,
    ],
    [
        'id_sector' => 1,
        'razon_social' => 'Distribuidora Cuscatlán, S.A. de C.V.',
        'nombre_comercial' => 'Distribuidora Cuscatlán',
        'nit' => '0210-220715-102-8',
        'nrc' => '241908-6',
        'actividad_economica' => 'Distribución mayorista de abarrotes y productos de consumo masivo',
        'tipo_contribuyente' => 'MEDIANO',
        'direccion' => 'Av. Independencia Sur #42',
        'municipio' => 'Santa Ana',
        'telefono' => '2440-1820',
        'email' => 'contabilidad@cuscatlan.sv',
        'capital_social' => 85000.00,
        'aplica_reserva_legal' => 1,
        'escala' => 1.45,
        'margen_bruto' => 0.28,
        'gasto_op_pct' => 0.17,
        'deuda_pct' => 0.54,
    ],
    [
        'id_sector' => 1,
        'razon_social' => 'Agroservicios Los Volcanes, S.A. de C.V.',
        'nombre_comercial' => 'Agroservicios Los Volcanes',
        'nit' => '1217-091119-103-2',
        'nrc' => '298340-1',
        'actividad_economica' => 'Comercialización de insumos agrícolas, semillas y equipo de riego',
        'tipo_contribuyente' => 'PEQUEÑO',
        'direccion' => 'Carretera Panamericana Km 136',
        'municipio' => 'San Miguel',
        'telefono' => '2661-3950',
        'email' => 'admin@losvolcanes.sv',
        'capital_social' => 50000.00,
        'aplica_reserva_legal' => 1,
        'escala' => 0.88,
        'margen_bruto' => 0.31,
        'gasto_op_pct' => 0.19,
        'deuda_pct' => 0.48,
    ],
    [
        'id_sector' => 2,
        'razon_social' => 'Soluciones Digitales Pipil, S.A. de C.V.',
        'nombre_comercial' => 'Soluciones Digitales Pipil',
        'nit' => '0501-040620-104-9',
        'nrc' => '312045-7',
        'actividad_economica' => 'Desarrollo de software empresarial, consultoría TI y soporte técnico',
        'tipo_contribuyente' => 'PEQUEÑO',
        'direccion' => 'Calle Cuscatlán Poniente, Edif. Torre Sur, Of. 302',
        'municipio' => 'Antiguo Cuscatlán',
        'telefono' => '2243-7710',
        'email' => 'finanzas@pipildigital.sv',
        'capital_social' => 35000.00,
        'aplica_reserva_legal' => 1,
        'escala' => 0.78,
        'margen_bruto' => 0.58,
        'gasto_op_pct' => 0.36,
        'deuda_pct' => 0.30,
    ],
    [
        'id_sector' => 2,
        'razon_social' => 'Clínica Dental Sonrisa Salvadoreña, S.A. de C.V.',
        'nombre_comercial' => 'Clínica Sonrisa Salvadoreña',
        'nit' => '0511-180917-105-5',
        'nrc' => '263512-9',
        'actividad_economica' => 'Servicios odontológicos especializados, ortodoncia y radiología dental',
        'tipo_contribuyente' => 'PEQUEÑO',
        'direccion' => 'Paseo El Carmen #18',
        'municipio' => 'Santa Tecla',
        'telefono' => '2228-6430',
        'email' => 'gerencia@sonrisasv.com',
        'capital_social' => 45000.00,
        'aplica_reserva_legal' => 1,
        'escala' => 0.70,
        'margen_bruto' => 0.62,
        'gasto_op_pct' => 0.42,
        'deuda_pct' => 0.36,
    ],
];

$nombresEmp = [
    ['Carlos Alberto', 'Mendoza Rivas', 'Gerente General', 'ADMINISTRACION', 1650.00],
    ['María Elena', 'Castro de López', 'Contadora General', 'ADMINISTRACION', 1100.00],
    ['José Roberto', 'Flores Aguilar', 'Auxiliar Contable', 'ADMINISTRACION', 625.00],
    ['Ana Gabriela', 'Morales Vásquez', 'Ejecutiva de Ventas', 'VENTAS', 780.00],
    ['Luis Fernando', 'Gómez Portillo', 'Asesor Comercial', 'VENTAS', 680.00],
    ['Karla Vanessa', 'Pérez Quintanilla', 'Atención al Cliente', 'VENTAS', 520.00],
    ['Miguel Ángel', 'Hernández Cruz', 'Jefe de Operaciones', 'OPERACIONES', 1200.00],
    ['Sofía Beatriz', 'Martínez Renderos', 'Técnica de Operaciones', 'OPERACIONES', 740.00],
    ['Oscar Eduardo', 'Ramírez Bonilla', 'Encargado de Bodega', 'OPERACIONES', 580.00],
    ['Claudia Patricia', 'Serrano Mejía', 'Asistente Administrativa', 'ADMINISTRACION', 490.00],
    ['Diego Alejandro', 'Pineda Alvarado', 'Soporte Logístico', 'OPERACIONES', 460.00],
];

$empresaIdx = 0;
foreach ($empresasDef as $def) {
    $empresaIdx++;
    $esComercio = ($def['id_sector'] === 1);
    $escala = $def['escala'];

    $idEmpresa = Empresa::crear([
        'id_sector'            => $def['id_sector'],
        'razon_social'         => $def['razon_social'],
        'nombre_comercial'     => $def['nombre_comercial'],
        'nit'                  => $def['nit'],
        'nrc'                  => $def['nrc'],
        'actividad_economica'  => $def['actividad_economica'],
        'tipo_contribuyente'   => $def['tipo_contribuyente'],
        'direccion'            => $def['direccion'],
        'municipio'            => $def['municipio'],
        'telefono'             => $def['telefono'],
        'email'                => $def['email'],
        'capital_social'       => $def['capital_social'],
        'aplica_reserva_legal' => $def['aplica_reserva_legal'],
        'estado'               => 1,
    ], 2026);

    // Asignar usuarios estrictamente a SU empresa (solo Admin General accede a todas)
    if ($empresaIdx === 1) {
        // Ferretería El Constructor: su Admin de Empresa y equipo interno
        Empresa::asignarUsuarios($idEmpresa, [
            $userIds['gerente1'], $userIds['contador'], $userIds['analista'], $userIds['rrhh'], $userIds['consultor'],
        ]);
    } elseif ($empresaIdx === 4) {
        // Soluciones Digitales Pipil: su propio Admin de Empresa (aislado de otras empresas)
        Empresa::asignarUsuarios($idEmpresa, [$userIds['gerente2']]);
    }

    // Crear períodos 2024 y 2025 (2026 ya se creó)
    $idP2024 = Periodo::crear($idEmpresa, 2024);
    $idP2025 = Periodo::crear($idEmpresa, 2025);
    $p2026   = Periodo::porAnio($idEmpresa, 2026);
    $idP2026 = (int) $p2026['id_periodo'];

    // Mapa código -> id_cuenta
    $cuentasMapa = DB::pairs('SELECT codigo, id_cuenta FROM cuentas_contables WHERE id_empresa = ?', [$idEmpresa]);

    // Poblar 2024 y 2025 con Balances exactamente cuadrados y Estados de Resultados coherentes
    $utilidadAcum = round(14000 * $escala, 2);
    $reservaAcum  = round($def['capital_social'] * 0.06, 2);

    foreach ([2024 => [$idP2024, 1.00], 2025 => [$idP2025, 1.13 + ($empresaIdx * 0.015)]] as $anio => [$idPer, $crec]) {
        $ventasBrutas = round(185000 * $escala * $crec, 2);
        $devoluciones = round($ventasBrutas * 0.018, 2);
        $ventasNetas  = round($ventasBrutas - $devoluciones, 2);
        $costoVentas  = round($ventasNetas * (1 - $def['margen_bruto']), 2);
        $gastosOpTot  = round($ventasNetas * $def['gasto_op_pct'], 2);
        $otrosIng     = round(1600 * $escala * $crec, 2);
        $gastosFin    = round(2400 * $escala * (2 - $crec * 0.5), 2);

        $saldosCod = [
            // Ingresos
            '4.1.01' => $esComercio ? $ventasBrutas : 0.00,
            '4.1.02' => $esComercio ? 0.00 : $ventasBrutas,
            '4.1.03' => $devoluciones,
            '4.2.01' => round($otrosIng * 0.65, 2),
            '4.2.02' => round($otrosIng * 0.35, 2),
            // Costo de ventas
            '5.1.01' => $esComercio ? $costoVentas : 0.00,
            '5.1.02' => $esComercio ? 0.00 : $costoVentas,
            // Gastos de administración (62%) y venta (38%)
            '5.2.01.01' => round($gastosOpTot * 0.28, 2),
            '5.2.01.02' => round($gastosOpTot * 0.05, 2),
            '5.2.01.03' => round($gastosOpTot * 0.11, 2),
            '5.2.01.04' => round($gastosOpTot * 0.05, 2),
            '5.2.01.05' => round($gastosOpTot * 0.06, 2),
            '5.2.01.06' => round($gastosOpTot * 0.03, 2),
            '5.2.01.07' => round($gastosOpTot * 0.04, 2),
            '5.2.02.01' => round($gastosOpTot * 0.20, 2),
            '5.2.02.02' => round($gastosOpTot * 0.08, 2),
            '5.2.02.03' => round($gastosOpTot * 0.06, 2),
            '5.2.02.04' => round($gastosOpTot * 0.04, 2),
            // Financieros y otros
            '5.3.01'    => round($gastosFin * 0.80, 2),
            '5.3.02'    => round($gastosFin * 0.20, 2),
        ];

        // Guardar temporalmente resultados para calcular utilidad neta exacta con el Service
        $loteEr = [];
        foreach ($saldosCod as $cod => $val) {
            if (isset($cuentasMapa[$cod])) {
                $loteEr[$cuentasMapa[$cod]] = $val;
            }
        }
        Saldo::guardarLote($idEmpresa, $idPer, $loteEr);
        $er = EstadoResultadosService::calcular($idEmpresa, $idPer);
        $utilidadNeta = $er['utilidad_neta'];
        $isrPorPagar  = $er['isr'];
        $reservaAnio  = $er['reserva_legal'];

        // Construir Patrimonio y Pasivo primero, luego Activos para garantizar ecuación patrimonial exacta
        $reservaTotal = round(min($def['capital_social'] * 0.20, $reservaAcum + $reservaAnio), 2);
        $patrimonioTotal = round($def['capital_social'] + $reservaTotal + $utilidadAcum + $utilidadNeta, 2);
        $activoTotal = round($patrimonioTotal / (1 - $def['deuda_pct']), 2);
        $pasivoTotal = round($activoTotal - $patrimonioTotal, 2);

        // Pasivos
        $pasivoCorr = round($pasivoTotal * 0.62, 2);
        $pasivoNoCorr = round($pasivoTotal - $pasivoCorr, 2);
        $proveedores = round($pasivoCorr * 0.46, 2);
        $prestCP = round($pasivoCorr * 0.20, 2);
        $retenciones = round($pasivoCorr * 0.11, 2);
        $ivaDebito = round($pasivoCorr * 0.10, 2);
        $isrPagar = min(round($pasivoCorr * 0.10, 2), max(0.0, $isrPorPagar));
        $otrasCxP = round($pasivoCorr - ($proveedores + $prestCP + $retenciones + $ivaDebito + $isrPagar), 2);

        $prestLP = round($pasivoNoCorr * 0.78, 2);
        $provLab = round($pasivoNoCorr - $prestLP, 2);

        // Activos (respetando contra-cuentas: 1.1.03 y 1.2.02 restan en BalanceGeneralService)
        $cxc = round($ventasNetas / (7.5 + $empresaIdx * 0.6), 2);
        $estInc = round($cxc * 0.03, 2);
        $inventario = $esComercio ? round($costoVentas / (5.2 + $empresaIdx * 0.5), 2) : round(3200 * $escala, 2);
        $ivaCred = round($pasivoCorr * 0.08, 2);
        $gastosAnt = round(2400 * $escala, 2);

        $ppeBruto = round($activoTotal * 0.46, 2);
        $depAcum  = round($ppeBruto * ($anio === 2024 ? 0.18 : 0.23), 2);
        $intangibles = round(4500 * $escala, 2);
        $invLP = round(3000 * $escala, 2);

        // Efectivo cierra exactamente el Total Activo
        $otrosActivosNetos = ($cxc - $estInc) + $inventario + $ivaCred + $gastosAnt + ($ppeBruto - $depAcum) + $intangibles + $invLP;
        $efectivo = round($activoTotal - $otrosActivosNetos, 2);
        if ($efectivo < 5000) {
            // Reajustar PPE para dejar un saldo saludable de efectivo
            $ajuste = round(12000 * $escala - $efectivo, 2);
            $ppeBruto = round($ppeBruto - $ajuste, 2);
            $efectivo = round($efectivo + $ajuste, 2);
        }

        $saldosBg = [
            '1.1.01' => $efectivo,
            '1.1.02' => $cxc,
            '1.1.03' => $estInc,
            '1.1.04' => $inventario,
            '1.1.05' => $ivaCred,
            '1.1.06' => $gastosAnt,
            '1.2.01' => $ppeBruto,
            '1.2.02' => $depAcum,
            '1.2.03' => $intangibles,
            '1.2.04' => $invLP,
            '2.1.01' => $proveedores,
            '2.1.02' => $prestCP,
            '2.1.03' => $retenciones,
            '2.1.04' => $ivaDebito,
            '2.1.05' => $isrPagar,
            '2.1.06' => $otrasCxP,
            '2.2.01' => $prestLP,
            '2.2.02' => $provLab,
            '3.1.01' => $def['capital_social'],
            '3.1.02' => $reservaTotal,
            '3.1.03' => $utilidadAcum,
            '3.1.04' => $utilidadNeta,
        ];

        $loteBg = [];
        foreach ($saldosBg as $cod => $val) {
            if (isset($cuentasMapa[$cod])) {
                $loteBg[$cuentasMapa[$cod]] = $val;
            }
        }
        Saldo::guardarLote($idEmpresa, $idPer, $loteBg);

        // Verificar cuadre matemático exacto
        $bgCheck = BalanceGeneralService::calcular($idEmpresa, $idPer);
        if (!$bgCheck['cuadra']) {
            throw new RuntimeException("Error: Balance no cuadra para {$def['nombre_comercial']} $anio (dif={$bgCheck['diferencia']})");
        }

        // Cerrar períodos históricos 2024 y 2025
        DB::exec("UPDATE periodos_fiscales SET estado = 'CERRADO' WHERE id_periodo = ?", [$idPer]);

        // Acumular para el siguiente año
        $utilidadAcum = round($utilidadAcum + $utilidadNeta, 2);
        $reservaAcum  = $reservaTotal;
    }

    // 3. Generar transacciones operativas mensuales en 2026 (enero a noviembre)
    $cats = DB::all('SELECT id_categoria, nombre, tipo FROM categorias WHERE id_empresa = ?', [$idEmpresa]);
    $catMap = [];
    foreach ($cats as $c) {
        $catMap[$c['nombre']] = (int) $c['id_categoria'];
    }
    $catVenta = $esComercio ? $catMap['Ventas de mercadería'] : $catMap['Ingresos por servicios'];
    $catCosto = $esComercio ? $catMap['Compra de mercadería'] : $catMap['Costo de servicios prestados'];
    $metodos  = ['TRANSFERENCIA', 'EFECTIVO', 'TARJETA', 'CHEQUE'];

    for ($mes = 1; $mes <= 11; $mes++) {
        $estacional = [1 => 0.92, 2 => 0.95, 3 => 1.05, 4 => 1.02, 5 => 1.08, 6 => 1.00, 7 => 0.97, 8 => 1.04, 9 => 1.01, 10 => 1.09, 11 => 1.15][$mes];
        $ventaMes = round(17800 * $escala * $estacional, 2);

        // 2 ingresos por mes
        Transaccion::crear([
            'id_empresa' => $idEmpresa, 'id_periodo' => $idP2026, 'id_categoria' => $catVenta,
            'id_usuario' => $userIds['contador'], 'tipo' => 'INGRESO',
            'monto' => round($ventaMes * 0.58, 2),
            'fecha' => sprintf('2026-%02d-10', $mes),
            'tipo_comprobante' => 'CCF',
            'numero_comprobante' => sprintf('CCF-2026-%02d01', $mes),
            'metodo_pago' => 'TRANSFERENCIA',
            'concepto' => ($esComercio ? 'Ventas corporativas primera quincena ' : 'Facturación de servicios ') . mes_nombre($mes),
        ]);
        Transaccion::crear([
            'id_empresa' => $idEmpresa, 'id_periodo' => $idP2026, 'id_categoria' => $catVenta,
            'id_usuario' => $userIds['contador'], 'tipo' => 'INGRESO',
            'monto' => round($ventaMes * 0.42, 2),
            'fecha' => sprintf('2026-%02d-24', $mes),
            'tipo_comprobante' => 'FACTURA',
            'numero_comprobante' => sprintf('FAC-2026-%02d18', $mes),
            'metodo_pago' => $metodos[$mes % 3],
            'concepto' => 'Ventas consumidor final cierre de ' . mes_nombre($mes),
        ]);

        // Gastos operativos proporcionales al margen operativo de la empresa (superávit realista ~12–22%)
        $gastoOpMes = round($ventaMes * $def['gasto_op_pct'], 2);
        $gastosMes = [
            [$catCosto, round($ventaMes * (1 - $def['margen_bruto']), 2), 6, 'CCF', 'TRANSFERENCIA', 'Abastecimiento / costo directo ' . mes_nombre($mes)],
            [$catMap['Sueldos administrativos'], round($gastoOpMes * 0.36, 2), 15, 'RECIBO', 'TRANSFERENCIA', 'Planilla administrativa ' . mes_nombre($mes)],
            [$catMap['Sueldos y comisiones de ventas'], round($gastoOpMes * 0.24, 2), 15, 'RECIBO', 'TRANSFERENCIA', 'Sueldos y comisiones ventas ' . mes_nombre($mes)],
            [$catMap['Alquiler de local'], round($gastoOpMes * 0.20, 2), 3, 'CCF', 'CHEQUE', 'Arrendamiento local comercial ' . mes_nombre($mes)],
            [$catMap['Servicios básicos'], round($gastoOpMes * 0.10, 2), 18, 'FACTURA', 'TRANSFERENCIA', 'Energía eléctrica, agua e internet ' . mes_nombre($mes)],
            [$catMap['Publicidad y mercadeo'], round($gastoOpMes * 0.10 * ($mes % 2 === 0 ? 1.15 : 0.85), 2), 20, 'CCF', 'TARJETA', 'Pauta digital y material promocional'],
        ];
        foreach ($gastosMes as $idxG => [$idCat, $monto, $dia, $comp, $met, $conc]) {
            Transaccion::crear([
                'id_empresa' => $idEmpresa, 'id_periodo' => $idP2026, 'id_categoria' => $idCat,
                'id_usuario' => $userIds['contador'], 'tipo' => 'GASTO',
                'monto' => $monto,
                'fecha' => sprintf('2026-%02d-%02d', $mes, $dia),
                'tipo_comprobante' => $comp,
                'numero_comprobante' => sprintf('DOC-%02d%02d-%d', $mes, $dia, $idxG + 1),
                'metodo_pago' => $met,
                'concepto' => $conc,
            ]);
        }
    }

    // 4. Empleados (11 por empresa, así aplica INSAFORP >= 10) y planillas de oct y nov 2026
    foreach ($nombresEmp as $idxE => [$nom, $ape, $cargo, $dep, $sal]) {
        $duiNum = 10000000 + ($empresaIdx * 100000) + (($idxE + 1) * 137);
        Empleado::crear([
            'id_empresa'    => $idEmpresa,
            'nombres'       => $nom,
            'apellidos'     => $ape,
            'dui'           => sprintf('%08d-%d', $duiNum, ($duiNum % 9)),
            'nup_afp'       => sprintf('10%02d%06d', $empresaIdx, $idxE + 1001),
            'numero_isss'   => sprintf('10%07d', ($empresaIdx * 1000) + $idxE + 1),
            'cargo'         => $cargo,
            'departamento'  => $dep,
            'salario_base'  => round($sal * (0.9 + $empresaIdx * 0.04), 2),
            'fecha_ingreso' => sprintf('202%d-%02d-01', 1 + ($idxE % 4), 1 + ($idxE % 12)),
            'estado'        => 1,
        ]);
    }
    $lineasOct = PlanillaService::calcularParaEmpresa($idEmpresa, 2026, 10);
    $idPlanOct = Planilla::crearConDetalle($idEmpresa, 2026, 10, $userIds['rrhh'], $lineasOct);
    Planilla::aprobar($idPlanOct, $idEmpresa, $userIds['contador'], false); // Oct ya estaba en gastos semilla
    $lineasNov = PlanillaService::calcularParaEmpresa($idEmpresa, 2026, 11);
    Planilla::crearConDetalle($idEmpresa, 2026, 11, $userIds['rrhh'], $lineasNov);

    // 5. Presupuesto 2026
    $idPres = Presupuesto::crear($idEmpresa, $idP2026, 'Presupuesto Maestro 2026');
    $matrizPres = [];
    $gastoOpAnual = round(215000 * $escala * $def['gasto_op_pct'], 2);
    $presAnualCuentas = [
        ($esComercio ? '4.1.01' : '4.1.02') => round(215000 * $escala, 2),
        ($esComercio ? '5.1.01' : '5.1.02') => round(215000 * $escala * (1 - $def['margen_bruto']), 2),
        '5.2.01.01' => round($gastoOpAnual * 0.36, 2),
        '5.2.01.03' => round($gastoOpAnual * 0.20, 2),
        '5.2.01.04' => round($gastoOpAnual * 0.10, 2),
        '5.2.02.01' => round($gastoOpAnual * 0.24, 2),
        '5.2.02.02' => round($gastoOpAnual * 0.10, 2),
    ];
    foreach ($presAnualCuentas as $cod => $anual) {
        if (!isset($cuentasMapa[$cod])) continue;
        $mens = round($anual / 12, 2);
        for ($m = 1; $m <= 12; $m++) {
            $matrizPres[$cuentasMapa[$cod]][$m] = $mens;
        }
    }
    Presupuesto::guardarMatriz($idEmpresa, $idPres, $matrizPres);
    Presupuesto::aprobar($idPres, $idEmpresa);

    // 6. Proyecciones de ejemplo
    Proyeccion::crear([
        'id_empresa'          => $idEmpresa,
        'nombre'              => 'Plan de crecimiento 2026–2028 (Porcentaje)',
        'anio_base'           => 2025,
        'periodos'            => 3,
        'metodo'              => 'PORCENTAJE',
        'tasa_crecimiento'    => 8.50,
        'variacion_escenario' => 4.00,
        'id_usuario'          => $userIds['analista'],
    ]);
    Proyeccion::crear([
        'id_empresa'          => $idEmpresa,
        'nombre'              => 'Tendencia histórica 2026–2028 (Lineal)',
        'anio_base'           => 2025,
        'periodos'            => 3,
        'metodo'              => 'TENDENCIA',
        'tasa_crecimiento'    => 0.00,
        'variacion_escenario' => 5.00,
        'id_usuario'          => $userIds['analista'],
    ]);

    echo "  ✓ {$def['nombre_comercial']} (2024 y 2025 cuadrados + 2026 operativo + planillas + presupuesto)\n";
}

// Registrar evento inicial en auditoría
Auditoria::registrar('Sistema', 'INICIALIZACION', 'Carga de datos de demostración (5 empresas salvadoreñas)', $userIds['admin']);

// Exportar dump completo listo para subir a InfinityFree en database/fluxopyme_completo.sql
$sqlDump = BackupService::generarSql();
file_put_contents(dirname(__DIR__) . '/database/fluxopyme_completo.sql', $sqlDump);

echo "\nListo. Base de datos poblada y respaldo completo guardado en database/fluxopyme_completo.sql\n";
