<?php
header('Content-Type: application/json; charset=utf-8');
set_time_limit(120);

$input = json_decode(file_get_contents('php://input'), true);
$parA  = array_values($input['par_a'] ?? []);
$parB  = array_values($input['par_b'] ?? []);

if (count($parA) !== 2 || count($parB) !== 2) {
    http_response_code(400);
    echo json_encode(['error' => 'Se requieren par_a y par_b con 2 palabras cada uno']);
    exit;
}

function getEmbedding(string $word): ?array
{
    $payload = json_encode(['model' => 'nomic-embed-text', 'prompt' => $word]);
    $ch = curl_init('https://ia.ricardorm.es/api/embeddings');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 30,
    ]);
    $raw   = curl_exec($ch);
    $errno = curl_errno($ch);
    curl_close($ch);

    if ($errno || !$raw) return null;
    $data = json_decode($raw, true);
    return $data['embedding'] ?? null;
}

function cosineSimilarity(array $a, array $b): float
{
    $dot = $normA = $normB = 0.0;
    $len = min(count($a), count($b));
    for ($i = 0; $i < $len; $i++) {
        $dot   += $a[$i] * $b[$i];
        $normA += $a[$i] * $a[$i];
        $normB += $b[$i] * $b[$i];
    }
    if ($normA == 0.0 || $normB == 0.0) return 0.0;
    return $dot / (sqrt($normA) * sqrt($normB));
}

$words = array_merge($parA, $parB);
$vecs  = [];
foreach ($words as $word) {
    $emb = getEmbedding(trim($word));
    if ($emb === null) {
        http_response_code(503);
        echo json_encode(['error' => 'Ollama no disponible']);
        exit;
    }
    $vecs[] = $emb;
}

$scoreA = max(0.0, cosineSimilarity($vecs[0], $vecs[1]));
$scoreB = max(0.0, cosineSimilarity($vecs[2], $vecs[3]));

$ganador    = $scoreA >= $scoreB ? 'par_a' : 'par_b';
$diferencia = abs($scoreA - $scoreB);

echo json_encode([
    'par_a'      => ['score' => round($scoreA, 4), 'palabras' => $parA],
    'par_b'      => ['score' => round($scoreB, 4), 'palabras' => $parB],
    'ganador'    => $ganador,
    'diferencia' => round($diferencia, 4),
]);
