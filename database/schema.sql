-- =====================================================================
-- FluxoPyme - Sistema de Gestión y Análisis Financiero
-- Universidad de El Salvador - Análisis Financiero (ANF115) - Grupo 2
-- Esquema de base de datos (MySQL 5.7+ / MariaDB 10.2+), InnoDB, utf8mb4
-- Nota: no incluye CREATE DATABASE para poder importarse en hosting
--       gratuito (InfinityFree) dentro de la base asignada.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS auditoria;
DROP TABLE IF EXISTS proyecciones;
DROP TABLE IF EXISTS presupuesto_detalle;
DROP TABLE IF EXISTS presupuestos;
DROP TABLE IF EXISTS planilla_detalle;
DROP TABLE IF EXISTS planillas;
DROP TABLE IF EXISTS empleados;
DROP TABLE IF EXISTS transacciones;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS saldos_cuenta;
DROP TABLE IF EXISTS cuentas_contables;
DROP TABLE IF EXISTS catalogo_plantilla;
DROP TABLE IF EXISTS periodos_fiscales;
DROP TABLE IF EXISTS usuario_empresa;
DROP TABLE IF EXISTS empresas;
DROP TABLE IF EXISTS sectores;
DROP TABLE IF EXISTS rol_permiso;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS permisos;
DROP TABLE IF EXISTS roles;
DROP TABLE IF EXISTS tabla_renta;
DROP TABLE IF EXISTS parametros_legales;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Seguridad
-- ---------------------------------------------------------------------
CREATE TABLE roles (
    id_rol        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(50)  NOT NULL UNIQUE,
    descripcion   VARCHAR(255) NULL,
    es_sistema    TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = rol base, no se puede eliminar'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permisos (
    id_permiso    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    clave         VARCHAR(60)  NOT NULL UNIQUE COMMENT 'modulo.accion',
    modulo        VARCHAR(40)  NOT NULL,
    descripcion   VARCHAR(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rol_permiso (
    id_rol        INT UNSIGNED NOT NULL,
    id_permiso    INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_rol, id_permiso),
    CONSTRAINT fk_rp_rol     FOREIGN KEY (id_rol)     REFERENCES roles(id_rol)       ON DELETE CASCADE,
    CONSTRAINT fk_rp_permiso FOREIGN KEY (id_permiso) REFERENCES permisos(id_permiso) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuarios (
    id_usuario        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_rol            INT UNSIGNED NOT NULL,
    nombre            VARCHAR(120) NOT NULL,
    email             VARCHAR(150) NOT NULL UNIQUE,
    password_hash     VARCHAR(255) NOT NULL,
    intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bloqueado_hasta   DATETIME     NULL,
    estado            TINYINT(1)   NOT NULL DEFAULT 1,
    ultimo_acceso     DATETIME     NULL,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuario_rol FOREIGN KEY (id_rol) REFERENCES roles(id_rol)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Multi-empresa
-- ---------------------------------------------------------------------
CREATE TABLE sectores (
    id_sector     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(80)  NOT NULL UNIQUE,
    descripcion   VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE empresas (
    id_empresa          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_sector           INT UNSIGNED NOT NULL,
    razon_social        VARCHAR(150) NOT NULL,
    nombre_comercial    VARCHAR(150) NOT NULL,
    nit                 VARCHAR(20)  NOT NULL UNIQUE COMMENT 'Formato 0614-010190-101-1',
    nrc                 VARCHAR(12)  NULL     COMMENT 'Número de Registro de Contribuyente',
    actividad_economica VARCHAR(150) NULL,
    tipo_contribuyente  ENUM('PEQUEÑO','MEDIANO','GRANDE') NOT NULL DEFAULT 'PEQUEÑO',
    direccion           VARCHAR(255) NULL,
    municipio           VARCHAR(80)  NULL,
    telefono            VARCHAR(20)  NULL,
    email               VARCHAR(150) NULL,
    capital_social      DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    aplica_reserva_legal TINYINT(1)  NOT NULL DEFAULT 1 COMMENT 'Sociedades: art. 123 Código de Comercio',
    estado              TINYINT(1)   NOT NULL DEFAULT 1,
    created_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_empresa_sector FOREIGN KEY (id_sector) REFERENCES sectores(id_sector),
    CONSTRAINT chk_capital CHECK (capital_social >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuario_empresa (
    id_usuario    INT UNSIGNED NOT NULL,
    id_empresa    INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_usuario, id_empresa),
    CONSTRAINT fk_ue_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    CONSTRAINT fk_ue_empresa FOREIGN KEY (id_empresa) REFERENCES empresas(id_empresa) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE periodos_fiscales (
    id_periodo    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_empresa    INT UNSIGNED NOT NULL,
    anio          SMALLINT UNSIGNED NOT NULL,
    fecha_inicio  DATE NOT NULL,
    fecha_fin     DATE NOT NULL,
    estado        ENUM('ABIERTO','CERRADO') NOT NULL DEFAULT 'ABIERTO',
    UNIQUE KEY uq_periodo (id_empresa, anio),
    CONSTRAINT fk_periodo_empresa FOREIGN KEY (id_empresa) REFERENCES empresas(id_empresa) ON DELETE CASCADE,
    CONSTRAINT chk_periodo_fechas CHECK (fecha_fin > fecha_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Contabilidad
-- ---------------------------------------------------------------------
CREATE TABLE catalogo_plantilla (
    codigo            VARCHAR(20)  NOT NULL PRIMARY KEY,
    nombre            VARCHAR(150) NOT NULL,
    naturaleza        ENUM('DEUDORA','ACREEDORA') NOT NULL,
    rubro             VARCHAR(30)  NULL,
    acepta_movimiento TINYINT(1)   NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cuentas_contables (
    id_cuenta         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_empresa        INT UNSIGNED NOT NULL,
    id_padre          INT UNSIGNED NULL,
    codigo            VARCHAR(20)  NOT NULL,
    nombre            VARCHAR(150) NOT NULL,
    nivel             TINYINT UNSIGNED NOT NULL,
    grupo             TINYINT UNSIGNED NOT NULL COMMENT '1 Activo, 2 Pasivo, 3 Patrimonio, 4 Ingresos, 5 Costos y gastos',
    naturaleza        ENUM('DEUDORA','ACREEDORA') NOT NULL,
    rubro             VARCHAR(30)  NULL COMMENT 'Rubro financiero para estados y ratios',
    acepta_movimiento TINYINT(1)   NOT NULL DEFAULT 0,
    estado            TINYINT(1)   NOT NULL DEFAULT 1,
    UNIQUE KEY uq_cuenta_codigo (id_empresa, codigo),
    KEY idx_cuenta_padre (id_padre),
    CONSTRAINT fk_cuenta_empresa FOREIGN KEY (id_empresa) REFERENCES empresas(id_empresa) ON DELETE CASCADE,
    CONSTRAINT fk_cuenta_padre   FOREIGN KEY (id_padre)   REFERENCES cuentas_contables(id_cuenta),
    CONSTRAINT chk_cuenta_grupo  CHECK (grupo BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE saldos_cuenta (
    id_saldo      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_periodo    INT UNSIGNED NOT NULL,
    id_cuenta     INT UNSIGNED NOT NULL,
    saldo         DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_saldo (id_periodo, id_cuenta),
    CONSTRAINT fk_saldo_periodo FOREIGN KEY (id_periodo) REFERENCES periodos_fiscales(id_periodo) ON DELETE CASCADE,
    CONSTRAINT fk_saldo_cuenta  FOREIGN KEY (id_cuenta)  REFERENCES cuentas_contables(id_cuenta)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Operaciones: categorías, ingresos y gastos
-- ---------------------------------------------------------------------
CREATE TABLE categorias (
    id_categoria  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_empresa    INT UNSIGNED NOT NULL,
    id_cuenta     INT UNSIGNED NULL COMMENT 'Cuenta 4.* o 5.* a la que consolida',
    nombre        VARCHAR(100) NOT NULL,
    tipo          ENUM('INGRESO','GASTO') NOT NULL,
    descripcion   VARCHAR(255) NULL,
    estado        TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_categoria (id_empresa, tipo, nombre),
    CONSTRAINT fk_categoria_empresa FOREIGN KEY (id_empresa) REFERENCES empresas(id_empresa) ON DELETE CASCADE,
    CONSTRAINT fk_categoria_cuenta  FOREIGN KEY (id_cuenta)  REFERENCES cuentas_contables(id_cuenta) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transacciones (
    id_transaccion     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_empresa         INT UNSIGNED NOT NULL,
    id_periodo         INT UNSIGNED NOT NULL,
    id_categoria       INT UNSIGNED NOT NULL,
    id_usuario         INT UNSIGNED NOT NULL,
    tipo               ENUM('INGRESO','GASTO') NOT NULL,
    monto              DECIMAL(15,2) NOT NULL,
    fecha              DATE NOT NULL,
    tipo_comprobante   ENUM('CCF','FACTURA','RECIBO','TICKET','OTRO') NOT NULL DEFAULT 'FACTURA',
    numero_comprobante VARCHAR(40)  NULL,
    metodo_pago        ENUM('EFECTIVO','TRANSFERENCIA','TARJETA','CHEQUE') NOT NULL DEFAULT 'EFECTIVO',
    concepto           VARCHAR(200) NOT NULL,
    observaciones      TEXT NULL,
    estado             TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 activo, 0 anulado',
    motivo_anulacion   VARCHAR(255) NULL,
    created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_trx_empresa_fecha (id_empresa, fecha),
    KEY idx_trx_periodo (id_periodo),
    KEY idx_trx_categoria (id_categoria),
    CONSTRAINT fk_trx_empresa   FOREIGN KEY (id_empresa)   REFERENCES empresas(id_empresa) ON DELETE CASCADE,
    CONSTRAINT fk_trx_periodo   FOREIGN KEY (id_periodo)   REFERENCES periodos_fiscales(id_periodo),
    CONSTRAINT fk_trx_categoria FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria),
    CONSTRAINT fk_trx_usuario   FOREIGN KEY (id_usuario)   REFERENCES usuarios(id_usuario),
    CONSTRAINT chk_trx_monto    CHECK (monto > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Recursos humanos
-- ---------------------------------------------------------------------
CREATE TABLE empleados (
    id_empleado   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_empresa    INT UNSIGNED NOT NULL,
    nombres       VARCHAR(80)  NOT NULL,
    apellidos     VARCHAR(80)  NOT NULL,
    dui           VARCHAR(10)  NOT NULL COMMENT 'Formato 00000000-0',
    nup_afp       VARCHAR(12)  NULL,
    numero_isss   VARCHAR(9)   NULL,
    cargo         VARCHAR(80)  NOT NULL,
    departamento  ENUM('ADMINISTRACION','VENTAS','OPERACIONES') NOT NULL DEFAULT 'ADMINISTRACION',
    salario_base  DECIMAL(10,2) NOT NULL,
    fecha_ingreso DATE NOT NULL,
    estado        TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_empleado_dui (id_empresa, dui),
    CONSTRAINT fk_empleado_empresa FOREIGN KEY (id_empresa) REFERENCES empresas(id_empresa) ON DELETE CASCADE,
    CONSTRAINT chk_salario CHECK (salario_base > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE planillas (
    id_planilla   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_empresa    INT UNSIGNED NOT NULL,
    anio          SMALLINT UNSIGNED NOT NULL,
    mes           TINYINT UNSIGNED NOT NULL,
    estado        ENUM('BORRADOR','APROBADA') NOT NULL DEFAULT 'BORRADOR',
    contabilizada TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = gastos registrados en transacciones',
    id_usuario    INT UNSIGNED NOT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    aprobada_at   DATETIME NULL,
    UNIQUE KEY uq_planilla (id_empresa, anio, mes),
    CONSTRAINT fk_planilla_empresa FOREIGN KEY (id_empresa) REFERENCES empresas(id_empresa) ON DELETE CASCADE,
    CONSTRAINT fk_planilla_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario),
    CONSTRAINT chk_planilla_mes CHECK (mes BETWEEN 1 AND 12)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE planilla_detalle (
    id_detalle    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_planilla   INT UNSIGNED NOT NULL,
    id_empleado   INT UNSIGNED NOT NULL,
    salario       DECIMAL(10,2) NOT NULL,
    aguinaldo     DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Diciembre: 15/19/21 días según antigüedad',
    quincena25    DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Enero: 50% salario si <= $1,500 (D.L. 499)',
    isss_laboral  DECIMAL(10,2) NOT NULL,
    afp_laboral   DECIMAL(10,2) NOT NULL,
    renta         DECIMAL(10,2) NOT NULL,
    liquido       DECIMAL(10,2) NOT NULL,
    isss_patronal DECIMAL(10,2) NOT NULL,
    afp_patronal  DECIMAL(10,2) NOT NULL,
    insaforp      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    UNIQUE KEY uq_detalle (id_planilla, id_empleado),
    CONSTRAINT fk_pd_planilla FOREIGN KEY (id_planilla) REFERENCES planillas(id_planilla) ON DELETE CASCADE,
    CONSTRAINT fk_pd_empleado FOREIGN KEY (id_empleado) REFERENCES empleados(id_empleado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Presupuestos y proyecciones
-- ---------------------------------------------------------------------
CREATE TABLE presupuestos (
    id_presupuesto INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_empresa     INT UNSIGNED NOT NULL,
    id_periodo     INT UNSIGNED NOT NULL,
    nombre         VARCHAR(120) NOT NULL,
    estado         ENUM('BORRADOR','APROBADO') NOT NULL DEFAULT 'BORRADOR',
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_presupuesto_periodo (id_periodo),
    CONSTRAINT fk_pres_empresa FOREIGN KEY (id_empresa) REFERENCES empresas(id_empresa) ON DELETE CASCADE,
    CONSTRAINT fk_pres_periodo FOREIGN KEY (id_periodo) REFERENCES periodos_fiscales(id_periodo) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE presupuesto_detalle (
    id_detalle     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_presupuesto INT UNSIGNED NOT NULL,
    id_cuenta      INT UNSIGNED NOT NULL,
    mes            TINYINT UNSIGNED NOT NULL,
    monto          DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    UNIQUE KEY uq_pres_det (id_presupuesto, id_cuenta, mes),
    CONSTRAINT fk_presdet_pres   FOREIGN KEY (id_presupuesto) REFERENCES presupuestos(id_presupuesto) ON DELETE CASCADE,
    CONSTRAINT fk_presdet_cuenta FOREIGN KEY (id_cuenta)      REFERENCES cuentas_contables(id_cuenta) ON DELETE CASCADE,
    CONSTRAINT chk_presdet_mes   CHECK (mes BETWEEN 1 AND 12),
    CONSTRAINT chk_presdet_monto CHECK (monto >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE proyecciones (
    id_proyeccion   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_empresa      INT UNSIGNED NOT NULL,
    nombre          VARCHAR(120) NOT NULL,
    anio_base       SMALLINT UNSIGNED NOT NULL,
    periodos        TINYINT UNSIGNED NOT NULL DEFAULT 3,
    metodo          ENUM('PORCENTAJE','TENDENCIA') NOT NULL DEFAULT 'PORCENTAJE',
    tasa_crecimiento DECIMAL(6,2) NOT NULL DEFAULT 5.00 COMMENT '% anual (método PORCENTAJE)',
    variacion_escenario DECIMAL(6,2) NOT NULL DEFAULT 5.00 COMMENT '± puntos % para pesimista/optimista',
    id_usuario      INT UNSIGNED NOT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_proy_empresa FOREIGN KEY (id_empresa) REFERENCES empresas(id_empresa) ON DELETE CASCADE,
    CONSTRAINT fk_proy_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario),
    CONSTRAINT chk_proy_periodos CHECK (periodos BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Parámetros legales de El Salvador
-- ---------------------------------------------------------------------
CREATE TABLE parametros_legales (
    clave         VARCHAR(40)  NOT NULL PRIMARY KEY,
    valor         DECIMAL(14,4) NOT NULL,
    descripcion   VARCHAR(200) NOT NULL,
    base_legal    VARCHAR(150) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tabla_renta (
    tramo         TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    desde         DECIMAL(10,2) NOT NULL,
    hasta         DECIMAL(10,2) NULL COMMENT 'NULL = en adelante',
    porcentaje    DECIMAL(5,2)  NOT NULL,
    sobre_exceso  DECIMAL(10,2) NOT NULL,
    cuota_fija    DECIMAL(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Auditoría
-- ---------------------------------------------------------------------
CREATE TABLE auditoria (
    id_auditoria  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_usuario    INT UNSIGNED NULL,
    id_empresa    INT UNSIGNED NULL,
    modulo        VARCHAR(40)  NOT NULL,
    accion        VARCHAR(40)  NOT NULL,
    detalle       TEXT NULL,
    ip            VARCHAR(45)  NULL,
    fecha         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_aud_fecha (fecha),
    KEY idx_aud_empresa (id_empresa),
    CONSTRAINT fk_aud_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
