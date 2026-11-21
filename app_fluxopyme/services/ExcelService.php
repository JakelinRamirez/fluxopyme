<?php
declare(strict_types=1);

/**
 * Generador nativo de archivos Excel (.xlsx - Office Open XML) sin dependencias externas.
 * Compatible con XAMPP y hosting gratuito (usa ZipArchive nativo de PHP, con respaldo .xls).
 */
final class ExcelService
{
    public const S_TEXT      = 0;
    public const S_TITLE     = 1;
    public const S_SUBTITLE  = 2;
    public const S_HEADER    = 3;
    public const S_SECTION   = 4;
    public const S_TOTAL     = 5;
    public const S_MONEY     = 6;
    public const S_MONEY_TOT = 7;
    public const S_MONEY_SEC = 8;
    public const S_PCT       = 9;
    public const S_PCT_TOT   = 10;
    public const S_DEC       = 11;
    public const S_INT       = 12;

    /**
     * Descarga un libro Excel con una o varias hojas.
     *
     * @param string $nombreBase Nombre sugerido sin extensión
     * @param array<int, array{nombre: string, ancho?: array<int, float>, filas: array<int, array<int, mixed>>}> $hojas
     *   Cada celda puede ser escalar (texto/número) o ['v' => valor, 's' => estilo, 't' => 's'|'n'].
     */
    public static function descargar(string $nombreBase, array $hojas): never
    {
        $slug = preg_replace('/[^A-Za-z0-9_\-]+/', '_', $nombreBase) ?: 'reporte';
        $slug = trim($slug, '_');

        if (!class_exists('ZipArchive')) {
            self::descargarHtmlXls($slug . '.xls', $hojas);
        }

        $tmp = tempnam(sys_get_temp_dir(), 'fx_xlsx_');
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
            @unlink($tmp);
            self::descargarHtmlXls($slug . '.xls', $hojas);
        }

        $zip->addFromString('[Content_Types].xml', self::contentTypes(count($hojas)));
        $zip->addFromString('_rels/.rels', self::rootRels());
        $zip->addFromString('xl/workbook.xml', self::workbookXml($hojas));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRels(count($hojas)));
        $zip->addFromString('xl/styles.xml', self::stylesXml());

        foreach (array_values($hojas) as $idx => $hoja) {
            $zip->addFromString('xl/worksheets/sheet' . ($idx + 1) . '.xml', self::sheetXml($hoja));
        }
        $zip->close();

        $bytes = (string) file_get_contents($tmp);
        @unlink($tmp);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $slug . '.xlsx"');
        header('Content-Length: ' . strlen($bytes));
        header('Cache-Control: max-age=0');
        echo $bytes;
        exit;
    }

    /** Construye el encabezado estándar con membrete de la empresa activa. */
    public static function membrete(?array $empresa, string $titulo, string $subtitulo = ''): array
    {
        $razon = $empresa['razon_social'] ?? APP_NAME;
        $meta = 'NIT: ' . ($empresa['nit'] ?? '—')
            . '  |  NRC: ' . ($empresa['nrc'] ?? '—')
            . '  |  Sector: ' . ($empresa['sector'] ?? '—')
            . '  |  Cifras en US$';
        $gen = $titulo . ($subtitulo !== '' ? " — $subtitulo" : '') . '  (Generado: ' . date('d/m/Y H:i') . ')';

        return [
            [self::celda($razon, self::S_TITLE)],
            [self::celda($meta, self::S_SUBTITLE)],
            [self::celda($gen, self::S_SUBTITLE)],
            [],
        ];
    }

    public static function celda(mixed $valor, int $estilo = self::S_TEXT, ?string $tipo = null): array
    {
        if ($valor === null) {
            return ['v' => 'N/D', 's' => $estilo, 't' => 's'];
        }
        if ($tipo === null) {
            $tipo = (is_int($valor) || is_float($valor)) ? 'n' : 's';
        }
        return ['v' => $valor, 's' => $estilo, 't' => $tipo];
    }

    public static function filaEncabezado(array $titulos): array
    {
        return array_map(fn($t) => self::celda((string) $t, self::S_HEADER, 's'), $titulos);
    }

    private static function colLetra(int $idx): string
    {
        $n = $idx + 1;
        $str = '';
        while ($n > 0) {
            $r = ($n - 1) % 26;
            $str = chr(65 + $r) . $str;
            $n = intdiv($n - 1, 26);
        }
        return $str;
    }

    private static function xmlEsc(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function sheetXml(array $hoja): string
    {
        $filas = $hoja['filas'] ?? [];
        $anchos = $hoja['ancho'] ?? [];

        $colsXml = '';
        if ($anchos) {
            $colsXml = '<cols>';
            foreach (array_values($anchos) as $i => $w) {
                $colNum = $i + 1;
                $colsXml .= sprintf('<col min="%d" max="%d" width="%.1f" customWidth="1"/>', $colNum, $colNum, (float) $w);
            }
            $colsXml .= '</cols>';
        }

        $rowsXml = '';
        foreach (array_values($filas) as $rIdx => $fila) {
            $rNum = $rIdx + 1;
            if (!$fila) {
                $rowsXml .= "<row r=\"$rNum\"/>";
                continue;
            }
            $rowsXml .= "<row r=\"$rNum\">";
            foreach (array_values($fila) as $cIdx => $cell) {
                $ref = self::colLetra($cIdx) . $rNum;
                if (is_array($cell) && array_key_exists('v', $cell)) {
                    $v = $cell['v'];
                    $s = (int) ($cell['s'] ?? 0);
                    $t = $cell['t'] ?? ((is_int($v) || is_float($v)) ? 'n' : 's');
                } else {
                    $v = $cell ?? '';
                    $s = 0;
                    $t = (is_int($v) || is_float($v)) ? 'n' : 's';
                }
                if ($t === 'n' && is_numeric($v)) {
                    $rowsXml .= "<c r=\"$ref\" s=\"$s\"><v>" . (string) $v . '</v></c>';
                } else {
                    $rowsXml .= "<c r=\"$ref\" s=\"$s\" t=\"inlineStr\"><is><t>" . self::xmlEsc((string) $v) . '</t></is></c>';
                }
            }
            $rowsXml .= '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . '</worksheet>';
    }

    private static function workbookXml(array $hojas): string
    {
        $sheets = '';
        foreach (array_values($hojas) as $i => $h) {
            $nom = mb_substr(preg_replace('/[:\\\\\/?*\[\]]/', '', (string) ($h['nombre'] ?? ('Hoja' . ($i + 1)))), 0, 31);
            $id = $i + 1;
            $sheets .= '<sheet name="' . self::xmlEsc($nom) . '" sheetId="' . $id . '" r:id="rId' . $id . '"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheets . '</sheets></workbook>';
    }

    private static function workbookRels(int $n): string
    {
        $rels = '';
        for ($i = 1; $i <= $n; $i++) {
            $rels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $rels .= '<Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $rels . '</Relationships>';
    }

    private static function contentTypes(int $n): string
    {
        $sheets = '';
        for ($i = 1; $i <= $n; $i++) {
            $sheets .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $sheets . '</Types>';
    }

    private static function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="3">'
            . '<numFmt numFmtId="164" formatCode="$#,##0.00;-$#,##0.00;$0.00"/>'
            . '<numFmt numFmtId="165" formatCode="0.00&quot;%&quot;"/>'
            . '<numFmt numFmtId="166" formatCode="0.00"/>'
            . '</numFmts>'
            . '<fonts count="5">'
            . '<font><sz val="10"/><color rgb="FF1E1B2E"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="14"/><color rgb="FF1E1B4B"/><name val="Calibri"/></font>'
            . '<font><sz val="10"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF1E1B4B"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="5">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF4C1D95"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFEDE9FE"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFDDD6FE"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="3">'
            . '<border/>'
            . '<border><left style="thin"><color rgb="FFE2E0EE"/></left><right style="thin"><color rgb="FFE2E0EE"/></right><top style="thin"><color rgb="FFE2E0EE"/></top><bottom style="thin"><color rgb="FFE2E0EE"/></bottom></border>'
            . '<border><top style="thin"><color rgb="FF7C3AED"/></top><bottom style="double"><color rgb="FF4C1D95"/></bottom></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="13">'
            . '<xf numFmtId="0"   fontId="0" fillId="0" borderId="1" applyBorder="1"/>'                             // 0 S_TEXT
            . '<xf numFmtId="0"   fontId="1" fillId="0" borderId="0" applyFont="1"/>'                               // 1 S_TITLE
            . '<xf numFmtId="0"   fontId="2" fillId="0" borderId="0" applyFont="1"/>'                               // 2 S_SUBTITLE
            . '<xf numFmtId="0"   fontId="3" fillId="2" borderId="1" applyFont="1" applyFill="1" applyBorder="1"/>' // 3 S_HEADER
            . '<xf numFmtId="0"   fontId="4" fillId="3" borderId="1" applyFont="1" applyFill="1" applyBorder="1"/>' // 4 S_SECTION
            . '<xf numFmtId="0"   fontId="4" fillId="4" borderId="2" applyFont="1" applyFill="1" applyBorder="1"/>' // 5 S_TOTAL
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" applyNumberFormat="1" applyBorder="1"/>'       // 6 S_MONEY
            . '<xf numFmtId="164" fontId="4" fillId="4" borderId="2" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>' // 7 S_MONEY_TOT
            . '<xf numFmtId="164" fontId="4" fillId="3" borderId="1" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>' // 8 S_MONEY_SEC
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" applyNumberFormat="1" applyBorder="1"/>'       // 9 S_PCT
            . '<xf numFmtId="165" fontId="4" fillId="4" borderId="2" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>' // 10 S_PCT_TOT
            . '<xf numFmtId="166" fontId="0" fillId="0" borderId="1" applyNumberFormat="1" applyBorder="1"/>'       // 11 S_DEC
            . '<xf numFmtId="3"   fontId="0" fillId="0" borderId="1" applyNumberFormat="1" applyBorder="1"/>'       // 12 S_INT
            . '</cellXfs></styleSheet>';
    }

    /** Respaldo HTML-Excel si ZipArchive no estuviera disponible. */
    private static function descargarHtmlXls(string $filename, array $hojas): never
    {
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo "\xEF\xBB\xBF<html><head><meta charset=\"utf-8\"></head><body>";
        foreach ($hojas as $h) {
            echo '<h3>' . e($h['nombre'] ?? '') . '</h3><table border="1">';
            foreach ($h['filas'] ?? [] as $f) {
                echo '<tr>';
                foreach ($f as $c) {
                    $v = is_array($c) ? ($c['v'] ?? '') : ($c ?? '');
                    echo '<td>' . e($v) . '</td>';
                }
                echo '</tr>';
            }
            echo '</table><br>';
        }
        echo '</body></html>';
        exit;
    }
}
