<?php
if ($_GET['test'] ?? false) {
    $ch = curl_init('https://ia.ricardorm.es/api/tags');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    echo json_encode(['resultado' => $res ? 'OK' : 'FALLO', 'error_curl' => $err]);
    exit;
}

header('Content-Type: application/x-ndjson; charset=utf-8');
header('X-Accel-Buffering: no');
header('Cache-Control: no-cache');
set_time_limit(180);

$input = file_get_contents('php://input');
if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Payload vacío']);
    exit;
}

if (ob_get_level()) ob_end_clean();

$received = false;
$ch = curl_init('https://ia.ricardorm.es/api/generate');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $input,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT        => 220,
    CURLOPT_WRITEFUNCTION  => function ($_, $data) use (&$received) {
        $received = true;
        echo $data;
        if (ob_get_level()) ob_flush();
        flush();
        return strlen($data);
    },
]);
curl_exec($ch);

if (!$received) {
    http_response_code(503);
    echo json_encode(['error' => 'Ollama no disponible']);
}
