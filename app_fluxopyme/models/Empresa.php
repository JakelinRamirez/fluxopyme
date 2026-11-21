<?php
declare(strict_types=1);

/**
 * Empresas (multi-empresa).
 */
final class Empresa
{
    /** Categorías creadas por defecto: [nombre, tipo, código de cuenta] */
    private const CATEGORIAS_BASE = [
        ['Ventas de mercadería',            'INGRESO', '4.1.01'],
        ['Ingresos por servicios',          'INGRESO', '4.1.02'],
        ['Ingresos financieros',            'INGRESO', '4.2.01'],
        ['Otros ingresos',                  'INGRESO', '4.2.02'],
        ['Compra de mercadería',            'GASTO',   '5.1.01'],
        ['Costo de servicios prestados',    'GASTO',   '5.1.02'],
        ['Sueldos administrativos',         'GASTO',   '5.2.01.01'],
        ['Aportes patronales',              'GASTO',   '5.2.01.02'],
        ['Alquiler de local',               'GASTO',   '5.2.01.03'],
        ['Servicios básicos',               'GASTO',   '5.2.01.04'],
        ['Papelería y útiles',              'GASTO',   '5.2.01.06'],
        ['Honorarios profesionales',        'GASTO',   '5.2.01.07'],
        ['Sueldos y comisiones de ventas',  'GASTO',   '5.2.02.01'],
        ['Publicidad y mercadeo',           'GASTO',   '5.2.02.02'],
        ['Fletes y transporte',             'GASTO',   '5.2.02.03'],
        ['Mantenimiento de vehículos',      'GASTO',   '5.2.02.04'],
        ['Intereses y comisiones bancarias','GASTO',   '5.3.01'],
        ['Otros gastos',                    'GASTO',   '5.3.02'],
    ];

    public static function find(int $id): ?array
    {
        return DB::one(
            'SELECT e.*, s.nombre AS sector FROM empresas e JOIN sectores s ON s.id_sector = e.id_sector WHERE e.id_empresa = ?',
            [$id]
        );
    }

    public static function listar(?string $q = null): array
    {
        $sql = 'SELECT e.*, s.nombre AS sector,
                       (SELECT COUNT(*) FROM usuario_empresa ue WHERE ue.id_empresa = e.id_empresa) AS usuarios,
                       (SELECT COUNT(*) FROM periodos_fiscales p WHERE p.id_empresa = e.id_empresa) AS periodos
                FROM empresas e JOIN sectores s ON s.id_sector = e.id_sector';
        $params = [];
        if ($q) {
            $sql .= ' WHERE e.razon_social LIKE :q OR e.nombre_comercial LIKE :q2 OR e.nit LIKE :q3';
            $params = ['q' => "%$q%", 'q2' => "%$q%", 'q3' => "%$q%"];
        }
        return DB::all($sql . ' ORDER BY e.nombre_comercial', $params);
    }

    public static function sectores(): array
    {
        return DB::all('SELECT * FROM sectores ORDER BY nombre');
    }

    /**
     * Crea la empresa con su catálogo de cuentas (copiado de la plantilla),
     * categorías base y el período fiscal del año indicado.
     */
    public static function crear(array $data, ?int $anioPeriodo = null): int
    {
        return DB::transaction(function () use ($data, $anioPeriodo): int {
            $id = DB::insert('empresas', $data);
            self::copiarCatalogo($id);
            self::crearCategoriasBase($id);
            Periodo::crear($id, $anioPeriodo ?? (int) date('Y'));
            return $id;
        });
    }

    public static function actualizar(int $id, array $data): void
    {
        DB::update('empresas', $data, 'id_empresa = :id', ['id' => $id]);
    }

    public static function copiarCatalogo(int $idEmpresa): void
    {
        $plantilla = DB::all('SELECT * FROM catalogo_plantilla');
        usort($plantilla, fn($a, $b) => Cuenta::compararCodigos($a['codigo'], $b['codigo']));
        $ids = [];
        foreach ($plantilla as $c) {
            $padre = Cuenta::codigoPadre($c['codigo']);
            $ids[$c['codigo']] = DB::insert('cuentas_contables', [
                'id_empresa'        => $idEmpresa,
                'id_padre'          => $padre !== null ? ($ids[$padre] ?? null) : null,
                'codigo'            => $c['codigo'],
                'nombre'            => $c['nombre'],
                'nivel'             => substr_count($c['codigo'], '.') + 1,
                'grupo'             => (int) $c['codigo'][0],
                'naturaleza'        => $c['naturaleza'],
                'rubro'             => $c['rubro'],
                'acepta_movimiento' => (int) $c['acepta_movimiento'],
            ]);
        }
    }

    public static function crearCategoriasBase(int $idEmpresa): void
    {
        $cuentas = DB::pairs('SELECT codigo, id_cuenta FROM cuentas_contables WHERE id_empresa = ?', [$idEmpresa]);
        foreach (self::CATEGORIAS_BASE as [$nombre, $tipo, $codigo]) {
            DB::insert('categorias', [
                'id_empresa' => $idEmpresa,
                'id_cuenta'  => $cuentas[$codigo] ?? null,
                'nombre'     => $nombre,
                'tipo'       => $tipo,
            ]);
        }
    }

    public static function usuariosAsignados(int $idEmpresa): array
    {
        return DB::column('SELECT id_usuario FROM usuario_empresa WHERE id_empresa = ?', [$idEmpresa]);
    }

    public static function asignarUsuarios(int $idEmpresa, array $idsUsuarios): void
    {
        DB::transaction(function () use ($idEmpresa, $idsUsuarios) {
            DB::exec('DELETE FROM usuario_empresa WHERE id_empresa = ?', [$idEmpresa]);
            foreach (array_unique(array_map('intval', $idsUsuarios)) as $idU) {
                if ($idU > 0) {
                    DB::insert('usuario_empresa', ['id_usuario' => $idU, 'id_empresa' => $idEmpresa]);
                }
            }
        });
    }
}
