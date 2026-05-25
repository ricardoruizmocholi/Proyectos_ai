# Proyecto 2 — Corrector IA con Dictado de Voz

## 1. Introducción

Este proyecto implementa un **formateador inteligente de textos** que combina dos tecnologías: el reconocimiento de voz del navegador (**Web Speech API**) y un modelo de lenguaje grande para transformar borradores dictados o escritos en textos con formato profesional. El usuario puede dictar un mensaje de forma oral o escribirlo manualmente, seleccionar el tipo de salida deseado (correo formal, mensaje informal, post de LinkedIn o hilo de Twitter) y obtener el resultado procesado por IA en tiempo real.

El caso de uso principal es el de un profesional que necesita redactar comunicaciones rápidas pero cuidadas sin perder tiempo en la edición manual del estilo y el formato.

---

## 2. Desarrollo técnico

### Tecnologías utilizadas

| Capa | Tecnología | Función |
|------|-----------|---------|
| Frontend | HTML5 + CSS3 + JavaScript (ES2022) | Interfaz de dos columnas con glassmorphism |
| Voz | Web Speech API (`SpeechRecognition`) | Dictado de voz continuo en español |
| Backend | PHP 8+ con extensión cURL | Proxy streaming hacia Ollama |
| Motor IA | Ollama (`/api/generate`) | Servidor LLM en `192.168.0.19:11434` |
| Modelo | `llama3.2` | Modelo de propósito general para reformateo de texto |

### Arquitectura del flujo

```
Micrófono del usuario
    │
    │  SpeechRecognition API  (es-ES, continuous: true)
    ▼
JavaScript  (textoAcumulado + textoProvisional)
    │
    │  fetch() POST JSON → streaming ReadableStream
    ▼
proxy_corrector.php  (PHP + cURL WRITEFUNCTION)
    │
    │  HTTP POST  /api/generate  stream:true  prompt=<sistema>+<borrador>
    ▼
Ollama VM  (192.168.0.19:11434)
    │
    │  NDJSON  {"response": "tok"}
    ▼
JavaScript  →  div#resultado (texto acumulado en tiempo real)
```

### Funcionamiento paso a paso

1. El usuario activa el dictado pulsando **Iniciar dictado**. El botón instancia un objeto `SpeechRecognition` con `continuous: true` e `interimResults: true`.
2. El evento `onresult` recibe dos tipos de fragmentos:
   - **Final** (`isFinal: true`): texto confirmado que se añade a `textoAcumulado`.
   - **Provisional**: lo que se está diciendo en ese momento, mostrado en tiempo real en el textarea.
3. Si el navegador detiene el reconocimiento automáticamente (comportamiento habitual), el evento `onend` comprueba si `grabando` sigue siendo `true` y reinicia el reconocimiento, logrando un **dictado prácticamente ilimitado**.
4. Al pulsar **Procesar con IA**, JavaScript envía el texto junto con el prompt de sistema correspondiente al tipo de formato seleccionado (`formal`, `informal`, `linkedin`, `twitter`) al backend PHP.
5. `proxy_corrector.php` actúa como proxy transparente con streaming, retransmitiendo cada token de Ollama al navegador en cuanto llega.
6. El resultado aparece en la columna derecha en tiempo real.

### Prompts de sistema por formato

Cada tipo de formato incluye un prompt de sistema detallado con reglas explícitas:

```javascript
const prompts = {
  formal: `Eres un asistente ejecutivo experto en redacción corporativa. 
Añade un asunto conciso (Subject:). Usa saludo formal y despedida corporativa...`,
  linkedin: `Eres un experto en copywriting en LinkedIn.
Inicia con una frase 'gancho' atractiva. Párrafos cortos. Termina con hashtags...`,
  twitter: `Convierte el borrador en un hilo de Twitter.
Usa [1/x], [2/x]... Si es corto, bajo 280 caracteres. 2-3 hashtags...`
};
```

### Errores comunes y cómo evitarlos

- **Navegador no compatible**: Safari en iOS no soporta `SpeechRecognition`. El código detecta la ausencia de la API y deshabilita el botón de micrófono con un mensaje informativo.
- **Micro se detiene solo**: Chrome interrumpe el reconocimiento tras silencio prolongado. Se soluciona con el reinicio automático en `onend`.
- **Buffering de Apache**: Si el proxy no usa `flush()` explícito, el usuario recibe toda la respuesta de golpe al final. Es obligatorio usar `ob_end_clean()` antes del `curl_exec()` y `flush()` en el `WRITEFUNCTION`.

---

## 3. Aplicación práctica

El backend `back.php` construye el prompt concatenando el texto del sistema con el borrador recibido y lo envía a Ollama:

```php
$promptSistema = "Eres un asistente ejecutivo experto en redacción corporativa...
Texto a formatear:\n\n";

$payload = json_encode([
    "model"  => "llama3.2",
    "prompt" => $promptSistema . $mensaje,
    "stream" => false
]);

$ch = curl_init("http://192.168.0.19:11434/api/generate");
// ... configuración cURL con timeout extendido a 300s
```

El resultado se puede copiar al portapapeles con el botón **Copiar mensaje**, que usa `navigator.clipboard.writeText()` y muestra confirmación visual durante 2 segundos.

---

## 4. Conclusión

Este proyecto combina la **Web Speech API** del navegador con la potencia de un LLM local para crear una herramienta de productividad práctica. La clave del sistema está en el diseño de **prompts de sistema específicos** para cada formato, que guían al modelo a producir salidas estructuradas y consistentes. 

Este patrón de "prompt engineering por caso de uso" enlaza directamente con el concepto de **RAG** (Proyecto 3), donde el contexto que se inyecta en el prompt no viene de una plantilla fija sino de una búsqueda semántica sobre una base de conocimiento.
