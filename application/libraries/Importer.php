<?php defined('BASEPATH') OR exit('No direct script access allowed');

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class Importer
{
    const MAX_ROWS = 1000;
    private $dir;

    public function __construct()
    {
        $this->dir = APPPATH . 'cache/imports/';
    }

    public static function norm_header($h)
    {
        $h = mb_strtolower(trim((string) $h));
        return trim(preg_replace('/[\s_\-]+/u', ' ', $h));
    }

    /** Magic-byte check, because file extensions and browser MIME types are easy to fake. */
    public function sniff($path, $ext)
    {
        $fh = fopen($path, 'rb');
        $head = $fh ? fread($fh, 1024) : '';
        if ($fh) { fclose($fh); }

        if ($ext === 'xlsx') { return substr($head, 0, 2) === 'PK'; }
        if ($ext === 'xls')  { return substr($head, 0, 8) === "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1"; }
        return $head !== '' && strpos($head, "\0") === FALSE;
    }

    /** @return array ['error' => msg] or ['rows' => [['line'=>n,'raw'=>[key=>string]], ...]] */
    public function parse($path, $ext, array $columns)
    {
        $types = ['xlsx' => 'Xlsx', 'xls' => 'Xls', 'csv' => 'Csv'];
        if (!isset($types[$ext])) {
            return ['error' => 'Unsupported file type.'];
        }

        try {
            $reader = IOFactory::createReader($types[$ext]);
            $reader->setReadDataOnly(FALSE);
            $sheet = $reader->load($path)->getSheet(0);
        } catch (\Throwable $e) {
            log_message('error', 'Import parse failed: ' . $e->getMessage());
            return ['error' => 'The file could not be read. Make sure it is a valid Excel or CSV file.'];
        }

        $maxCol = min(Coordinate::columnIndexFromString($sheet->getHighestDataColumn()), 30);

        $aliases = [];
        foreach ($columns as $key => $def) {
            $aliases[$key] = array_map([__CLASS__, 'norm_header'], array_merge([$def[0]], $def[1]));
        }

        $map = [];
        for ($c = 1; $c <= $maxCol; $c++) {
            $h = self::norm_header($this->_cell($sheet->getCell([$c, 1])));
            if ($h === '') { continue; }
            foreach ($aliases as $key => $list) {
                if (!isset($map[$key]) && in_array($h, $list, TRUE)) {
                    $map[$key] = $c;
                    break;
                }
            }
        }

        $missing = [];
        foreach ($columns as $key => $def) {
            if ($def[2] && !isset($map[$key])) { $missing[] = $def[0]; }
        }
        if ($missing) {
            return ['error' => 'Missing required column(s): ' . implode(', ', $missing) . '. Download the template to see the expected layout.'];
        }

        $rows    = [];
        $highest = min($sheet->getHighestDataRow(), 5001);
        for ($r = 2; $r <= $highest; $r++) {
            $raw = [];
            $blank = TRUE;
            foreach ($columns as $key => $def) {
                $val = isset($map[$key]) ? $this->_cell($sheet->getCell([$map[$key], $r])) : '';
                if ($val !== '') { $blank = FALSE; }
                $raw[$key] = $val;
            }
            if ($blank) { continue; }
            if (count($rows) >= self::MAX_ROWS) {
                return ['error' => 'This file has more than ' . self::MAX_ROWS . ' data rows. Please split it into smaller files.'];
            }
            $rows[] = ['line' => $r, 'raw' => $raw];
        }
        return ['rows' => $rows];
    }

    private function _cell($cell)
    {
        try {
            $v = $cell->getCalculatedValue();
        } catch (\Throwable $e) {
            return '';
        }
        if (is_object($v))  { $v = (string) $v; }
        if (is_bool($v))    { return $v ? 'Yes' : 'No'; }
        if (is_int($v) || is_float($v)) {
            if (Date::isDateTime($cell)) {
                return Date::excelToDateTimeObject($v)->format('Y-m-d');
            }
            return rtrim(rtrim(sprintf('%.10F', $v), '0'), '.');
        }
        return trim((string) $v);
    }

    /** Streams a template file (xlsx or csv) with sample rows, then exits. */
    public function template($basename, array $columns, array $samples, array $notes, $format, array $lists = [])
    {
        $headers = [];
        foreach ($columns as $def) { $headers[] = $def[0]; }

        if ($format === 'csv') {
            $this->download_csv($basename . '.csv', $headers, $samples);
        }

        $ss    = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setTitle('Template');

        foreach ($headers as $i => $h) {
            $c = $i + 1;
            $sheet->setCellValueExplicit([$c, 1], $h, DataType::TYPE_STRING);
            $sheet->getColumnDimensionByColumn($c)->setWidth(max(16, mb_strlen($h) + 6));
        }
        foreach ($samples as $ri => $row) {
            foreach ($row as $ci => $v) {
                $coord = [$ci + 1, $ri + 2];
                if (is_int($v) || is_float($v)) {
                    $sheet->setCellValue($coord, $v);
                } else {
                    $sheet->setCellValueExplicit($coord, (string) $v, DataType::TYPE_STRING);
                }
            }
        }

        $last = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle('A1:' . $last . '1')->applyFromArray([
            'font' => ['bold' => TRUE, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
        ]);
        $sheet->freezePane('A2');

        foreach ($lists as $colIndex => $csv) {
            $letter = Coordinate::stringFromColumnIndex($colIndex);
            $dv = new DataValidation();
            $dv->setType(DataValidation::TYPE_LIST);
            $dv->setAllowBlank(TRUE);
            $dv->setFormula1('"' . $csv . '"');
            $sheet->setDataValidation($letter . '2:' . $letter . '501', $dv);
        }

        $info = $ss->createSheet();
        $info->setTitle('Instructions');
        $info->setCellValue('A1', 'How to fill the Template sheet');
        $info->getStyle('A1')->getFont()->setBold(TRUE);
        foreach ($notes as $i => $line) {
            $info->setCellValue('A' . ($i + 3), $line);
        }
        $info->getColumnDimension('A')->setWidth(110);
        $ss->setActiveSheetIndex(0);

        while (ob_get_level() > 0) { ob_end_clean(); }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $basename . '.xlsx"');
        header('Cache-Control: no-store');
        IOFactory::createWriter($ss, 'Xlsx')->save('php://output');
        exit;
    }

    public function download_csv($filename, array $header, array $rows)
    {
        while (ob_get_level() > 0) { ob_end_clean(); }
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $header);
        foreach ($rows as $row) {
            fputcsv($out, array_map([$this, '_csv_safe'], $row));
        }
        fclose($out);
        exit;
    }

    private function _csv_safe($v)
    {
        $v = (string) $v;
        return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== FALSE) ? "'" . $v : $v;
    }

    /* ---- temporary review storage (server side, one hour) ---- */

    public function store($uid, array $payload)
    {
        if (!is_dir($this->dir)) { mkdir($this->dir, 0755, TRUE); }
        $token = bin2hex(random_bytes(16));
        file_put_contents(
            $this->dir . (int) $uid . '_' . $token . '.json',
            json_encode($payload, JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
            LOCK_EX
        );
        return $token;
    }

    public function load($uid, $token)
    {
        if (!preg_match('/^[a-f0-9]{32}$/', (string) $token)) { return NULL; }
        $file = $this->dir . (int) $uid . '_' . $token . '.json';
        if (!is_file($file) || filemtime($file) < time() - 3600) { return NULL; }
        $data = json_decode(file_get_contents($file), TRUE);
        return is_array($data) ? $data : NULL;
    }

    public function delete($uid, $token)
    {
        if (preg_match('/^[a-f0-9]{32}$/', (string) $token)) {
            @unlink($this->dir . (int) $uid . '_' . $token . '.json');
        }
    }

    public function purge_old()
    {
        foreach (glob($this->dir . '*.json') ?: [] as $file) {
            if (filemtime($file) < time() - 3600) { @unlink($file); }
        }
    }
}