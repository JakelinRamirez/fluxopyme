<?php
declare(strict_types=1);

final class SistemaController extends Controller
{
    protected bool $requiereEmpresa = false;

    public function parametros(): void
    {
        $this->authorize('parametros.gestionar');
        $this->view('sistema/parametros', [
            'titulo'     => 'Parámetros legales (El Salvador)',
            'subtitulo'  => 'Tasas de ISR, ISSS, AFP, INSAFORP, IVA, reserva legal y tabla de renta',
            'parametros' => Parametro::todos(),
            'tablaRenta' => Parametro::tablaRenta(),
        ]);
    }

    public function guardarParametros(): void
    {
        $this->authorize('parametros.gestionar');
        $this->requirePost();
        $vals = is_array($_POST['p'] ?? null) ? $_POST['p'] : [];
        $n = 0;
        foreach ($vals as $clave => $val) {
            if (is_numeric($val) && (float) $val >= 0) {
                Parametro::actualizar((string) $clave, round((float) $val, 4));
                $n++;
            }
        }
        Auditoria::registrar('Sistema', 'PARAMETROS', "Se actualizaron $n parámetros legales");
        flash('success', 'Parámetros legales actualizados.');
        $this->redirect('sistema/parametros');
    }

    public function auditoria(): void
    {
        $this->authorize('sistema.auditoria');
        $filtros = [
            'modulo' => (string) $this->query('modulo', ''),
            'desde'  => (string) $this->query('desde', ''),
            'hasta'  => (string) $this->query('hasta', ''),
            'q'      => (string) $this->query('q', ''),
        ];
        $page = max(1, $this->queryInt('page', 1));
        $pag = new Paginator(Auditoria::contar($filtros), $page, 25);

        $this->view('sistema/auditoria', [
            'titulo'    => 'Bitácora de auditoría',
            'subtitulo' => 'Registro de eventos críticos y control de seguridad',
            'eventos'   => Auditoria::listar($filtros, $pag->limit, $pag->offset),
            'modulos'   => Auditoria::modulos(),
            'filtros'   => $filtros,
            'pag'       => $pag,
        ]);
    }

    public function respaldo(): void
    {
        $this->authorize('sistema.respaldo');
        $this->view('sistema/respaldo', [
            'titulo'    => 'Respaldo de base de datos',
            'subtitulo' => 'Generación de copia SQL completa en PHP puro (compatible con hosting compartido)',
            'stats'     => BackupService::estadisticas(),
        ]);
    }

    public function descargarRespaldo(): void
    {
        $this->authorize('sistema.respaldo');
        $this->requirePost();
        Auditoria::registrar('Sistema', 'RESPALDO', 'Descarga de respaldo SQL completo');
        $sql = BackupService::generarSql();
        $nombre = 'respaldo_fluxopyme_' . date('Ymd_His') . '.sql';
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nombre . '"');
        header('Content-Length: ' . strlen($sql));
        echo $sql;
        exit;
    }

    public function acerca(): void
    {
        $this->view('sistema/acerca', [
            'titulo'    => 'Acerca de ' . APP_NAME,
            'subtitulo' => INSTITUCION . ' · ' . MATERIA,
        ]);
    }
}
