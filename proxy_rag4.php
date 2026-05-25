<?php
header('Content-Type: application/json; charset=utf-8');
set_time_limit(120);

$input      = json_decode(file_get_contents('php://input'), true);
$wordA      = trim($input['word_a']    ?? '');
$wordB      = trim($input['word_b']    ?? '');
$wordC      = trim($input['word_c']    ?? '');
$candidatos = array_map('trim', $input['candidatos'] ?? []);
$candidatos = array_values(array_filter($candidatos, fn($v) => $v !== ''));

if (!$wordA || !$wordB || !$wordC) {
    http_response_code(400);
    echo json_encode(['error' => 'Los tres términos de la analogía son obligatorios']);
    exit;
}
if (count($candidatos) < 2 || count($candidatos) > 6) {
    http_response_code(400);
    echo json_encode(['error' => 'Se necesitan entre 2 y 6 candidatos']);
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

// Embeddings for A, B, C
$embA = getEmbedding($wordA);
$embB = getEmbedding($wordB);
$embC = getEmbedding($wordC);

if ($embA === null || $embB === null || $embC === null) {
    http_response_code(503);
    echo json_encode(['error' => 'Ollama no disponible']);
    exit;
}

// target = emb_A − emb_B + emb_C  (classic word2vec analogy arithmetic)
$len    = min(count($embA), count($embB), count($embC));
$target = [];
for ($i = 0; $i < $len; $i++) {
    $target[] = $embA[$i] - $embB[$i] + $embC[$i];
}

// Score each candidate against the target vector
$results = [];
foreach ($candidatos as $cand) {
    $emb = getEmbedding($cand);
    if ($emb === null) {
        http_response_code(503);
        echo json_encode(['error' => 'Ollama no disponible']);
        exit;
    }
    $results[] = ['palabra' => $cand, 'score' => round(max(0.0, cosineSimilarity($target, $emb)), 4)];
}

usort($results, fn($a, $b) => $b['score'] <=> $a['score']);
foreach ($results as $i => &$r) { $r['rank'] = $i + 1; }

echo json_encode([
    'formula'    => ['a' => $wordA, 'b' => $wordB, 'c' => $wordC],
    'ganador'    => $results[0]['palabra'] ?? '',
    'candidatos' => $results,
]);
