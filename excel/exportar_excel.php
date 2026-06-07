<?php
declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

date_default_timezone_set('America/El_Salvador');

if (ob_get_length()) {
    ob_clean();
}

$payload = json_decode(file_get_contents('php://input'), true);

if (!is_array($payload)) {
    http_response_code(400);
    exit('El cuerpo de la solicitud no es valido.');
}

$pokemon = isset($payload['pokemon']) && is_array($payload['pokemon']) ? $payload['pokemon'] : [];
$summary = isset($payload['summary']) && is_array($payload['summary']) ? $payload['summary'] : [];
$selected = isset($payload['selected']) && is_array($payload['selected']) ? $payload['selected'] : [];
$ai = isset($payload['ai']) && is_array($payload['ai']) ? $payload['ai'] : [];
$generatedAt = (string) ($payload['generated_at'] ?? date(DATE_ATOM));
$filter = isset($payload['filter']) && is_array($payload['filter']) ? $payload['filter'] : [];

if (empty($pokemon)) {
    http_response_code(400);
    exit('No hay datos para generar el Excel.');
}

$spreadsheet = new Spreadsheet();
$summarySheet = $spreadsheet->getActiveSheet();
$summarySheet->setTitle('Resumen IA');

buildSummarySheet($summarySheet, $summary, $selected, $ai, $filter, $generatedAt);

$dataSheet = $spreadsheet->createSheet();
$dataSheet->setTitle('Pokemon');
buildDataSheet($dataSheet, $pokemon);

$spreadsheet->setActiveSheetIndex(0);

$writer = new Xlsx($spreadsheet);

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="pulso-pokedex.xlsx"');
header('Cache-Control: max-age=0');

$writer->save('php://output');
exit;

function buildSummarySheet($sheet, array $summary, array $selected, array $ai, array $filter, string $generatedAt): void
{
    $sheet->mergeCells('A1:H1');
    $sheet->setCellValue('A1', 'Pokebola Gerencial');
    $sheet->mergeCells('A2:H2');
    $sheet->setCellValue('A2', 'Reporte generado desde PokeAPI con IA real y exportacion a Excel');

    $sheet->setCellValue('A4', 'Generado');
    $sheet->setCellValue('B4', formatDate($generatedAt));
    $sheet->setCellValue('A5', 'Tipo filtrado');
    $sheet->setCellValue('B5', humanizeValue((string) ($filter['type'] ?? 'all')));
    $sheet->setCellValue('D4', 'Cantidad');
    $sheet->setCellValue('E4', (int) ($summary['total'] ?? 0));
    $sheet->setCellValue('D5', 'Promedio poder');
    $sheet->setCellValue('E5', number_format((float) ($summary['avg_power'] ?? 0), 2));

    $sheet->setCellValue('A7', 'Tipo dominante');
    $sheet->setCellValue('B7', humanizeValue((string) ($summary['dominant_type'] ?? '-')));
    $sheet->setCellValue('D7', 'Mas potente');
    $sheet->setCellValue('E7', (string) ($summary['strongest']['display_name'] ?? '-'));
    $sheet->setCellValue('A8', 'Velocidad media');
    $sheet->setCellValue('B8', number_format((float) ($summary['average_stats']['speed'] ?? 0), 2));
    $sheet->setCellValue('D8', 'Rapido');
    $sheet->setCellValue('E8', (string) ($summary['fastest']['display_name'] ?? '-'));

    $sheet->mergeCells('A10:H12');
    $sheet->setCellValue('A10', buildAiText($ai));

    $sheet->mergeCells('A14:H14');
    $sheet->setCellValue('A14', 'Lectura ejecutiva');
    $sheet->setCellValue('A15', 'El lote actual combina una linea ofensiva y una lectura de roles que puedes usar para priorizar velocidad, defensa o ataque especial segun el equipo.');
    $sheet->mergeCells('A15:H17');

    $sheet->getStyle('A1:H1')->getFont()->setBold(true)->setSize(18);
    $sheet->getStyle('A2:H2')->getFont()->setItalic(true)->getColor()->setRGB('64748b');
    $sheet->getStyle('A1:H2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('A1:H2')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
    $sheet->getStyle('A1:H2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('eaf4ff');

    styleMetricBlock($sheet, 'A4:B8');
    styleMetricBlock($sheet, 'D4:E8');

    $sheet->getStyle('A10:H12')->getAlignment()->setWrapText(true);
    $sheet->getStyle('A10:H12')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('f7fbff');
    $sheet->getStyle('A10:H12')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('cbd5e1');

    $sheet->getStyle('A14:H14')->getFont()->setBold(true)->setSize(12);
    $sheet->getStyle('A15:H17')->getAlignment()->setWrapText(true);
    $sheet->getStyle('A15:H17')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('f8fbff');
    $sheet->getStyle('A15:H17')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('cbd5e1');

    foreach (range('A', 'H') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
}

function buildDataSheet($sheet, array $pokemon): void
{
    $headers = [
        'ID',
        'Nombre',
        'Tipos',
        'Habilidades',
        'Rol IA',
        'HP',
        'Ataque',
        'Defensa',
        'At. Esp.',
        'Def. Esp.',
        'Velocidad',
        'Poder',
    ];

    $sheet->fromArray($headers, null, 'A1');

    $row = 2;
    foreach ($pokemon as $item) {
        $sheet->setCellValue("A{$row}", (int) ($item['id'] ?? 0));
        $sheet->setCellValue("B{$row}", (string) ($item['display_name'] ?? $item['name'] ?? ''));
        $sheet->setCellValue("C{$row}", implode(', ', array_map('humanizeValue', (array) ($item['types'] ?? []))));
        $sheet->setCellValue("D{$row}", implode(', ', array_map('humanizeValue', (array) ($item['abilities'] ?? []))));
        $sheet->setCellValue("E{$row}", (string) ($item['role'] ?? ''));
        $sheet->setCellValue("F{$row}", (int) ($item['stats']['hp'] ?? 0));
        $sheet->setCellValue("G{$row}", (int) ($item['stats']['attack'] ?? 0));
        $sheet->setCellValue("H{$row}", (int) ($item['stats']['defense'] ?? 0));
        $sheet->setCellValue("I{$row}", (int) ($item['stats']['special-attack'] ?? ($item['stats']['special_attack'] ?? 0)));
        $sheet->setCellValue("J{$row}", (int) ($item['stats']['special-defense'] ?? ($item['stats']['special_defense'] ?? 0)));
        $sheet->setCellValue("K{$row}", (int) ($item['stats']['speed'] ?? 0));
        $sheet->setCellValue("L{$row}", (int) ($item['power_score'] ?? 0));
        $row++;
    }

    $lastRow = max(2, $row - 1);

    $sheet->getStyle('A1:L1')->getFont()->setBold(true)->getColor()->setRGB('ffffff');
    $sheet->getStyle('A1:L1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0f172a');
    $sheet->getStyle("A1:L{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('cbd5e1');
    $sheet->getStyle('A1:L1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->freezePane('A2');
    $sheet->setAutoFilter("A1:L{$lastRow}");
    $sheet->getStyle("A2:L{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

    for ($col = 'A'; $col <= 'L'; $col++) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
}

function styleMetricBlock($sheet, string $range): void
{
    $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('f8fbff');
    $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('cbd5e1');
    $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
}

function buildAiText(array $ai): string
{
    $title = (string) ($ai['title'] ?? 'Analisis IA');
    $lines = array_map(static function ($line): string {
        return strip_tags((string) $line);
    }, (array) ($ai['lines'] ?? []));

    $text = $title . PHP_EOL . PHP_EOL . implode(PHP_EOL, $lines);

    return mb_convert_encoding($text, 'UTF-8', 'UTF-8');
}

function humanizeValue(string $value): string
{
    $value = strtolower(trim($value));
    $value = str_replace(['-', '_'], ' ', $value);
    return ucwords($value);
}

function formatDate(string $value): string
{
    try {
        $date = new DateTime($value);
        return $date->format('d/m/Y H:i');
    } catch (Throwable $exception) {
        return $value;
    }
}
