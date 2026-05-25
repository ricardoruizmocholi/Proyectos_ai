<?php
header('Content-Type: application/json; charset=utf-8');
set_time_limit(180);

$input = json_decode(file_get_contents('php://input'), true);
$query = trim($input['query'] ?? '');

if ($query === '') {
    echo json_encode(['error' => 'Consulta vacía']);
    exit;
}

// ── 1. Health check rápido (3s timeout) para dar errores precisos ─────────────
$hch = curl_init('http://127.0.0.1:5001/health');
curl_setopt_array($hch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_TIMEOUT        => 4,
]);
$hraw   = curl_exec($hch);
$herrno = curl_errno($hch);

if ($herrno) {
    echo json_encode([
        'error' => '⚠️ El servidor RAG Python no está activo en localhost:5001. '
                 . 'Ejecuta proyecto3/start_server.bat en una terminal separada y espera '
                 . 'a que aparezca "Servidor HTTP listo".'
    ]);
    exit;
}

$health = json_decode($hraw, true);

if (isset($health['status'])) {
    if ($health['status'] === 'loading') {
        echo json_encode([
            'error' => '⏳ El servidor RAG está indexando los documentos por primera vez '
                     . '(generando embeddings con Ollama). '
                     . 'Espera 1-3 minutos y vuelve a intentarlo. '
                     . 'Puedes ver el progreso en la terminal del start_server.bat.'
        ]);
        exit;
    }
    if ($health['status'] === 'error') {
        echo json_encode([
            'error' => '❌ Error en el servidor RAG: ' . ($health['detail'] ?? 'sin detalles')
        ]);
        exit;
    }
}

// ── 2. Consulta RAG real ───────────────────────────────────────────────────────
$payload = json_encode(['query' => $query, 'n_results' => 3]);

$ch = curl_init('http://127.0.0.1:5001/query');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT        => 180,
]);

$raw   = curl_exec($ch);
$errno = curl_errno($ch);
$err   = curl_error($ch);

if ($errno) {
    echo json_encode([
        'error' => 'Error al consultar el servidor RAG (cURL ' . $errno . ': ' . $err . ')'
    ]);
    exit;
}

// Reenviar la respuesta JSON de Python directamente al frontend
echo $raw;
