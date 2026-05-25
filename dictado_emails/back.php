<?php
set_time_limit(0);
// Recogemos los datos enviados desde JavaScript
$mensaje = $_GET['mensaje'] ?? '';
$tipoFormato = $_GET['tipo'] ?? 'formal';

// Configuración de la máquina virtual[cite: 9]
$ip_ollama = "192.168.0.19"; 
$puerto = "11434";
$url_api = "http://" . $ip_ollama . ":" . $puerto . "/api/generate";

// Lógica de Prompts ultra precisos
$promptSistema = "";

switch ($tipoFormato) {
    case 'formal':
        $promptSistema = "Eres un asistente ejecutivo experto en redacción corporativa. Tu tarea es recibir el siguiente borrador y formatearlo como un correo electrónico altamente profesional y estructurado. 
Reglas: 
- Añade un asunto conciso (Subject:).
- Usa un saludo formal y una despedida corporativa.
- Separa las ideas en párrafos claros y ordenados. 
- Corrige estrictamente la gramática y ortografía.
- Mantén toda la información y la intención del texto original.
Texto a formatear:\n\n";
        break;

    case 'informal':
        $promptSistema = "Eres un asistente de redacción amigable. Tu tarea es recibir el siguiente borrador y corregirlo para que suene como un mensaje de texto informal, cercano y natural (ideal para WhatsApp o correos internos de equipo). 
Reglas:
- Corrige errores gramaticales y de puntuación.
- Que no suene robótico ni excesivamente formal.
- Mantén el vocabulario y las intenciones del usuario original.
Texto a formatear:\n\n";
        break;

    case 'linkedin':
        $promptSistema = "Eres un experto en marca personal y copywriting en LinkedIn. Tu tarea es convertir este borrador en un post perfecto para LinkedIn.
Reglas:
- Inicia con una frase 'gancho' atractiva.
- Divide el texto en párrafos cortos (1 o 2 frases máximo) para facilitar la lectura en móvil.
- Mantén un tono profesional, inspirador y de liderazgo.
- Termina con una llamada a la acción (pregunta al lector) y añade 3 o 4 hashtags relevantes al final.
Texto a formatear:\n\n";
        break;

    case 'twitter':
        $promptSistema = "Eres un experto Community Manager. Tu tarea es convertir este borrador en una publicación ideal para Twitter (X).
Reglas:
- Resume y condensa la idea para que sea directa y contundente.
- Si el texto es largo, estructúralo como un hilo (usando [1/x], [2/x], etc.).
- Si es corto, mantenlo por debajo de 280 caracteres.
- Usa frases de impacto y añade 2 o 3 hashtags estratégicos al final.
Texto a formatear:\n\n";
        break;

    default:
        $promptSistema = "Formatea correctamente el siguiente texto, aplicando reglas de ortografía y gramática:\n\n";
        break;
}

// Inicializar la conexión cURL hacia Llama 3.2[cite: 9]
$ch = curl_init($url_api);

$payload = json_encode([
    "model" => "llama3.2",
    "prompt" => $promptSistema . $mensaje,
    "stream" => false
]);

curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));

// 2. Tiempos de espera extendidos para evitar el error 404/500[cite: 9]
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10); // 10 seg para conectar
curl_setopt($ch, CURLOPT_TIMEOUT, 300);       // 300 seg (5 min) para esperar respuesta

$respuesta_cruda = curl_exec($ch);

if(curl_errno($ch)) {
    echo "Error: El servidor de IA no respondió a tiempo. (cURL error: " . curl_error($ch) . ")";
} else {
    $json = json_decode($respuesta_cruda, true);
    if(isset($json["response"])) {
        echo $json["response"];
    } else {
        echo "La IA no pudo procesar el texto. Verifica que Llama 3.2 esté activo.";
    }
}

curl_close($ch);
?>