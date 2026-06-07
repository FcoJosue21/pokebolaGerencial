<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

date_default_timezone_set('America/El_Salvador');

try {
    $allowedTypes = [
        'normal',
        'fire',
        'water',
        'grass',
        'electric',
        'ice',
        'fighting',
        'poison',
        'ground',
        'flying',
        'psychic',
        'bug',
        'rock',
        'ghost',
        'dragon',
        'dark',
        'steel',
        'fairy',
    ];

    $limit = filter_input(INPUT_GET, 'limit', FILTER_VALIDATE_INT, [
        'options' => [
            'default' => 18,
            'min_range' => 6,
            'max_range' => 30,
        ],
    ]);

    $type = strtolower(trim((string) ($_GET['type'] ?? 'all')));

    if ($type !== 'all' && !in_array($type, $allowedTypes, true)) {
        respondError(400, 'El tipo solicitado no es valido.');
    }

    $cacheDir = __DIR__ . '/../cache';
    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0775, true);
    }

    $cacheKey = md5($type . '|' . $limit);
    $cacheFile = $cacheDir . '/pokedex_' . $cacheKey . '.json';
    $cacheTtl = 1800;

    if (is_file($cacheFile) && (time() - filemtime($cacheFile) < $cacheTtl)) {
        readCache($cacheFile);
    }

    $sourceLimit = max($limit, 24);
    $listUrl = $type === 'all'
        ? 'https://pokeapi.co/api/v2/pokemon?limit=' . $sourceLimit . '&offset=0'
        : 'https://pokeapi.co/api/v2/type/' . rawurlencode($type);

    $list = httpJson($listUrl);
    $items = $type === 'all'
        ? ($list['results'] ?? [])
        : array_map(static function (array $entry): array {
            return $entry['pokemon'] ?? [];
        }, $list['pokemon'] ?? []);

    if (empty($items)) {
        respondError(502, 'PokeAPI no devolvio resultados.');
    }

    $items = array_slice($items, 0, $sourceLimit);
    $pokemon = fetchPokemonDetails($items);
    $pokemon = array_values(array_filter($pokemon));
    $pokemon = array_slice($pokemon, 0, $limit);

    if (empty($pokemon)) {
        respondError(502, 'No se pudieron obtener detalles de los Pokémon.');
    }

    $summary = buildSummary($pokemon);

    $response = [
        'source' => 'pokeapi',
        'generated_at' => date(DATE_ATOM),
        'limit' => $limit,
        'type' => $type,
        'pokemon' => $pokemon,
        'summary' => $summary,
        'available_types' => $allowedTypes,
    ];

    file_put_contents($cacheFile, json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));

    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
} catch (Throwable $exception) {
    $fallback = getLatestCache($cacheDir ?? null);

    if ($fallback !== null) {
        $fallback['cached'] = true;
        echo json_encode($fallback, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    respondError(500, $exception->getMessage());
}

function readCache(string $cacheFile): void
{
    $cached = file_get_contents($cacheFile);

    if ($cached !== false) {
        echo $cached;
        exit;
    }
}

function getLatestCache(?string $cacheDir): ?array
{
    if (!$cacheDir || !is_dir($cacheDir)) {
        return null;
    }

    $files = glob($cacheDir . '/pokedex_*.json');

    if (!$files) {
        return null;
    }

    usort($files, static function (string $left, string $right): int {
        return filemtime($right) <=> filemtime($left);
    });

    foreach ($files as $file) {
        $content = file_get_contents($file);

        if ($content === false) {
            continue;
        }

        $decoded = json_decode($content, true);

        if (is_array($decoded)) {
            return $decoded;
        }
    }

    return null;
}

function httpJson(string $url): array
{
    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_PROXY => '',
        CURLOPT_NOPROXY => '*',
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'User-Agent: Codex-PokeDashboard/1.0',
        ],
    ]);

    $body = curl_exec($ch);

    if ($body === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Error consultando PokeAPI: ' . $error);
    }

    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($status >= 400) {
        throw new RuntimeException('PokeAPI respondio con el estado ' . $status . '.');
    }

    $decoded = json_decode($body, true);

    if (!is_array($decoded)) {
        throw new RuntimeException('La respuesta de PokeAPI no es valida.');
    }

    return $decoded;
}

function fetchPokemonDetails(array $items): array
{
    $multi = curl_multi_init();
    $handles = [];

    foreach ($items as $index => $item) {
        $url = (string) ($item['url'] ?? '');

        if ($url === '') {
            continue;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_PROXY => '',
            CURLOPT_NOPROXY => '*',
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'User-Agent: Codex-PokeDashboard/1.0',
            ],
        ]);

        curl_multi_add_handle($multi, $ch);
        $handles[$index] = $ch;
    }

    $active = null;

    do {
        $status = curl_multi_exec($multi, $active);

        if ($active) {
            $select = curl_multi_select($multi, 1.0);

            if ($select === -1) {
                usleep(10000);
            }
        }
    } while ($active && $status === CURLM_OK);

    $results = [];

    foreach ($handles as $index => $handle) {
        $body = curl_multi_getcontent($handle);
        $statusCode = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);

        if ($statusCode < 400 && $body !== false && $body !== '') {
            $decoded = json_decode($body, true);

            if (is_array($decoded)) {
                $results[$index] = normalizePokemon($decoded);
            }
        }

        curl_multi_remove_handle($multi, $handle);
        curl_close($handle);
    }

    curl_multi_close($multi);
    ksort($results);

    return array_values($results);
}

function normalizePokemon(array $data): array
{
    $stats = [
        'hp' => 0,
        'attack' => 0,
        'defense' => 0,
        'special-attack' => 0,
        'special-defense' => 0,
        'speed' => 0,
        'special_attack' => 0,
        'special_defense' => 0,
    ];

    foreach ($data['stats'] ?? [] as $entry) {
        $statName = (string) ($entry['stat']['name'] ?? '');
        $value = (int) ($entry['base_stat'] ?? 0);

        if (array_key_exists($statName, $stats)) {
            $stats[$statName] = $value;
        }

        if ($statName === 'special-attack') {
            $stats['special_attack'] = $value;
        }

        if ($statName === 'special-defense') {
            $stats['special_defense'] = $value;
        }
    }

    $power = array_sum([
        $stats['hp'],
        $stats['attack'],
        $stats['defense'],
        $stats['special-attack'],
        $stats['special-defense'],
        $stats['speed'],
    ]);

    $bestStatKey = getBestStatKey($stats);
    $types = array_map(static function (array $entry): string {
        return (string) ($entry['type']['name'] ?? '');
    }, $data['types'] ?? []);
    $abilities = array_map(static function (array $entry): string {
        return humanize((string) ($entry['ability']['name'] ?? ''));
    }, $data['abilities'] ?? []);
    $displayName = humanize((string) ($data['name'] ?? ''));
    $bestStatLabel = getStatLabel($bestStatKey);

    return [
        'id' => (int) ($data['id'] ?? 0),
        'name' => (string) ($data['name'] ?? ''),
        'display_name' => $displayName,
        'image' => (string) (
            $data['sprites']['other']['official-artwork']['front_default']
            ?? $data['sprites']['other']['home']['front_default']
            ?? $data['sprites']['front_default']
            ?? ''
        ),
        'types' => $types,
        'abilities' => $abilities,
        'stats' => $stats,
        'best_stat' => [
            'name' => $bestStatKey,
            'label' => $bestStatLabel,
            'value' => (int) ($stats[$bestStatKey] ?? 0),
        ],
        'power_score' => $power,
        'role' => classifyPokemon($stats),
        'height' => (int) ($data['height'] ?? 0),
        'weight' => (int) ($data['weight'] ?? 0),
        'base_experience' => (int) ($data['base_experience'] ?? 0),
    ];
}

function buildSummary(array $pokemon): array
{
    $count = count($pokemon);
    $statKeys = ['hp', 'attack', 'defense', 'special-attack', 'special-defense', 'speed'];
    $averageStats = array_fill_keys($statKeys, 0);
    $averageStats['special_attack'] = 0;
    $averageStats['special_defense'] = 0;
    $typeCounts = [];
    $powerTotal = 0;

    foreach ($pokemon as $item) {
        $powerTotal += (int) ($item['power_score'] ?? 0);

        foreach ($statKeys as $key) {
            $averageStats[$key] += (int) ($item['stats'][$key] ?? 0);
        }

        $averageStats['special_attack'] += (int) ($item['stats']['special_attack'] ?? 0);
        $averageStats['special_defense'] += (int) ($item['stats']['special_defense'] ?? 0);

        foreach ($item['types'] ?? [] as $type) {
            $typeCounts[$type] = ($typeCounts[$type] ?? 0) + 1;
        }
    }

    foreach ($averageStats as $key => $value) {
        $averageStats[$key] = round($value / max($count, 1), 2);
    }

    arsort($typeCounts);

    $sortedByPower = $pokemon;
    usort($sortedByPower, static function (array $left, array $right): int {
        return ($right['power_score'] ?? 0) <=> ($left['power_score'] ?? 0);
    });

    $sortedBySpeed = $pokemon;
    usort($sortedBySpeed, static function (array $left, array $right): int {
        return ($right['stats']['speed'] ?? 0) <=> ($left['stats']['speed'] ?? 0);
    });

    $strongest = $sortedByPower[0] ?? null;
    $fastest = $sortedBySpeed[0] ?? null;

    $powerRanking = array_slice(array_map(static function (array $item): array {
        return [
            'id' => $item['id'] ?? 0,
            'name' => $item['name'] ?? '',
            'display_name' => $item['display_name'] ?? humanize((string) ($item['name'] ?? '')),
            'power_score' => $item['power_score'] ?? 0,
            'role' => $item['role'] ?? '',
        ];
    }, $sortedByPower), 0, 10);

    return [
        'total' => $count,
        'dominant_type' => $typeCounts ? array_key_first($typeCounts) : '-',
        'dominant_type_count' => $typeCounts ? (int) current($typeCounts) : 0,
        'strongest' => $strongest ? [
            'id' => $strongest['id'] ?? 0,
            'name' => $strongest['name'] ?? '',
            'display_name' => $strongest['display_name'] ?? '',
            'power_score' => $strongest['power_score'] ?? 0,
            'role' => $strongest['role'] ?? '',
        ] : null,
        'fastest' => $fastest ? [
            'id' => $fastest['id'] ?? 0,
            'name' => $fastest['name'] ?? '',
            'display_name' => $fastest['display_name'] ?? '',
            'speed' => $fastest['stats']['speed'] ?? 0,
            'role' => $fastest['role'] ?? '',
        ] : null,
        'avg_power' => round($powerTotal / max($count, 1), 2),
        'average_stats' => $averageStats,
        'type_counts' => $typeCounts,
        'power_ranking' => $powerRanking,
    ];
}

function classifyPokemon(array $stats): string
{
    $hp = (int) ($stats['hp'] ?? 0);
    $attack = (int) ($stats['attack'] ?? 0);
    $defense = (int) ($stats['defense'] ?? 0);
    $specialAttack = (int) ($stats['special-attack'] ?? ($stats['special_attack'] ?? 0));
    $specialDefense = (int) ($stats['special-defense'] ?? ($stats['special_defense'] ?? 0));
    $speed = (int) ($stats['speed'] ?? 0);
    $bulk = ($hp * 2) + $defense + $specialDefense;
    $offense = max($attack, $specialAttack);

    if ($speed >= 100 && $offense >= 100) {
        return 'Velocidad ofensiva';
    }

    if ($bulk >= 320) {
        return 'Tanque';
    }

    if ($specialAttack >= $attack + 20 && $specialAttack >= 90) {
        return 'Especialista';
    }

    if ($attack >= $specialAttack + 20 && $attack >= 90) {
        return 'Atacante fisico';
    }

    if ($speed >= 90) {
        return 'Rapido';
    }

    return 'Balanceado';
}

function getBestStatKey(array $stats): string
{
    $keys = ['hp', 'attack', 'defense', 'special-attack', 'special-defense', 'speed'];
    $bestKey = 'hp';
    $bestValue = -1;

    foreach ($keys as $key) {
        $value = (int) ($stats[$key] ?? 0);

        if ($value > $bestValue) {
            $bestValue = $value;
            $bestKey = $key;
        }
    }

    return $bestKey;
}

function getStatLabel(string $key): string
{
    $labels = [
        'hp' => 'HP',
        'attack' => 'Ataque',
        'defense' => 'Defensa',
        'special-attack' => 'At. Esp.',
        'special_attack' => 'At. Esp.',
        'special-defense' => 'Def. Esp.',
        'special_defense' => 'Def. Esp.',
        'speed' => 'Velocidad',
    ];

    return $labels[$key] ?? humanize($key);
}

function humanize(string $value): string
{
    $value = str_replace(['-', '_'], ' ', strtolower(trim($value)));
    return ucwords($value);
}

function respondError(int $status, string $message): void
{
    http_response_code($status);
    echo json_encode([
        'error' => [
            'message' => $message,
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
