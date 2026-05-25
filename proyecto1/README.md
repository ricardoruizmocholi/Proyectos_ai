# Proyecto 1 — Chat con IA de Fichajes

## 1. Introducción

Este proyecto implementa un **chatbot conversacional** especializado en el dominio de control de presencia y fichajes laborales. El sistema permite a los usuarios hacer preguntas en lenguaje natural sobre horarios, registros de entrada y salida, normativa laboral o cualquier duda relacionada con el sistema de fichajes, recibiendo respuestas generadas por un modelo de lenguaje grande (LLM) ejecutado localmente mediante Ollama.

El contexto de uso es el de una empresa que necesita un asistente digital accesible desde el navegador, sin depender de servicios externos de pago, capaz de responder en tiempo real con **streaming** de tokens.

---

## 2. Desarrollo técnico

### Tecnologías utilizadas

| Capa | Tecnología | Función |
|------|-----------|---------|
| Frontend | HTML5 + CSS3 + JavaScript (ES2022) | Interfaz de chat con burbujas de mensaje |
| Backend | PHP 8+ con extensión cURL | Proxy hacia Ollama con streaming NDJSON |
| Motor IA | Ollama (`/api/generate`) | Servidor LLM local en VM `192.168.0.19:11434` |
| Modelo | `asistente-fichajes:latest` | Modelo Llama fine-tuned con Modelfile personalizado |

### Arquitectura del flujo

```
Usuario (navegador)
    │
    │  fetch() POST JSON → streaming ReadableStream
    ▼
proxy_chat.php  (PHP + cURL WRITEFUNCTION)
    │
    │  HTTP POST  /api/generate  stream:true
    ▼
Ollama VM  (192.168.0.19:11434)
    │
    │  NDJSON line-by-line  {"response": "tok"}
    ▼
proxy_chat.php  (reenvío inmediato con flush())
    ▼
JavaScript  (reader.read() → textContent acumulado)
```

### Funcionamiento paso a paso

1. El usuario escribe una pregunta en el `<textarea>` y pulsa **Enviar** (o `Enter`).
2. JavaScript construye un historial de conversación y hace `fetch('proxy_chat.php', { method:'POST', body: JSON.stringify({...}), signal: abortController.signal })`.
3. `proxy_chat.php` abre una conexión cURL hacia Ollama con `CURLOPT_WRITEFUNCTION`, lo que permite reenviar cada fragmento de respuesta al navegador en cuanto llega, sin esperar a que termine la generación completa.
4. Ollama devuelve un flujo NDJSON (una línea JSON por token), por ejemplo: `{"response":"Hola","done":false}`.
5. JavaScript consume el `ReadableStream` con un bucle `while(true)` que llama a `reader.read()`, decodifica con `TextDecoder` y acumula los tokens en la burbuja de respuesta del asistente.
6. Al recibir `"done":true`, el bucle termina y el historial se actualiza con la respuesta completa.

### Extracto de código — proxy_chat.php

```php
$ch = curl_init('https://ia.ricardorm.es/api/generate');
curl_setopt_array($ch, [
    CURLOPT_POST          => true,
    CURLOPT_POSTFIELDS    => $input,
    CURLOPT_HTTPHEADER    => ['Content-Type: application/json'],
    CURLOPT_WRITEFUNCTION => function ($_, $data) use (&$received) {
        $received = true;
        echo $data;        // reenvío inmediato al navegador
        flush();
        return strlen($data);
    },
]);
curl_exec($ch);
```

### Errores comunes y cómo evitarlos

- **Timeout prematuro**: PHP por defecto tiene `max_execution_time = 30s`. Se resuelve con `set_time_limit(180)` al inicio del script.
- **Buffering de salida**: Apache/PHP pueden acumular la respuesta antes de enviarla. Se soluciona con `ob_end_clean()` y `flush()` explícitos en el `WRITEFUNCTION`.
- **Historial no sincronizado**: Si el array de mensajes crece sin límite, las peticiones se vuelven lentas. Se recomienda truncar el historial a los últimos N turnos.

---

## 3. Aplicación práctica

El sistema se despliega sobre XAMPP (Apache + PHP) y accede a Ollama corriendo en una máquina virtual de la red local. El modelo `asistente-fichajes:latest` se crea con un **Modelfile** de Ollama que establece el contexto del sistema y ajusta la temperatura para respuestas más deterministas:

```
FROM llama3.2
SYSTEM """
Eres un asistente experto en el sistema de control de presencia y fichajes.
Respondes en español, de forma clara y concisa.
"""
PARAMETER temperature 0.3
```

Para cargar el modelo en Ollama:

```bash
ollama create asistente-fichajes -f Modelfile
ollama run asistente-fichajes
```

La interfaz muestra el indicador "Procesando en la VM…" con animación mientras espera la primera respuesta, lo que mejora la percepción de velocidad al usuario.

---

## 4. Conclusión

Este proyecto demuestra cómo integrar un LLM local con una interfaz web sencilla usando exclusivamente PHP y JavaScript nativo, sin frameworks externos. El uso de **streaming NDJSON** con `CURLOPT_WRITEFUNCTION` es la clave para ofrecer una experiencia de usuario fluida similar a ChatGPT. 

Conceptualmente, este proyecto introduce el patrón **Proxy Backend** (el navegador nunca contacta Ollama directamente por restricciones CORS), que es la base sobre la que se construyen los proyectos más avanzados de RAG y embeddings del resto del repositorio.
