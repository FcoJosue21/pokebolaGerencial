<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ob_start();

header('Content-Type: application/json; charset=utf-8');

date_default_timezone_set('America/El_Salvador');

const OPENROUTER_MODEL = 'meta-llama/llama-3-8b-instruct';
const DEFAULT_OPENROUTER_API_KEY = '';

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        respondError(405, 'Este endpoint solo acepta solicitudes POST.');
    }

    $payload = json_decode((string) file_get_contents('php://input'), true);

    if (!is_array($payload)) {
        respondError(400, 'El cuerpo de la solicitud no es valido.');
    }

    $pokemon = isset($payload['pokemon']) && is_array($payload['pokemon'])
        ? array_slice(array_values(array_filter($payload['pokemon'], 'is_array')), 0, 30)
        : [];
    $summary = isset($payload['summary']) && is_array($payload['summary']) ? $payload['summary'] : [];
    $filter = isset($payload['filter']) && is_array($payload['filter']) ? $payload['filter'] : [];
    $selected = isset($payload['selected_pokemon']) && is_array($payload['selected_pokemon'])
        ? $payload['selected_pokemon']
        : findPokemonByName($pokemon, (string) ($payload['selected_name'] ?? ''));

    if (empty($pokemon)) {
        respondError(400, 'No hay datos de Pokemon para analizar.');
    }

    $question = limitText(trim((string) ($payload['question'] ?? '')), 600);
    $prompt = buildPrompt($question, $selected, $pokemon, $summary, $filter);
    $analysis = callOpenRouter($prompt);

    clearOutputBuffer();
    echo json_encode([
        'title' => 'Analisis IA real',
        'analysis' => $analysis,
        'lines' => normalizeLines($analysis),
        'model' => OPENROUTER_MODEL,
        'generated_at' => date(DATE_ATOM),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
} catch (Throwable $exception) {
    respondError(500, 'Error generando analisis IA: ' . $exception->getMessage());
}

function buildPrompt(string $question, ?array $selected, array $pokemon, array $summary, array $filter): string
{
    $selectedLine = $selected ? formatPokemonLine($selected) : 'N/D';
    $pokemonLines = implode(PHP_EOL, array_map('formatPokemonLine', $pokemon));
    $typeCounts = isset($summary['type_counts']) && is_array($summary['type_counts'])
        ? json_encode($summary['type_counts'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        : '{}';
    $averageStats = isset($summary['average_stats']) && is_array($summary['average_stats'])
        ? json_encode($summary['average_stats'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        : '{}';
    $questionText = $question !== ''
        ? $question
        : 'Genera un analisis ejecutivo automatico del lote actual.';
    $pokemonCount = count($pokemon);
    $filterType = cleanText((string) ($filter['type'] ?? 'all'));
    $filterLimit = cleanText((string) ($filter['limit'] ?? $pokemonCount));
    $filterSearch = cleanText((string) ($filter['search'] ?? ''));
    $summaryTotal = cleanText((string) ($summary['total'] ?? $pokemonCount));
    $dominantType = cleanText((string) ($summary['dominant_type'] ?? 'N/D'));
    $dominantTypeCount = cleanText((string) ($summary['dominant_type_count'] ?? 0));
    $strongestName = cleanText((string) ($summary['strongest']['display_name'] ?? 'N/D'));
    $strongestPower = cleanText((string) ($summary['strongest']['power_score'] ?? 'N/D'));
    $fastestName = cleanText((string) ($summary['fastest']['display_name'] ?? 'N/D'));
    $fastestSpeed = cleanText((string) ($summary['fastest']['speed'] ?? 'N/D'));
    $avgPower = cleanText((string) ($summary['avg_power'] ?? 'N/D'));

    return <<<PROMPT
Eres un analista profesional de datos para Pokebola Gerencial.

IMPORTANTE:
- Responde unicamente informacion relacionada con los Pokemon, sus estadisticas, roles, tendencias del lote y recomendaciones de seleccion.
- No inventes informacion que no este en los datos proporcionados.
- Si los datos no son suficientes, indicalo claramente.
- Usa espanol neutro, tono profesional y coherente.
- No respondas incoherencias ni temas fuera del tablero.
- No uses emojis ni lenguaje informal.
- Mantén la respuesta entre 4 y 8 lineas.
- Analiza unicamente los datos proporcionados.

PREGUNTA DEL USUARIO:
{$questionText}

FILTRO ACTUAL:
- Tipo: {$filterType}
- Limite: {$filterLimit}
- Busqueda: {$filterSearch}

RESUMEN DEL LOTE:
- Total de Pokemon: {$summaryTotal}
- Tipo dominante: {$dominantType} ({$dominantTypeCount} apariciones)
- Mas potente: {$strongestName} con poder {$strongestPower}
- Mas rapido: {$fastestName} con velocidad {$fastestSpeed}
- Promedio de poder: {$avgPower}
- Promedios de estadisticas: {$averageStats}
- Distribucion de tipos: {$typeCounts}

POKEMON SELECCIONADO:
{$selectedLine}

DATOS DEL LOTE:
{$pokemonLines}

GENERA:
1. Tendencia general del lote.
2. Pokemon con mejor rendimiento segun los datos.
3. Pronostico o lectura del proximo uso estrategico.
4. Recomendacion breve para tomar decisiones.
PROMPT;
}

function callOpenRouter(string $prompt): string
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('La extension cURL de PHP no esta disponible.');
    }

    $apiKey = trim((string) (getenv('OPENROUTER_API_KEY') ?: DEFAULT_OPENROUTER_API_KEY));

    if ($apiKey === '') {
        throw new RuntimeException('No hay clave de OpenRouter configurada.');
    }

    $body = json_encode([
        'model' => OPENROUTER_MODEL,
        'messages' => [
            [
                'role' => 'system',
                'content' => 'Responde en espanol neutro. Basa el analisis solo en los datos recibidos y mantenlo profesional.',
            ],
            [
                'role' => 'user',
                'content' => $prompt,
            ],
        ],
        'temperature' => 0.25,
        'max_tokens' => 450,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($body === false) {
        throw new RuntimeException('No se pudo preparar la solicitud para OpenRouter.');
    }

    $ch = curl_init('https://openrouter.ai/api/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_PROXY => '',
        CURLOPT_NOPROXY => '*',
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
            'Accept: application/json',
            'HTTP-Referer: http://localhost/sistema_pokebola/',
            'X-Title: Pokebola Gerencial',
        ],
    ]);

    $response = curl_exec($ch);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Error consultando OpenRouter: ' . $error);
    }

    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $decoded = json_decode((string) $response, true);

    if ($status >= 400) {
        $message = is_array($decoded)
            ? (string) ($decoded['error']['message'] ?? $decoded['message'] ?? 'OpenRouter respondio con error.')
            : 'OpenRouter respondio con el estado ' . $status . '.';
        throw new RuntimeException($message);
    }

    if (!is_array($decoded)) {
        throw new RuntimeException('La respuesta de OpenRouter no es JSON valido.');
    }

    $content = trim((string) ($decoded['choices'][0]['message']['content'] ?? ''));

    if ($content === '') {
        throw new RuntimeException('OpenRouter no devolvio contenido de analisis.');
    }

    return $content;
}

function formatPokemonLine(array $pokemon): string
{
    $stats = isset($pokemon['stats']) && is_array($pokemon['stats']) ? $pokemon['stats'] : [];
    $types = implode(', ', array_map('cleanText', (array) ($pokemon['types'] ?? []))) ?: 'N/D';
    $abilities = implode(', ', array_slice(array_map('cleanText', (array) ($pokemon['abilities'] ?? [])), 0, 5)) ?: 'N/D';
    $bestStat = isset($pokemon['best_stat']) && is_array($pokemon['best_stat']) ? $pokemon['best_stat'] : [];

    return sprintf(
        '- %s | Tipos: %s | Rol: %s | Poder: %s | HP: %s | Ataque: %s | Defensa: %s | At.Esp: %s | Def.Esp: %s | Velocidad: %s | Mejor estadistica: %s %s | Habilidades: %s',
        cleanText((string) ($pokemon['display_name'] ?? $pokemon['name'] ?? 'N/D')),
        $types,
        cleanText((string) ($pokemon['role'] ?? 'N/D')),
        cleanText((string) ($pokemon['power_score'] ?? 'N/D')),
        cleanText((string) ($stats['hp'] ?? 'N/D')),
        cleanText((string) ($stats['attack'] ?? 'N/D')),
        cleanText((string) ($stats['defense'] ?? 'N/D')),
        cleanText((string) ($stats['special-attack'] ?? ($stats['special_attack'] ?? 'N/D'))),
        cleanText((string) ($stats['special-defense'] ?? ($stats['special_defense'] ?? 'N/D'))),
        cleanText((string) ($stats['speed'] ?? 'N/D')),
        cleanText((string) ($bestStat['label'] ?? $bestStat['name'] ?? 'N/D')),
        cleanText((string) ($bestStat['value'] ?? '')),
        $abilities
    );
}

function normalizeLines(string $analysis): array
{
    $lines = preg_split('/\R+/', trim($analysis)) ?: [];
    $lines = array_values(array_filter(array_map(static function (string $line): string {
        return trim($line);
    }, $lines)));

    return array_slice($lines, 0, 10);
}

function findPokemonByName(array $pokemon, string $name): ?array
{
    $target = strtolower(trim($name));

    if ($target === '') {
        return $pokemon[0] ?? null;
    }

    foreach ($pokemon as $item) {
        if (strtolower((string) ($item['name'] ?? '')) === $target) {
            return $item;
        }
    }

    return $pokemon[0] ?? null;
}

function cleanText(string $value): string
{
    return trim(preg_replace('/\s+/', ' ', str_replace(["\r", "\n"], ' ', $value)) ?? '');
}

function limitText(string $value, int $limit): string
{
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        return mb_strlen($value, 'UTF-8') > $limit ? mb_substr($value, 0, $limit, 'UTF-8') : $value;
    }

    return strlen($value) > $limit ? substr($value, 0, $limit) : $value;
}

function respondError(int $status, string $message): void
{
    clearOutputBuffer();
    http_response_code($status);
    echo json_encode([
        'error' => [
            'message' => $message,
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function clearOutputBuffer(): void
{
    if (ob_get_level() > 0 && ob_get_length() !== false) {
        ob_clean();
    }
}
