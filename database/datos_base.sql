-- =====================================================================
-- FluxoPyme - Datos base (roles, permisos, sectores, catálogo plantilla
-- y parámetros legales de El Salvador)
-- =====================================================================
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Roles
-- ---------------------------------------------------------------------
INSERT INTO roles (id_rol, nombre, descripcion, es_sistema) VALUES
(1, 'Administrador General',    'Control total del sistema: todas las empresas, usuarios, roles, parámetros, respaldo y auditoría', 1),
(2, 'Administrador de Empresa', 'Administra su propia empresa, sus períodos, finanzas, planillas y puede crear usuarios internos (contadores, analistas, etc.)', 1),
(3, 'Contador',                 'Registro contable, ingresos/gastos, catálogo, saldos, estados financieros y cierre de períodos', 1),
(4, 'Analista financiero',      'Análisis horizontal/vertical, ratios, comparador sectorial, presupuestos y proyecciones', 1),
(5, 'Recursos Humanos',         'Gestión de empleados y planillas de su empresa', 1),
(6, 'Consultor',                'Solo lectura del panel financiero, reportes, estados y análisis de su empresa', 1);

-- ---------------------------------------------------------------------
-- Permisos (modulo.accion)
-- ---------------------------------------------------------------------
INSERT INTO permisos (clave, modulo, descripcion) VALUES
('dashboard.ver',          'Panel',          'Ver panel financiero'),
('transacciones.ver',      'Ingresos y gastos', 'Consultar ingresos y gastos'),
('transacciones.crear',    'Ingresos y gastos', 'Registrar ingresos y gastos'),
('transacciones.editar',   'Ingresos y gastos', 'Modificar ingresos y gastos'),
('transacciones.anular',   'Ingresos y gastos', 'Anular ingresos y gastos'),
('categorias.ver',         'Categorías',     'Consultar categorías'),
('categorias.gestionar',   'Categorías',     'Crear, editar y desactivar categorías'),
('reportes.ver',           'Reportes',       'Ver reportes por período'),
('reportes.exportar',      'Reportes',       'Exportar reportes (PDF/CSV)'),
('catalogo.ver',           'Catálogo',       'Consultar catálogo de cuentas'),
('catalogo.gestionar',     'Catálogo',       'Administrar catálogo de cuentas'),
('saldos.ver',             'Saldos',         'Consultar saldos por período'),
('saldos.gestionar',       'Saldos',         'Registrar saldos y consolidar'),
('estados.ver',            'Estados financieros', 'Ver Balance General y Estado de Resultados'),
('analisis.ver',           'Análisis',       'Ver análisis horizontal y vertical'),
('ratios.ver',             'Ratios',         'Ver ratios y comparador sectorial'),
('presupuestos.ver',       'Presupuestos',   'Consultar presupuestos'),
('presupuestos.gestionar', 'Presupuestos',   'Crear y editar presupuestos'),
('proyecciones.ver',       'Proyecciones',   'Consultar proyecciones'),
('proyecciones.gestionar', 'Proyecciones',   'Crear y eliminar proyecciones'),
('empleados.ver',          'Empleados',      'Consultar empleados'),
('empleados.gestionar',    'Empleados',      'Crear y editar empleados'),
('planillas.ver',          'Planillas',      'Consultar planillas'),
('planillas.gestionar',    'Planillas',      'Generar planillas'),
('planillas.aprobar',      'Planillas',      'Aprobar planillas'),
('empresas.ver',           'Empresas',       'Consultar empresas del sistema'),
('empresas.gestionar',     'Empresas',       'Registrar y administrar todas las empresas'),
('periodos.ver',           'Períodos',       'Consultar períodos fiscales'),
('periodos.gestionar',     'Períodos',       'Abrir y cerrar períodos fiscales'),
('usuarios.gestionar',     'Usuarios',       'Administrar todos los usuarios del sistema'),
('usuarios.empresa',       'Usuarios',       'Administrar usuarios internos de su propia empresa'),
('roles.gestionar',        'Roles',          'Administrar roles y permisos'),
('parametros.gestionar',   'Sistema',        'Editar parámetros legales'),
('sistema.respaldo',       'Sistema',        'Generar respaldo de la base de datos'),
('sistema.auditoria',      'Sistema',        'Consultar bitácora de auditoría');

-- 1. Administrador General: todos los permisos
INSERT INTO rol_permiso (id_rol, id_permiso) SELECT 1, id_permiso FROM permisos;

-- 2. Administrador de Empresa: todo sobre su propia empresa + crear usuarios internos (NO ve otras empresas ni roles globales)
INSERT INTO rol_permiso (id_rol, id_permiso) SELECT 2, id_permiso FROM permisos WHERE clave IN (
 'dashboard.ver','transacciones.ver','transacciones.crear','transacciones.editar','transacciones.anular',
 'categorias.ver','categorias.gestionar','reportes.ver','reportes.exportar','catalogo.ver','catalogo.gestionar',
 'saldos.ver','saldos.gestionar','estados.ver','analisis.ver','ratios.ver',
 'presupuestos.ver','presupuestos.gestionar','proyecciones.ver','proyecciones.gestionar',
 'empleados.ver','empleados.gestionar','planillas.ver','planillas.gestionar','planillas.aprobar',
 'periodos.ver','periodos.gestionar','usuarios.empresa');

-- 3. Contador (solo su empresa)
INSERT INTO rol_permiso (id_rol, id_permiso) SELECT 3, id_permiso FROM permisos WHERE clave IN (
 'dashboard.ver','transacciones.ver','transacciones.crear','transacciones.editar','transacciones.anular',
 'categorias.ver','categorias.gestionar','reportes.ver','reportes.exportar','catalogo.ver','catalogo.gestionar',
 'saldos.ver','saldos.gestionar','estados.ver','analisis.ver','ratios.ver','presupuestos.ver','proyecciones.ver',
 'planillas.ver','planillas.aprobar','periodos.ver','periodos.gestionar');

-- 4. Analista financiero (solo su empresa)
INSERT INTO rol_permiso (id_rol, id_permiso) SELECT 4, id_permiso FROM permisos WHERE clave IN (
 'dashboard.ver','transacciones.ver','categorias.ver','reportes.ver','reportes.exportar','catalogo.ver','saldos.ver',
 'estados.ver','analisis.ver','ratios.ver','presupuestos.ver','presupuestos.gestionar','proyecciones.ver',
 'proyecciones.gestionar','periodos.ver');

-- 5. Recursos Humanos (solo su empresa)
INSERT INTO rol_permiso (id_rol, id_permiso) SELECT 5, id_permiso FROM permisos WHERE clave IN (
 'dashboard.ver','empleados.ver','empleados.gestionar','planillas.ver','planillas.gestionar');

-- 6. Consultor (solo lectura en su empresa; NO puede ver ni cambiar empresas)
INSERT INTO rol_permiso (id_rol, id_permiso) SELECT 6, id_permiso FROM permisos WHERE clave IN (
 'dashboard.ver','transacciones.ver','reportes.ver','estados.ver','analisis.ver','ratios.ver',
 'presupuestos.ver','proyecciones.ver');

-- ---------------------------------------------------------------------
-- Sectores económicos
-- ---------------------------------------------------------------------
INSERT INTO sectores (id_sector, nombre, descripcion) VALUES
(1, 'Comercio',  'Compra y venta de mercadería al por mayor y menor'),
(2, 'Servicios', 'Prestación de servicios profesionales, técnicos y de salud'),
(3, 'Industria', 'Transformación de materias primas y manufactura');

-- ---------------------------------------------------------------------
-- Catálogo de cuentas plantilla (NIIF para las PYMES, El Salvador)
-- Rubros: ACTIVO_CORRIENTE, CXC, INVENTARIO, PASIVO_CORRIENTE, VENTAS,
--         OTROS_INGRESOS, COSTO_VENTAS, GASTO_OPERACION, GASTO_OTROS,
--         UTILIDAD_EJERCICIO, RESERVA_LEGAL
-- ---------------------------------------------------------------------
INSERT INTO catalogo_plantilla (codigo, nombre, naturaleza, rubro, acepta_movimiento) VALUES
('1',          'ACTIVO',                                   'DEUDORA',   NULL, 0),
('1.1',        'ACTIVO CORRIENTE',                         'DEUDORA',   'ACTIVO_CORRIENTE', 0),
('1.1.01',     'Efectivo y equivalentes de efectivo',      'DEUDORA',   NULL, 1),
('1.1.02',     'Cuentas por cobrar comerciales',           'DEUDORA',   'CXC', 1),
('1.1.03',     'Estimación para cuentas incobrables',      'ACREEDORA', NULL, 1),
('1.1.04',     'Inventarios',                              'DEUDORA',   'INVENTARIO', 1),
('1.1.05',     'IVA crédito fiscal',                       'DEUDORA',   NULL, 1),
('1.1.06',     'Gastos pagados por anticipado',            'DEUDORA',   NULL, 1),
('1.2',        'ACTIVO NO CORRIENTE',                      'DEUDORA',   NULL, 0),
('1.2.01',     'Propiedad, planta y equipo',               'DEUDORA',   NULL, 1),
('1.2.02',     'Depreciación acumulada',                   'ACREEDORA', NULL, 1),
('1.2.03',     'Activos intangibles',                      'DEUDORA',   NULL, 1),
('1.2.04',     'Inversiones a largo plazo',                'DEUDORA',   NULL, 1),
('2',          'PASIVO',                                   'ACREEDORA', NULL, 0),
('2.1',        'PASIVO CORRIENTE',                         'ACREEDORA', 'PASIVO_CORRIENTE', 0),
('2.1.01',     'Proveedores',                              'ACREEDORA', NULL, 1),
('2.1.02',     'Préstamos bancarios a corto plazo',        'ACREEDORA', NULL, 1),
('2.1.03',     'Retenciones y descuentos por pagar',       'ACREEDORA', NULL, 1),
('2.1.04',     'IVA débito fiscal',                        'ACREEDORA', NULL, 1),
('2.1.05',     'Impuesto sobre la renta por pagar',        'ACREEDORA', NULL, 1),
('2.1.06',     'Otras cuentas por pagar',                  'ACREEDORA', NULL, 1),
('2.2',        'PASIVO NO CORRIENTE',                      'ACREEDORA', NULL, 0),
('2.2.01',     'Préstamos bancarios a largo plazo',        'ACREEDORA', NULL, 1),
('2.2.02',     'Provisión para obligaciones laborales',    'ACREEDORA', NULL, 1),
('3',          'PATRIMONIO',                               'ACREEDORA', NULL, 0),
('3.1',        'CAPITAL CONTABLE',                         'ACREEDORA', NULL, 0),
('3.1.01',     'Capital social',                           'ACREEDORA', NULL, 1),
('3.1.02',     'Reserva legal',                            'ACREEDORA', 'RESERVA_LEGAL', 1),
('3.1.03',     'Utilidades acumuladas',                    'ACREEDORA', NULL, 1),
('3.1.04',     'Utilidad del ejercicio',                   'ACREEDORA', 'UTILIDAD_EJERCICIO', 1),
('4',          'INGRESOS',                                 'ACREEDORA', NULL, 0),
('4.1',        'INGRESOS DE OPERACIÓN',                    'ACREEDORA', 'VENTAS', 0),
('4.1.01',     'Ventas de mercadería',                     'ACREEDORA', NULL, 1),
('4.1.02',     'Ingresos por servicios',                   'ACREEDORA', NULL, 1),
('4.1.03',     'Devoluciones y rebajas sobre ventas',      'DEUDORA',   NULL, 1),
('4.2',        'OTROS INGRESOS',                           'ACREEDORA', 'OTROS_INGRESOS', 0),
('4.2.01',     'Ingresos financieros',                     'ACREEDORA', NULL, 1),
('4.2.02',     'Otros ingresos no operativos',             'ACREEDORA', NULL, 1),
('5',          'COSTOS Y GASTOS',                          'DEUDORA',   NULL, 0),
('5.1',        'COSTO DE VENTAS',                          'DEUDORA',   'COSTO_VENTAS', 0),
('5.1.01',     'Costo de la mercadería vendida',           'DEUDORA',   NULL, 1),
('5.1.02',     'Costo de los servicios prestados',         'DEUDORA',   NULL, 1),
('5.2',        'GASTOS DE OPERACIÓN',                      'DEUDORA',   'GASTO_OPERACION', 0),
('5.2.01',     'Gastos de administración',                 'DEUDORA',   NULL, 0),
('5.2.01.01',  'Sueldos y salarios - administración',      'DEUDORA',   NULL, 1),
('5.2.01.02',  'Aportes patronales (ISSS, AFP, INSAFORP)', 'DEUDORA',   NULL, 1),
('5.2.01.03',  'Alquileres',                               'DEUDORA',   NULL, 1),
('5.2.01.04',  'Servicios básicos (agua, luz, internet)',  'DEUDORA',   NULL, 1),
('5.2.01.05',  'Depreciación',                             'DEUDORA',   NULL, 1),
('5.2.01.06',  'Papelería y útiles',                       'DEUDORA',   NULL, 1),
('5.2.01.07',  'Honorarios profesionales',                 'DEUDORA',   NULL, 1),
('5.2.02',     'Gastos de venta',                          'DEUDORA',   NULL, 0),
('5.2.02.01',  'Sueldos y comisiones - ventas',            'DEUDORA',   NULL, 1),
('5.2.02.02',  'Publicidad y mercadeo',                    'DEUDORA',   NULL, 1),
('5.2.02.03',  'Fletes y transporte',                      'DEUDORA',   NULL, 1),
('5.2.02.04',  'Mantenimiento de vehículos',               'DEUDORA',   NULL, 1),
('5.3',        'GASTOS FINANCIEROS Y OTROS',               'DEUDORA',   'GASTO_OTROS', 0),
('5.3.01',     'Intereses y comisiones bancarias',         'DEUDORA',   NULL, 1),
('5.3.02',     'Otros gastos no operativos',               'DEUDORA',   NULL, 1);

-- ---------------------------------------------------------------------
-- Parámetros legales (El Salvador) - editables desde el sistema
-- ---------------------------------------------------------------------
INSERT INTO parametros_legales (clave, valor, descripcion, base_legal) VALUES
('isss_laboral',          3.0000,      'ISSS - cotización del trabajador (%)',            'Ley del Seguro Social y su Reglamento'),
('isss_patronal',         7.5000,      'ISSS - aporte patronal (%)',                      'Ley del Seguro Social y su Reglamento'),
('isss_tope',             1000.0000,   'ISSS - salario máximo cotizable mensual (US$)',   'Reglamento para la Aplicación del Régimen del Seguro Social'),
('afp_laboral',           7.2500,      'AFP - cotización del trabajador (%)',             'Ley Integral del Sistema de Pensiones'),
('afp_patronal',          8.7500,      'AFP - aporte patronal (%)',                       'Ley Integral del Sistema de Pensiones'),
('afp_tope',              7045.0600,   'AFP - ingreso base de cotización máximo (US$)',   'Ley Integral del Sistema de Pensiones (actualizable)'),
('insaforp',              1.0000,      'INSAFORP - aporte patronal (%)',                  'Ley de Formación Profesional'),
('insaforp_min_empleados',10.0000,     'INSAFORP - número mínimo de empleados',           'Ley de Formación Profesional'),
('isr_tasa_general',      30.0000,     'ISR personas jurídicas - tasa general (%)',       'Ley de Impuesto sobre la Renta, art. 41'),
('isr_tasa_reducida',     25.0000,     'ISR personas jurídicas - tasa reducida (%)',      'Ley de Impuesto sobre la Renta, art. 41'),
('isr_limite_reducida',   150000.0000, 'ISR - renta obtenida máxima para tasa reducida (US$)', 'Ley de Impuesto sobre la Renta, art. 41'),
('reserva_legal',         7.0000,      'Reserva legal sobre utilidades (%)',              'Código de Comercio, art. 123'),
('reserva_legal_tope',    20.0000,     'Tope de la reserva legal (% del capital social)', 'Código de Comercio, art. 123'),
('iva',                   13.0000,     'Impuesto al Valor Agregado (%)',                  'Ley de IVA'),
('aguinaldo_exento_renta',1500.0000,  'Aguinaldo - monto exento de Renta (US$)',         'Código de Trabajo arts. 196-202 y D.L. N.° 669'),
('quincena25_tope_salario',1500.0000, 'Quincena 25 (enero) - salario máximo beneficiario (US$)', 'Ley Especial Quincena Veinticinco (D.L. N.° 499)'),
('quincena25_porcentaje', 50.0000,    'Quincena 25 (enero) - porcentaje del salario mensual (%)', 'Ley Especial Quincena Veinticinco (D.L. N.° 499)'),
('umbral_estabilidad',    1.0000,     'Análisis horizontal: variación % considerada estable', 'Parámetro interno');

-- ---------------------------------------------------------------------
-- Tabla de retención de renta mensual (vigente desde mayo 2025, Decreto No. 10)
-- ---------------------------------------------------------------------
INSERT INTO tabla_renta (tramo, desde, hasta, porcentaje, sobre_exceso, cuota_fija) VALUES
(1, 0.01,    550.00,  0.00,  0.00,    0.00),
(2, 550.01,  895.24,  10.00, 550.00,  17.67),
(3, 895.25,  2038.10, 20.00, 895.24,  60.00),
(4, 2038.11, NULL,    30.00, 2038.10, 288.57);
