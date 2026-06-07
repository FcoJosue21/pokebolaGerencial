<?php
declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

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
$charts = isset($payload['charts']) && is_array($payload['charts']) ? $payload['charts'] : [];
$generatedAt = (string) ($payload['generated_at'] ?? date(DATE_ATOM));

if (empty($pokemon)) {
    http_response_code(400);
    exit('No hay datos para generar el PDF.');
}

$summaryTitle = 'Pokebola Gerencial';
$logoPath = __DIR__ . '/img/logo.jpg';
$header = '
    <table width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td width="22%" style="vertical-align: middle;">
                <img src="' . $logoPath . '" width="92">
            </td>
            <td width="78%" style="text-align: right; vertical-align: middle;">
                <div style="font-size: 22px; font-weight: bold; color: #0f172a;">' . h($summaryTitle) . '</div>
                <div style="font-size: 10pt; color: #475569;">Reporte generado el ' . h(formatDate($generatedAt)) . '</div>
            </td>
        </tr>
    </table>
    <hr style="border: 0; border-top: 1px solid #dbe4f0;">
';

$footer = '
    <table width="100%">
        <tr>
            <td style="font-size: 9pt; color: #64748b;">Fuente: PokeAPI · Pokebola Gerencial</td>
            <td style="font-size: 9pt; color: #64748b; text-align: right;">Pagina {PAGENO} / {nb}</td>
        </tr>
    </table>
';

$aiText = flattenAi($ai);
$selectedTypes = isset($selected['types']) && is_array($selected['types']) ? implode(', ', array_map('humanizeValue', $selected['types'])) : '-';
$selectedAbilities = isset($selected['abilities']) && is_array($selected['abilities']) ? implode(', ', array_map('humanizeValue', $selected['abilities'])) : '-';

$summaryCards = '
    <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse; margin-top: 4px;">
        <tr>
            <td width="25%" style="border: 1px solid #dbe4f0; background: #f8fbff; border-radius: 10px;">
                <div class="kpi-label">Pokémon</div>
                <div class="kpi-value">' . h((string) ($summary['total'] ?? count($pokemon))) . '</div>
            </td>
            <td width="25%" style="border: 1px solid #dbe4f0; background: #f8fbff;">
                <div class="kpi-label">Tipo dominante</div>
                <div class="kpi-value">' . h(humanizeValue((string) ($summary['dominant_type'] ?? '-'))) . '</div>
            </td>
            <td width="25%" style="border: 1px solid #dbe4f0; background: #f8fbff;">
                <div class="kpi-label">Mas potente</div>
                <div class="kpi-value">' . h((string) ($summary['strongest']['display_name'] ?? '-')) . '</div>
            </td>
            <td width="25%" style="border: 1px solid #dbe4f0; background: #f8fbff;">
                <div class="kpi-label">Promedio poder</div>
                <div class="kpi-value">' . h(number_format((float) ($summary['avg_power'] ?? 0), 1, '.', ',')) . '</div>
            </td>
        </tr>
    </table>
';

$averageStats = isset($summary['average_stats']) && is_array($summary['average_stats']) ? $summary['average_stats'] : [];

$averageTable = '
    <table width="100%" cellpadding="6" cellspacing="0" style="border-collapse: collapse; margin-top: 12px;">
        <tr>
            <td width="50%" style="border: 1px solid #dbe4f0;"><strong>Velocidad media:</strong> ' . h(number_format((float) ($averageStats['speed'] ?? 0), 2, '.', ',')) . '</td>
            <td width="50%" style="border: 1px solid #dbe4f0;"><strong>Defensa media:</strong> ' . h(number_format((float) ($averageStats['defense'] ?? 0), 2, '.', ',')) . '</td>
        </tr>
        <tr>
            <td width="50%" style="border: 1px solid #dbe4f0;"><strong>Ataque medio:</strong> ' . h(number_format((float) ($averageStats['attack'] ?? 0), 2, '.', ',')) . '</td>
            <td width="50%" style="border: 1px solid #dbe4f0;"><strong>Ataque especial medio:</strong> ' . h(number_format((float) ($averageStats['special-attack'] ?? ($averageStats['special_attack'] ?? 0)), 2, '.', ',')) . '</td>
        </tr>
    </table>
';

$chartRows = [];
$currentCells = [];
$chartTitles = [
    'stats' => 'Promedio de estadisticas',
    'types' => 'Distribucion por tipo',
    'power' => 'Top de poder base',
    'radar' => 'Comparativa radar',
];

foreach ($chartTitles as $key => $title) {
    if (!empty($charts[$key])) {
        $currentCells[] = '
            <td width="50%" style="padding: 8px; vertical-align: top;">
                <div style="font-size: 11pt; font-weight: bold; margin-bottom: 6px;">' . h($title) . '</div>
                <img src="' . h($charts[$key]) . '" style="width: 100%; border: 1px solid #dbe4f0; border-radius: 10px;">
            </td>
        ';

        if (count($currentCells) === 2) {
            $chartRows[] = '<tr>' . implode('', $currentCells) . '</tr>';
            $currentCells = [];
        }
    }
}

if (!empty($currentCells)) {
    while (count($currentCells) < 2) {
        $currentCells[] = '<td width="50%" style="padding: 8px; vertical-align: top;"></td>';
    }

    $chartRows[] = '<tr>' . implode('', $currentCells) . '</tr>';
}

if (empty($chartRows)) {
    $chartRows[] = '<tr><td style="padding: 8px; color: #64748b;">No se recibieron imagenes de graficas.</td></tr>';
}

$rows = '';
foreach ($pokemon as $row) {
    $rows .= '
        <tr>
            <td>' . h((string) ($row['id'] ?? '')) . '</td>
            <td>' . h((string) ($row['display_name'] ?? $row['name'] ?? '')) . '</td>
            <td>' . h(implode(', ', array_map('humanizeValue', (array) ($row['types'] ?? [])))) . '</td>
            <td>' . h((string) ($row['role'] ?? '')) . '</td>
            <td>' . h((string) ($row['power_score'] ?? '')) . '</td>
            <td>' . h((string) ($row['stats']['hp'] ?? '')) . '</td>
            <td>' . h((string) ($row['stats']['attack'] ?? '')) . '</td>
            <td>' . h((string) ($row['stats']['defense'] ?? '')) . '</td>
            <td>' . h((string) ($row['stats']['speed'] ?? '')) . '</td>
        </tr>
    ';
}

$html = '
    <style>
        body { font-family: sans-serif; color: #0f172a; font-size: 10pt; }
        h2, h3, h4 { margin: 0; }
        .section { margin-top: 14px; }
        .section-title { font-size: 14pt; font-weight: bold; color: #0f172a; margin-bottom: 6px; }
        .section-subtitle { font-size: 9pt; color: #64748b; margin-bottom: 8px; }
        .kpi-label { font-size: 8pt; color: #64748b; text-transform: uppercase; letter-spacing: 0.08em; }
        .kpi-value { font-size: 13pt; font-weight: bold; color: #0f172a; margin-top: 4px; }
        .info-box { border: 1px solid #dbe4f0; border-radius: 10px; padding: 10px 12px; background: #f8fbff; }
        .ai-box { border: 1px solid #cfe3ff; border-radius: 10px; background: #f7fbff; padding: 10px 12px; }
        table.data-table { width: 100%; border-collapse: collapse; }
        table.data-table th { background: #0f172a; color: #ffffff; padding: 7px; font-size: 9pt; }
        table.data-table td { border: 1px solid #dbe4f0; padding: 6px; font-size: 9pt; }
        table.data-table tr:nth-child(even) td { background: #f8fbff; }
    </style>

    <div class="section">
        <div class="section-title">Resumen ejecutivo</div>
        <div class="section-subtitle">Fuente: PokeAPI · tipo filtrado: ' . h(humanizeValue((string) ($payload['type'] ?? 'all'))) . '</div>
        ' . $summaryCards . '
        <div style="height: 8px;"></div>
        ' . $averageTable . '
    </div>

    <div class="section">
        <div class="section-title">Perfil seleccionado</div>
        <div class="section-subtitle">' . h((string) ($selected['display_name'] ?? '-')) . ' · tipo(s): ' . h($selectedTypes) . ' · habilidades: ' . h($selectedAbilities) . '</div>
        <div class="info-box">
            <strong>Rol IA:</strong> ' . h((string) ($selected['role'] ?? '-')) . '<br>
            <strong>Poder base:</strong> ' . h((string) ($selected['power_score'] ?? 0)) . '<br>
            <strong>Mejor estadistica:</strong> ' . h((string) ($selected['best_stat']['label'] ?? '-')) . ' (' . h((string) ($selected['best_stat']['value'] ?? 0)) . ')
        </div>
    </div>

    <div class="section">
        <div class="section-title">Graficas exportadas</div>
        <table width="100%" cellpadding="0" cellspacing="0">
            ' . implode('', $chartRows) . '
        </table>
    </div>

    <div class="section">
        <div class="section-title">Analisis IA</div>
        <div class="ai-box">' . $aiText . '</div>
    </div>

    <div class="section">
        <div class="section-title">Tabla de datos</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Tipos</th>
                    <th>Rol</th>
                    <th>Poder</th>
                    <th>HP</th>
                    <th>Atk</th>
                    <th>Def</th>
                    <th>Vel</th>
                </tr>
            </thead>
            <tbody>' . $rows . '</tbody>
        </table>
    </div>
';

$mpdf = new \Mpdf\Mpdf([
    'format' => 'A4',
    'orientation' => 'P',
    'margin_left' => 12,
    'margin_right' => 12,
    'margin_top' => 40,
    'margin_bottom' => 16,
]);

$mpdf->SetHTMLHeader($header);
$mpdf->SetHTMLFooter($footer);
$mpdf->WriteHTML($html);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="pokebola-gerencial.pdf"');

echo $mpdf->Output('', 'S');
exit;

function flattenAi(array $ai): string
{
    $lines = [];

    if (!empty($ai['title'])) {
        $lines[] = '<strong>' . h((string) $ai['title']) . '</strong>';
    }

    foreach ((array) ($ai['lines'] ?? []) as $line) {
        $lines[] = h(strip_tags((string) $line));
    }

    return '<p style="margin: 0; line-height: 1.6;">' . implode('<br>', $lines) . '</p>';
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

function humanizeValue(string $value): string
{
    return ucwords(str_replace(['-', '_'], ' ', strtolower(trim($value))));
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
