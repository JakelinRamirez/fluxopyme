<?php
declare(strict_types=1);

/**
 * Paginación simple para listados.
 *
 *   $pag = new Paginator($total, $pagina, POR_PAGINA);
 *   ... LIMIT $pag->limit OFFSET $pag->offset
 *   echo $pag->links('transaccion/index', $filtros);
 */
final class Paginator
{
    public int $total;
    public int $page;
    public int $perPage;
    public int $pages;
    public int $limit;
    public int $offset;

    public function __construct(int $total, int $page, int $perPage = POR_PAGINA)
    {
        $this->total = max(0, $total);
        $this->perPage = max(1, $perPage);
        $this->pages = max(1, (int) ceil($this->total / $this->perPage));
        $this->page = min(max(1, $page), $this->pages);
        $this->limit = $this->perPage;
        $this->offset = ($this->page - 1) * $this->perPage;
    }

    public function links(string $route, array $params = []): string
    {
        if ($this->pages <= 1) {
            return '';
        }
        $html = '<nav aria-label="Paginación"><ul class="pagination pagination-sm justify-content-end mb-0">';
        $mk = function (int $p, string $label, bool $disabled = false, bool $active = false) use ($route, $params): string {
            $cls = 'page-item' . ($disabled ? ' disabled' : '') . ($active ? ' active' : '');
            $href = $disabled ? '#' : e(url($route, array_merge($params, ['page' => $p])));
            return "<li class=\"$cls\"><a class=\"page-link\" href=\"$href\">$label</a></li>";
        };
        $html .= $mk($this->page - 1, '&laquo;', $this->page <= 1);
        $start = max(1, $this->page - 2);
        $end = min($this->pages, $this->page + 2);
        for ($p = $start; $p <= $end; $p++) {
            $html .= $mk($p, (string) $p, false, $p === $this->page);
        }
        $html .= $mk($this->page + 1, '&raquo;', $this->page >= $this->pages);
        $html .= '</ul></nav>';
        return $html;
    }

    public function resumen(): string
    {
        if ($this->total === 0) {
            return 'Sin registros';
        }
        $desde = $this->offset + 1;
        $hasta = min($this->offset + $this->perPage, $this->total);
        return "Mostrando {$desde}–{$hasta} de {$this->total}";
    }
}
