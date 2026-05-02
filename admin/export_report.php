<?php
require_once __DIR__ . '/config.php';

requerirAutenticacion();

$pdo = getDB();
$adminActual = obtenerAdminActual($pdo);
if (!adminCan($adminActual, 'manage_reports')) {
    http_response_code(403);
    exit('No tienes permisos para exportar reportes.');
}

function normalizeIdList($values)
{
    if (!is_array($values)) {
        $values = $values !== null && $values !== '' ? [$values] : [];
    }

    $normalized = [];
    foreach ($values as $value) {
        if (is_numeric($value)) {
            $normalized[] = (int) $value;
        }
    }

    return array_values(array_unique(array_filter($normalized)));
}

function matchesDateRange($date, $from, $to)
{
    if (!$from && !$to) {
        return true;
    }

    $baseDate = $date ?: null;
    if (!$baseDate) {
        return false;
    }

    if ($from && $baseDate < $from) {
        return false;
    }
    if ($to && $baseDate > $to) {
        return false;
    }

    return true;
}

function escapeXmlValue($value)
{
    return htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function xlsxColumnName($index)
{
    $index++;
    $column = '';
    while ($index > 0) {
        $mod = ($index - 1) % 26;
        $column = chr(65 + $mod) . $column;
        $index = (int) (($index - $mod) / 26);
    }
    return $column;
}

function createSheetXml(array $rows)
{
    $xmlRows = [];
    foreach ($rows as $rowIndex => $cells) {
        $cellXml = '';
        foreach ($cells as $colIndex => $cell) {
            $value = $cell['value'] ?? '';
            $style = (int) ($cell['style'] ?? 0);
            $type = $cell['type'] ?? (is_numeric($value) ? 'number' : 'string');
            $coord = xlsxColumnName($colIndex) . ($rowIndex + 1);

            if ($type === 'number') {
                $cellXml .= '<c r="' . $coord . '" s="' . $style . '"><v>' . (0 + $value) . '</v></c>';
            } else {
                $cellXml .= '<c r="' . $coord . '" t="inlineStr" s="' . $style . '"><is><t>' . escapeXmlValue($value) . '</t></is></c>';
            }
        }
        $xmlRows[] = '<row r="' . ($rowIndex + 1) . '">' . $cellXml . '</row>';
    }

    return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<sheetData>' . implode('', $xmlRows) . '</sheetData>'
        . '</worksheet>';
}

function createStylesXml()
{
    return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="4">'
        . '<font><sz val="11"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="16"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FF1D4D24"/><name val="Calibri"/></font>'
        . '</fonts>'
        . '<fills count="5">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF00B35A"/><bgColor indexed="64"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF333333"/><bgColor indexed="64"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFF3F8F4"/><bgColor indexed="64"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="2">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border><left style="thin"/><right style="thin"/><top style="thin"/><bottom style="thin"/><diagonal/></border>'
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="5">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
        . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
        . '<xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
        . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1"/>'
        . '</cellXfs>'
        . '</styleSheet>';
}

function outputXlsxReport(array $report, $filename)
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('ZipArchive no está disponible en este servidor.');
    }

    $zip = new ZipArchive();
    $tempFile = tempnam(sys_get_temp_dir(), 'smpro_xlsx_');
    if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('No se pudo crear el archivo XLSX.');
    }

    $sheets = [];

    $summaryRows = [
        [['value' => $report['title'], 'style' => 1]],
        [['value' => 'Generado', 'style' => 3], ['value' => $report['generated_at'], 'style' => 4]],
        [['value' => 'Filtros aplicados', 'style' => 3], ['value' => implode(' | ', $report['filter_labels']), 'style' => 4]],
        [],
        [['value' => 'Métrica', 'style' => 2], ['value' => 'Valor', 'style' => 2]],
    ];
    foreach ($report['summary_cards'] as $card) {
        $summaryRows[] = [
            ['value' => $card['label'], 'style' => 3],
            ['value' => $card['value'], 'style' => 'number' === ($card['type'] ?? 'number') ? 4 : 4, 'type' => is_numeric($card['value']) ? 'number' : 'string'],
        ];
    }
    $sheets[] = ['name' => 'Resumen', 'rows' => $summaryRows];

    foreach ($report['sections'] as $section) {
        $rows = [
            [['value' => $section['title'], 'style' => 1]],
            [['value' => $section['subtitle'], 'style' => 4]],
            [],
        ];
        $headerRow = [];
        foreach ($section['headers'] as $header) {
            $headerRow[] = ['value' => $header, 'style' => 2];
        }
        $rows[] = $headerRow;

        foreach ($section['rows'] as $row) {
            $excelRow = [];
            foreach ($row as $cell) {
                $excelRow[] = [
                    'value' => $cell,
                    'style' => is_numeric($cell) ? 4 : 4,
                    'type' => is_numeric($cell) ? 'number' : 'string',
                ];
            }
            $rows[] = $excelRow;
        }

        $sheets[] = ['name' => substr($section['sheet_name'], 0, 31), 'rows' => $rows];
    }

    $sheetEntries = [];
    $relsEntries = [];
    foreach ($sheets as $index => $sheet) {
        $sheetId = $index + 1;
        $sheetFile = 'xl/worksheets/sheet' . $sheetId . '.xml';
        $zip->addFromString($sheetFile, createSheetXml($sheet['rows']));
        $sheetEntries[] = '<sheet name="' . escapeXmlValue($sheet['name']) . '" sheetId="' . $sheetId . '" r:id="rId' . $sheetId . '"/>';
        $relsEntries[] = '<Relationship Id="rId' . $sheetId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $sheetId . '.xml"/>';
    }

    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . implode('', array_map(static function ($index) {
            $sheetId = $index + 1;
            return '<Override PartName="/xl/worksheets/sheet' . $sheetId . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }, array_keys($sheets)))
        . '</Types>');
    $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>');
    $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'
        . implode('', $sheetEntries)
        . '</sheets></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . implode('', $relsEntries)
        . '<Relationship Id="rId' . (count($sheets) + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>');
    $zip->addFromString('xl/styles.xml', createStylesXml());
    $zip->close();

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($tempFile));
    readfile($tempFile);
    @unlink($tempFile);
    exit;
}

class SimplePdfReport
{
    private $pages = [];
    private $currentContent = '';
    private $pageWidth = 612;
    private $pageHeight = 792;
    private $margin = 40;
    private $cursorY = 40;

    public function __construct()
    {
        $this->addPage();
    }

    public function addPage()
    {
        if ($this->currentContent !== '') {
            $this->pages[] = $this->currentContent;
        }
        $this->currentContent = '';
        $this->cursorY = 40;
    }

    private function pdfY($topY)
    {
        return $this->pageHeight - $topY;
    }

    private function escapeText($text)
    {
        $text = (string) $text;
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
        if ($converted !== false) {
            $text = $converted;
        }
        $text = str_replace('\\', '\\\\', $text);
        $text = str_replace(['(', ')'], ['\(', '\)'], $text);
        return preg_replace('/[\x00-\x1F]/', ' ', $text);
    }

    public function ensureSpace($height)
    {
        if (($this->cursorY + $height) > ($this->pageHeight - $this->margin)) {
            $this->addPage();
        }
    }

    public function rect($x, $y, $w, $h, array $fillRgb = [1, 1, 1], array $strokeRgb = [0.8, 0.8, 0.8])
    {
        $py = $this->pdfY($y + $h);
        $this->currentContent .= sprintf(
            "%.3F %.3F %.3F rg %.3F %.3F %.3F RG %.2F %.2F %.2F %.2F re B\n",
            $fillRgb[0], $fillRgb[1], $fillRgb[2],
            $strokeRgb[0], $strokeRgb[1], $strokeRgb[2],
            $x, $py, $w, $h
        );
    }

    public function text($x, $y, $text, $size = 11, array $rgb = [0, 0, 0])
    {
        $py = $this->pdfY($y);
        $this->currentContent .= sprintf(
            "BT /F1 %.2F Tf %.3F %.3F %.3F rg 1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n",
            $size,
            $rgb[0], $rgb[1], $rgb[2],
            $x, $py,
            $this->escapeText($text)
        );
    }

    public function wrapText($text, $maxWidth, $size = 11)
    {
        $maxChars = max(8, (int) floor($maxWidth / ($size * 0.52)));
        $words = preg_split('/\s+/', trim((string) $text));
        $lines = [];
        $line = '';
        foreach ($words as $word) {
            $candidate = $line === '' ? $word : $line . ' ' . $word;
            if (mb_strlen($candidate) > $maxChars) {
                if ($line !== '') {
                    $lines[] = $line;
                }
                $line = $word;
            } else {
                $line = $candidate;
            }
        }
        if ($line !== '') {
            $lines[] = $line;
        }
        return $lines ?: [''];
    }

    public function drawTitle($title, $subtitle)
    {
        $this->rect(40, 30, 532, 70, [0.0, 0.7, 0.35], [0.0, 0.7, 0.35]);
        $this->text(55, 62, $title, 20, [1, 1, 1]);
        $this->text(55, 84, $subtitle, 11, [0.15, 0.28, 0.15]);
        $this->cursorY = 120;
    }

    public function drawMetricCards(array $cards)
    {
        $x = 40;
        $y = $this->cursorY;
        $width = 255;
        $height = 54;
        foreach ($cards as $index => $card) {
            $row = intdiv($index, 2);
            $col = $index % 2;
            $cardX = $x + ($col * 277);
            $cardY = $y + ($row * 68);
            $this->ensureSpace(70);
            $this->rect($cardX, $cardY, $width, $height, [0.95, 0.98, 0.96], [0.78, 0.88, 0.80]);
            $this->text($cardX + 14, $cardY + 20, $card['label'], 10, [0.2, 0.28, 0.2]);
            $this->text($cardX + 14, $cardY + 41, (string) $card['value'], 18, [0.0, 0.55, 0.27]);
        }
        $this->cursorY = $y + (ceil(count($cards) / 2) * 68);
    }

    public function drawParagraph($text, $size = 11, $width = 520)
    {
        $lines = $this->wrapText($text, $width, $size);
        $height = count($lines) * ($size + 4);
        $this->ensureSpace($height + 10);
        foreach ($lines as $line) {
            $this->text(40, $this->cursorY, $line, $size, [0.18, 0.18, 0.18]);
            $this->cursorY += $size + 4;
        }
        $this->cursorY += 6;
    }

    public function drawBarChart($title, array $labels, array $values)
    {
        if (!$labels || !$values) {
            return;
        }

        $this->ensureSpace(190);
        $chartTop = $this->cursorY;
        $this->text(40, $chartTop, $title, 13, [0.1, 0.1, 0.1]);
        $chartY = $chartTop + 18;
        $chartHeight = 130;
        $chartWidth = 520;
        $this->rect(40, $chartY, $chartWidth, $chartHeight, [1, 1, 1], [0.82, 0.82, 0.82]);
        $max = max($values) ?: 1;
        $barCount = count($values);
        $barWidth = max(18, (int) floor(($chartWidth - 40) / max(1, $barCount)));
        foreach ($values as $index => $value) {
            $barHeight = ($chartHeight - 28) * ($value / $max);
            $barX = 56 + ($index * $barWidth);
            $barY = $chartY + ($chartHeight - 18 - $barHeight);
            $this->rect($barX, $barY, $barWidth - 8, $barHeight, [0.0, 0.7, 0.35], [0.0, 0.7, 0.35]);
            $this->text($barX, $chartY + $chartHeight - 4, mb_substr((string) $labels[$index], 0, 12), 7, [0.2, 0.2, 0.2]);
            $this->text($barX, $barY - 4, (string) $value, 8, [0.1, 0.1, 0.1]);
        }
        $this->cursorY += 170;
    }

    public function drawTable($title, array $headers, array $rows)
    {
        $this->ensureSpace(60);
        $this->text(40, $this->cursorY, $title, 13, [0.1, 0.1, 0.1]);
        $this->cursorY += 14;
        $tableWidth = 520;
        $colWidth = $tableWidth / max(1, count($headers));
        $rowHeight = 18;

        $this->rect(40, $this->cursorY, $tableWidth, $rowHeight, [0.2, 0.2, 0.2], [0.2, 0.2, 0.2]);
        foreach ($headers as $index => $header) {
            $this->text(44 + ($index * $colWidth), $this->cursorY + 12, mb_substr((string) $header, 0, 24), 9, [1, 1, 1]);
        }
        $this->cursorY += $rowHeight;

        foreach ($rows as $rowIndex => $row) {
            $this->ensureSpace($rowHeight + 4);
            $fill = $rowIndex % 2 === 0 ? [0.97, 0.98, 0.97] : [1, 1, 1];
            $this->rect(40, $this->cursorY, $tableWidth, $rowHeight, $fill, [0.85, 0.85, 0.85]);
            foreach ($row as $index => $cell) {
                $maxChars = max(6, (int) floor(($colWidth - 8) / 4.6));
                $text = mb_substr((string) $cell, 0, $maxChars);
                $this->text(44 + ($index * $colWidth), $this->cursorY + 12, $text, 8, [0.15, 0.15, 0.15]);
            }
            $this->cursorY += $rowHeight;
        }

        $this->cursorY += 12;
    }

    public function output($filename)
    {
        if ($this->currentContent !== '') {
            $this->pages[] = $this->currentContent;
            $this->currentContent = '';
        }

        $objects = [];
        $fontId = 1;
        $objects[$fontId] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

        $pageIds = [];
        $contentIds = [];
        $nextId = 2;

        foreach ($this->pages as $pageContent) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $contentIds[] = $contentId;
            $pageIds[] = $pageId;
            $objects[$contentId] = "<< /Length " . strlen($pageContent) . " >>\nstream\n" . $pageContent . "endstream";
        }

        $pagesId = $nextId++;
        foreach ($pageIds as $index => $pageId) {
            $objects[$pageId] = "<< /Type /Page /Parent {$pagesId} 0 R /MediaBox [0 0 {$this->pageWidth} {$this->pageHeight}] /Resources << /Font << /F1 {$fontId} 0 R >> >> /Contents {$contentIds[$index]} 0 R >>";
        }

        $kids = implode(' ', array_map(static function ($pageId) {
            return $pageId . ' 0 R';
        }, $pageIds));
        $objects[$pagesId] = "<< /Type /Pages /Count " . count($pageIds) . " /Kids [ {$kids} ] >>";

        $catalogId = $nextId++;
        $objects[$catalogId] = "<< /Type /Catalog /Pages {$pagesId} 0 R >>";

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        ksort($objects);
        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $object . "\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . ($catalogId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $catalogId; $i++) {
            $offset = $offsets[$i] ?? 0;
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size " . ($catalogId + 1) . " /Root {$catalogId} 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit;
    }
}

function outputPdfReport(array $report, $filename)
{
    $pdf = new SimplePdfReport();
    $pdf->drawTitle($report['title'], 'Generado el ' . $report['generated_at']);
    $pdf->drawMetricCards($report['summary_cards']);
    $pdf->drawParagraph('Filtros aplicados: ' . implode(' | ', $report['filter_labels']));
    $pdf->drawBarChart('Resumen general', array_column($report['summary_cards'], 'label'), array_map('intval', array_column($report['summary_cards'], 'value')));

    foreach ($report['sections'] as $section) {
        if (!empty($section['chart']['labels']) && !empty($section['chart']['values'])) {
            $pdf->drawBarChart($section['chart']['title'], $section['chart']['labels'], $section['chart']['values']);
        }
        $pdf->drawTable($section['title'], $section['headers'], $section['rows']);
    }

    $pdf->output($filename);
}

$scope = $_GET['scope'] ?? 'general';
$mode = $_GET['mode'] ?? 'complete';
$format = $_GET['format'] ?? 'pdf';
$dateFrom = trim((string) ($_GET['date_from'] ?? ''));
$dateTo = trim((string) ($_GET['date_to'] ?? ''));
$masterclassIds = normalizeIdList($_GET['masterclass_ids'] ?? []);
$courseIds = normalizeIdList($_GET['course_ids'] ?? []);
$levelIds = normalizeIdList($_GET['level_ids'] ?? []);
$useCustomFilters = $mode === 'custom';

$masterclassDetail = $pdo->query("
    SELECT mr.*, mh.title AS masterclass_title, mh.event_date, mh.event_time, mh.id AS history_id
    FROM masterclass_registrations mr
    JOIN masterclass_history mh ON mh.id = mr.masterclass_history_id
    ORDER BY mh.created_at DESC, mr.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
$courseDetail = getCourseRegistrationsSummary($pdo);

$filteredMasterclass = array_values(array_filter($masterclassDetail, static function ($row) use ($useCustomFilters, $masterclassIds, $dateFrom, $dateTo) {
    if (!$useCustomFilters) {
        return true;
    }
    if ($masterclassIds && !in_array((int) $row['history_id'], $masterclassIds, true)) {
        return false;
    }
    return matchesDateRange($row['event_date'] ?? '', $dateFrom, $dateTo);
}));

$filteredCourses = array_values(array_filter($courseDetail, static function ($row) use ($useCustomFilters, $courseIds, $levelIds, $dateFrom, $dateTo) {
    if (!$useCustomFilters) {
        return true;
    }
    if ($courseIds && !in_array((int) $row['course_id'], $courseIds, true)) {
        return false;
    }
    if ($levelIds) {
        $levelId = (int) ($row['level_id'] ?? 0);
        if ($levelId === 0 || !in_array($levelId, $levelIds, true)) {
            return false;
        }
    }
    $referenceDate = !empty($row['event_date']) ? $row['event_date'] : substr((string) ($row['created_at'] ?? ''), 0, 10);
    return matchesDateRange($referenceDate, $dateFrom, $dateTo);
}));

$masterSummaryMap = [];
foreach ($filteredMasterclass as $row) {
    $key = (int) $row['history_id'];
    if (!isset($masterSummaryMap[$key])) {
        $masterSummaryMap[$key] = [
            'title' => $row['masterclass_title'],
            'date' => $row['event_date'],
            'time' => $row['event_time'],
            'registrados' => 0,
            'asistentes' => 0,
            'certificados' => 0,
        ];
    }
    $masterSummaryMap[$key]['registrados']++;
    $masterSummaryMap[$key]['asistentes'] += !empty($row['attended']) ? 1 : 0;
    $masterSummaryMap[$key]['certificados'] += !empty($row['certificate_sent_at']) ? 1 : 0;
}

$courseSummaryMap = [];
foreach ($filteredCourses as $row) {
    $summaryKey = ($row['event_id'] ?: 'pending') . '-' . (int) $row['course_id'] . '-' . (int) ($row['level_id'] ?? 0);
    $courseLabel = buildCourseDisplayName($row['course_name'] ?? '', $row['level_name'] ?? '');
    if (!isset($courseSummaryMap[$summaryKey])) {
        $courseSummaryMap[$summaryKey] = [
            'title' => $courseLabel,
            'date' => $row['event_date'] ?: 'Sin fecha',
            'time' => !empty($row['event_time']) ? substr((string) $row['event_time'], 0, 5) : '—',
            'status' => $row['status'] === 'pending' ? 'Pendiente' : 'Programado',
            'registrados' => 0,
            'pagados' => 0,
            'asistentes' => 0,
            'certificados' => 0,
        ];
    }
    $courseSummaryMap[$summaryKey]['registrados']++;
    $courseSummaryMap[$summaryKey]['pagados'] += !empty($row['payment_confirmed']) ? 1 : 0;
    $courseSummaryMap[$summaryKey]['asistentes'] += !empty($row['attended']) ? 1 : 0;
    $courseSummaryMap[$summaryKey]['certificados'] += !empty($row['certificate_sent_at']) ? 1 : 0;
}

$summaryCards = [];
if ($scope === 'general' || $scope === 'masterclass') {
    $summaryCards[] = ['label' => 'Inscritos Masterclass', 'value' => count($filteredMasterclass)];
    $summaryCards[] = ['label' => 'Asistentes Masterclass', 'value' => count(array_filter($filteredMasterclass, static function ($row) { return !empty($row['attended']); }))];
    $summaryCards[] = ['label' => 'Certificados Masterclass', 'value' => count(array_filter($filteredMasterclass, static function ($row) { return !empty($row['certificate_sent_at']); }))];
}
if ($scope === 'general' || $scope === 'courses') {
    $summaryCards[] = ['label' => 'Inscritos Cursos', 'value' => count($filteredCourses)];
    $summaryCards[] = ['label' => 'Pagos confirmados', 'value' => count(array_filter($filteredCourses, static function ($row) { return !empty($row['payment_confirmed']); }))];
    $summaryCards[] = ['label' => 'Asistentes Cursos', 'value' => count(array_filter($filteredCourses, static function ($row) { return !empty($row['attended']); }))];
    $summaryCards[] = ['label' => 'Certificados Cursos', 'value' => count(array_filter($filteredCourses, static function ($row) { return !empty($row['certificate_sent_at']); }))];
}

$filterLabels = [
    'Alcance: ' . ($scope === 'general' ? 'General' : ($scope === 'masterclass' ? 'Masterclass' : 'Cursos')),
    'Modo: ' . ($useCustomFilters ? 'Personalizado' : 'Completo'),
];
if ($dateFrom) {
    $filterLabels[] = 'Desde: ' . $dateFrom;
}
if ($dateTo) {
    $filterLabels[] = 'Hasta: ' . $dateTo;
}
if ($useCustomFilters && $masterclassIds) {
    $filterLabels[] = 'Masterclass filtradas: ' . count($masterclassIds);
}
if ($useCustomFilters && $courseIds) {
    $filterLabels[] = 'Cursos filtrados: ' . count($courseIds);
}
if ($useCustomFilters && $levelIds) {
    $filterLabels[] = 'Niveles filtrados: ' . count($levelIds);
}

$sections = [];
if ($scope === 'general' || $scope === 'masterclass') {
    $sections[] = [
        'title' => 'Masterclass - Resumen',
        'subtitle' => 'Concentrado por edición histórica',
        'sheet_name' => 'Masterclass Resumen',
        'headers' => ['Masterclass', 'Fecha', 'Hora', 'Registrados', 'Asistentes', 'Certificados'],
        'rows' => array_map(static function ($row) {
            return [
                $row['title'],
                $row['date'] ?: '—',
                $row['time'] ? substr((string) $row['time'], 0, 5) : '—',
                $row['registrados'],
                $row['asistentes'],
                $row['certificados'],
            ];
        }, array_values($masterSummaryMap)),
        'chart' => [
            'title' => 'Asistencia por masterclass',
            'labels' => array_map(static function ($row) { return mb_substr((string) $row['title'], 0, 16); }, array_values($masterSummaryMap)),
            'values' => array_map(static function ($row) { return (int) $row['asistentes']; }, array_values($masterSummaryMap)),
        ],
    ];
    $sections[] = [
        'title' => 'Masterclass - Participantes',
        'subtitle' => 'Detalle individual de registros',
        'sheet_name' => 'Masterclass Detalle',
        'headers' => ['Masterclass', 'Participante', 'Correo', 'Telefono', 'Asistencia', 'Certificado', 'Registro'],
        'rows' => array_map(static function ($row) {
            return [
                $row['masterclass_title'],
                $row['nombre'],
                $row['correo'],
                $row['telefono'],
                !empty($row['attended']) ? 'Sí' : 'No',
                !empty($row['certificate_sent_at']) ? 'Enviado' : 'No',
                substr((string) $row['created_at'], 0, 16),
            ];
        }, $filteredMasterclass),
        'chart' => ['title' => '', 'labels' => [], 'values' => []],
    ];
}

if ($scope === 'general' || $scope === 'courses') {
    $sections[] = [
        'title' => 'Cursos - Resumen',
        'subtitle' => 'Concentrado por curso, nivel y fecha',
        'sheet_name' => 'Cursos Resumen',
        'headers' => ['Curso', 'Fecha', 'Hora', 'Estado', 'Inscritos', 'Pagados', 'Asistentes', 'Certificados'],
        'rows' => array_map(static function ($row) {
            return [
                $row['title'],
                $row['date'],
                $row['time'],
                $row['status'],
                $row['registrados'],
                $row['pagados'],
                $row['asistentes'],
                $row['certificados'],
            ];
        }, array_values($courseSummaryMap)),
        'chart' => [
            'title' => 'Pagos confirmados por grupo',
            'labels' => array_map(static function ($row) { return mb_substr((string) $row['title'], 0, 16); }, array_values($courseSummaryMap)),
            'values' => array_map(static function ($row) { return (int) $row['pagados']; }, array_values($courseSummaryMap)),
        ],
    ];
    $sections[] = [
        'title' => 'Cursos - Participantes',
        'subtitle' => 'Detalle de pagos, asistencia y certificados',
        'sheet_name' => 'Cursos Detalle',
        'headers' => ['Curso', 'Participante', 'Correo', 'Estado', 'Pago', 'Asistencia', 'Certificado', 'Confirmación', 'Fecha'],
        'rows' => array_map(static function ($row) {
            return [
                buildCourseDisplayName($row['course_name'] ?? '', $row['level_name'] ?? ''),
                $row['nombre'],
                $row['correo'],
                $row['status'] === 'pending' ? 'Pendiente' : 'Programado',
                !empty($row['payment_confirmed']) ? 'Pagado' : 'No pagado',
                !empty($row['attended']) ? 'Asistió' : 'No',
                !empty($row['certificate_sent_at']) ? 'Enviado' : 'No',
                !empty($row['confirmation_sent_at']) ? 'Enviada' : 'No',
                !empty($row['event_date']) ? $row['event_date'] . ' ' . substr((string) $row['event_time'], 0, 5) : 'Sin fecha',
            ];
        }, $filteredCourses),
        'chart' => ['title' => '', 'labels' => [], 'values' => []],
    ];
}

$report = [
    'title' => 'Reporte de seguimiento SmPro',
    'generated_at' => date('d/m/Y H:i'),
    'filter_labels' => $filterLabels,
    'summary_cards' => $summaryCards,
    'sections' => $sections,
];

$filenameBase = 'reporte_smpro_' . date('Ymd_His');

try {
    if ($format === 'xlsx') {
        outputXlsxReport($report, $filenameBase . '.xlsx');
    }

    outputPdfReport($report, $filenameBase . '.pdf');
} catch (Throwable $e) {
    http_response_code(500);
    exit('No se pudo generar el reporte: ' . $e->getMessage());
}
