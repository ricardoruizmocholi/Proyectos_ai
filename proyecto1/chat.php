<?php
header('Content-Type: application/json; charset=utf-8');
set_time_limit(180);

$input   = json_decode(file_get_contents('php://input'), true);
$mensaje = trim($input['mensaje'] ?? '');
$hist    = $input['historial'] ?? [];

if ($mensaje === '') {
    echo json_encode(['error' => 'Mensaje vacío']);
    exit;
}

// Construir array de mensajes para /api/chat
$messages = [];
foreach ($hist as $h) {
    if (isset($h['role'], $h['content'])) {
        $messages[] = ['role' => $h['role'], 'content' => $h['content']];
    }
}
$messages[] = ['role' => 'user', 'content' => $mensaje];

$payload = json_encode([
    'model'    => 'asistente-fichajes:latest',
    'messages' => $messages,
    'stream'   => false
]);

$ch = curl_init('http://192.168.0.19:11434/api/chat');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT        => 180,
]);

$raw   = curl_exec($ch);
$errno = curl_errno($ch);
$err   = curl_error($ch);

if ($errno) {
    echo json_encode([
        'error' => 'No se pudo conectar con Ollama en 192.168.0.19:11434. '
                 . 'Asegúrate de que la VM está encendida y el modelo asistente-fichajes:latest está cargado. '
                 . '(cURL ' . $errno . ': ' . $err . ')'
    ]);
    exit;
}

$data = json_decode($raw, true);

if (isset($data['message']['content'])) {
    echo json_encode(['respuesta' => $data['message']['content']]);
} elseif (isset($data['error'])) {
    echo json_encode(['error' => 'Ollama devolvió un error: ' . $data['error']]);
} else {
    echo json_encode(['error' => 'Respuesta inesperada de Ollama. Verifica que el modelo asistente-fichajes:latest está disponible.']);
}
