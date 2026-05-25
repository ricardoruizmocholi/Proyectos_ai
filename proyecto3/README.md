# Proyecto 3 — Sistema RAG con Embeddings y Similitud Semántica

## 1. Introducción

Este proyecto implementa un sistema de **búsqueda semántica** basado en la técnica RAG (Retrieval-Augmented Generation). A diferencia de la búsqueda por palabras clave tradicional, la búsqueda semántica entiende el *significado* de las consultas y encuentra documentos relacionados aunque no compartan las mismas palabras exactas.

El núcleo del sistema son los **embeddings**: representaciones numéricas (vectores de 768 dimensiones) que capturan el significado semántico de cualquier texto. Dos textos con significado similar producirán vectores que apuntan en la misma dirección en el espacio vectorial, algo que se mide con la **similitud coseno**.

El sistema se usa para comparar qué par de conceptos tienen mayor relación semántica, visualizando el resultado con barras de progreso que expresan la similitud como porcentaje.

---

## 2. Desarrollo técnico

### Tecnologías utilizadas

| Capa | Tecnología | Función |
|------|-----------|---------|
| Frontend | HTML5 + CSS3 + JavaScript (ES2022) | Interfaz de comparación semántica |
| Backend | PHP 8+ con extensión cURL | Recepción de la petición y llamada al servidor Python |
| Servidor intermedio | Python 3 + Flask | Gestión de la lógica de embeddings y conexión con Ollama |
| Motor IA | Ollama (`/api/embeddings`) | Generación de vectores semánticos |
| Modelo | `nomic-embed-text` | Modelo de embeddings de 768 dimensiones |
| Base de datos vectorial | ChromaDB | Almacenamiento persistente de embeddings indexados |
| Matemáticas | Similitud coseno | Cálculo de similitud entre vectores |

### Arquitectura del flujo

```
Usuario (navegador)
    │
    │  fetch() POST JSON { par_a: [...], par_b: [...] }
    ▼
rag.php  (PHP — proxy hacia el servidor Python)
    │
    │  HTTP POST  http://127.0.0.1:5001/query
    ▼
rag_server.py  (Python + Flask — servidor intermedio)
    │
    │  HTTP POST  /api/embeddings  { model: nomic-embed-text, prompt: "texto" }
    ▼
Ollama VM  (192.168.0.19:11434)
    │
    │  JSON  { "embedding": [0.12, -0.45, 0.78, ...] }   (768 valores)
    ▼
rag_server.py  →  cálculo similitud coseno + ChromaDB
    ▼
rag.php  →  JSON al frontend
    ▼
JavaScript  →  barras de similitud + texto explicativo
```

### Funcionamiento paso a paso

1. El usuario introduce cuatro palabras (dos pares) y pulsa **Comparar similitud semántica**.
2. JavaScript envía los pares al archivo `rag.php` vía `fetch()`.
3. **PHP actúa como puerta de enlace**: realiza una llamada HTTP al servidor Python que corre en `localhost:5001`, verificando primero con `/health` que el servidor esté listo y los documentos estén indexados.
4. El **servidor Python (Flask)** recibe la petición y, para cada una de las cuatro palabras, llama a la API de Ollama (`/api/embeddings`) obteniendo un vector de 768 números reales que representa su significado semántico.
5. Python aplica la **fórmula de similitud coseno** entre los vectores de cada par:

```
cos(θ) = (A · B) / (‖A‖ × ‖B‖)
```

6. El resultado (un valor entre 0 y 1) se convierte a porcentaje y se devuelve a PHP, que lo reenvía al navegador.
7. JavaScript renderiza las barras animadas y el texto del ganador.

### ChromaDB — Base de datos vectorial

El servidor Python usa **ChromaDB** para almacenar de forma persistente los embeddings de la base de conocimiento, evitando recalcularlos en cada petición:

```python
import chromadb

client = chromadb.PersistentClient(path="chroma_db/")
col = client.create_collection(
    "conocimiento_fichajes",
    metadata={"hnsw:space": "cosine"}   # distancia coseno nativa
)
col.add(ids=ids, embeddings=embeddings, documents=texts, metadatas=metas)
```

La ingestión inicial corre en un **hilo de fondo** (`threading.Thread`) para que Flask responda de inmediato, mientras los documentos se indexan en paralelo. El endpoint `/health` indica si el servidor está listo.

### Extracto de código — rag_server.py (Flask)

```python
from flask import Flask, request, jsonify
import requests

OLLAMA_URL  = "http://192.168.0.19:11434"
EMBED_MODEL = "nomic-embed-text:latest"

app = Flask(__name__)

def get_embedding(text: str) -> list:
    resp = requests.post(
        f"{OLLAMA_URL}/api/embeddings",
        json={"model": EMBED_MODEL, "prompt": text},
        timeout=60
    )
    resp.raise_for_status()
    return resp.json()["embedding"]

@app.route("/query", methods=["POST"])
def query():
    data  = request.get_json()
    q_emb = get_embedding(data["query"])
    results = col.query(query_embeddings=[q_emb], n_results=3)
    # ... generación con Ollama y devolución de fuentes
```

### Extracto de código — rag.php (PHP → Python)

```php
// Primero verificamos que el servidor Python está listo
$hch = curl_init('http://127.0.0.1:5001/health');
curl_setopt_array($hch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 4]);
$health = json_decode(curl_exec($hch), true);

if ($health['status'] === 'loading') {
    echo json_encode(['error' => 'Servidor indexando documentos, espera un momento...']);
    exit;
}

// Luego enviamos la consulta al servidor Python
$ch = curl_init('http://127.0.0.1:5001/query');
curl_setopt_array($ch, [
    CURLOPT_POST       => true,
    CURLOPT_POSTFIELDS => json_encode(['query' => $query, 'n_results' => 3]),
    CURLOPT_TIMEOUT    => 180,
]);
echo curl_exec($ch);   // reenvío directo de la respuesta Python al frontend
```

### Errores comunes y cómo evitarlos

- **ChromaDB no instalado**: Si falta la librería, el servidor Python arranca igualmente (gracias al `try/except` en `init_collection`) y devuelve un mensaje de error claro en `/health`.
- **Servidor Python no activo**: `rag.php` detecta la ausencia del servidor Python con un timeout de 3 segundos en el health check y responde con un mensaje de error descriptivo que indica al usuario cómo arrancarlo.
- **Primera indexación lenta**: Generar embeddings para todos los documentos puede tardar 1-3 minutos. El health check devuelve `status: loading` durante ese tiempo, evitando que el frontend muestre un error falso.

---

## 3. Aplicación práctica

Para ejecutar el sistema completo:

```bash
# 1. Instalar dependencias Python
pip install flask chromadb requests

# 2. Arrancar el servidor Flask
cd proyecto3
python rag_server.py
# → "Servidor HTTP listo en http://127.0.0.1:5001"

# 3. Acceder al frontend en el navegador
# http://localhost/Proyectos_IA/ → pestaña "RAG System"
```

El archivo `start_server.bat` automatiza el paso 2 en Windows.

La base de conocimiento (`data/knowledge_base.json`) contiene documentos sobre normativa de fichajes. Cada documento tiene un `id`, `titulo`, `contenido` y `categoria`. Al hacer una consulta como *"¿Cuántos minutos de gracia hay para fichar?"*, el sistema encuentra el fragmento más relevante y lo incluye en el prompt enviado a Ollama para generar una respuesta fundamentada.

---

## 4. Conclusión

Este proyecto introduce el patrón **RAG (Retrieval-Augmented Generation)**, que resuelve una de las principales limitaciones de los LLM: el conocimiento estático. En lugar de confiar en lo que el modelo aprendió durante su entrenamiento, RAG busca la información relevante en el momento de la consulta y la inyecta en el prompt.

La arquitectura en tres capas **PHP → Python → Ollama** separa responsabilidades de forma clara: PHP gestiona la autenticación y el routing web, Python orquesta la lógica de IA con ChromaDB y los embeddings, y Ollama provee los modelos de forma local sin depender de APIs externas. Este patrón conecta directamente con los sistemas RAG de producción usados por empresas como Notion, GitHub Copilot o Google, que siguen la misma secuencia de embedding → búsqueda vectorial → generación aumentada.
