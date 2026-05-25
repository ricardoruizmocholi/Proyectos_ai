"""
RAG Server — Proyecto 3 IA (DAW2)
Stack: Flask → ChromaDB → Ollama VM (192.168.0.19:11434)

CORRECCIÓN: Flask arranca inmediatamente; la ingestión corre en hilo de fondo.
El endpoint /health indica si la indexación está en curso o lista.
"""

import json
import math
import os
import sys
import threading
import requests
from flask import Flask, request, jsonify

# ── CONFIG ────────────────────────────────────────────────────────────────────
OLLAMA_URL      = "http://192.168.0.19:11434"
EMBED_MODEL     = "nomic-embed-text:latest"
GEN_MODEL       = "llama3.2:latest"
BASE_DIR        = os.path.dirname(os.path.abspath(__file__))
DB_PATH         = os.path.join(BASE_DIR, "chroma_db")
DATA_PATH       = os.path.join(BASE_DIR, "data", "knowledge_base.json")
COLLECTION_NAME = "conocimiento_fichajes"
PORT            = 5001

app = Flask(__name__)

_collection  = None
_ready       = threading.Event()   # se activa al terminar init (con éxito o error)
_ready_error = None                # None = ok, str = mensaje de error


# ── HELPERS ───────────────────────────────────────────────────────────────────
def get_embedding(text: str) -> list:
    resp = requests.post(
        f"{OLLAMA_URL}/api/embeddings",
        json={"model": EMBED_MODEL, "prompt": text},
        timeout=60
    )
    resp.raise_for_status()
    return resp.json()["embedding"]


def ingest_documents(col) -> int:
    with open(DATA_PATH, "r", encoding="utf-8") as f:
        docs = json.load(f)

    ids, embeddings, texts, metas = [], [], [], []
    print(f"  [ingest] {len(docs)} documentos a procesar...")
    for i, doc in enumerate(docs):
        text = f"{doc['titulo']}: {doc['contenido']}"
        print(f"  [ingest] [{i+1}/{len(docs)}] {doc['titulo']}")
        emb = get_embedding(text)
        ids.append(doc["id"])
        embeddings.append(emb)
        texts.append(text)
        metas.append({"titulo": doc["titulo"], "categoria": doc.get("categoria", "")})

    col.add(ids=ids, embeddings=embeddings, documents=texts, metadatas=metas)
    return col.count()


def init_collection():
    """Carga o crea la colección. Ejecutado en hilo de fondo al arrancar."""
    global _collection, _ready_error
    try:
        import chromadb
        client = chromadb.PersistentClient(path=DB_PATH)
        try:
            col = client.get_collection(COLLECTION_NAME)
            if col.count() > 0:
                print(f"  [init] Colección cargada desde disco ({col.count()} docs)")
                _collection = col
                return
            client.delete_collection(COLLECTION_NAME)
        except Exception:
            pass

        print("  [init] Colección nueva → ingestión inicial...")
        col = client.create_collection(
            COLLECTION_NAME,
            metadata={"hnsw:space": "cosine"}
        )
        n = ingest_documents(col)
        _collection = col
        print(f"  [init] Listo: {n} documentos indexados")

    except ImportError:
        _ready_error = (
            "chromadb no está instalado. "
            "Ejecuta: pip install --user chromadb  "
            "o usa rag_server_lite.py (sin dependencias extra)."
        )
        print(f"  [init] ERROR: {_ready_error}")
    except Exception as e:
        _ready_error = str(e)
        print(f"  [init] ERROR: {e}")
    finally:
        _ready.set()


# ── ENDPOINTS ─────────────────────────────────────────────────────────────────
@app.route("/health", methods=["GET"])
def health():
    if not _ready.is_set():
        return jsonify({
            "status": "loading",
            "message": "Indexando base vectorial con Ollama… espera un momento."
        }), 503
    if _ready_error:
        return jsonify({"status": "error", "detail": _ready_error}), 500
    return jsonify({
        "status": "ok",
        "docs":        _collection.count(),
        "embed_model": EMBED_MODEL,
        "gen_model":   GEN_MODEL
    })


@app.route("/query", methods=["POST"])
def query():
    # Esperar hasta 5 min a que la ingestión termine
    if not _ready.wait(timeout=300):
        return jsonify({"error": "Timeout: ingestión inicial superó 5 minutos"}), 503
    if _ready_error:
        return jsonify({"error": f"Base vectorial no disponible: {_ready_error}"}), 500

    data = request.get_json(silent=True) or {}
    q    = data.get("query", "").strip()
    n    = min(int(data.get("n_results", 3)), 5)
    if not q:
        return jsonify({"error": "query vacío"}), 400

    # 1. Embedding de la consulta
    try:
        q_emb = get_embedding(q)
    except Exception as e:
        return jsonify({"error": f"Error al generar embedding (¿Ollama activo?): {e}"}), 500

    # 2. Búsqueda vectorial
    results   = _collection.query(query_embeddings=[q_emb], n_results=n)
    docs      = results["documents"][0]
    metas     = results["metadatas"][0]
    distances = results["distances"][0]

    # 3. Prompt RAG
    context = "\n\n".join(f"[Fuente {i+1}] {d}" for i, d in enumerate(docs))
    prompt  = (
        "Eres un asistente experto en recursos humanos y sistemas de control horario. "
        "Responde ÚNICAMENTE basándote en los documentos de contexto. "
        "Si la respuesta no está en el contexto, indícalo. Responde en español.\n\n"
        f"CONTEXTO:\n{context}\n\nPREGUNTA: {q}\n\nRESPUESTA:"
    )

    # 4. Generación con Ollama
    try:
        gen = requests.post(
            f"{OLLAMA_URL}/api/generate",
            json={"model": GEN_MODEL, "prompt": prompt, "stream": False},
            timeout=120
        )
        gen.raise_for_status()
        answer = gen.json().get("response", "").strip()
    except Exception as e:
        return jsonify({"error": f"Error al generar respuesta: {e}"}), 500

    # ChromaDB 1.x: cosine distance 0=idéntico, 1=ortogonal
    sources = [
        {
            "titulo":    m["titulo"],
            "categoria": m.get("categoria", ""),
            "relevancia": round(max(0.0, 1.0 - d) * 100, 1)
        }
        for m, d in zip(metas, distances)
    ]

    return jsonify({"answer": answer, "sources": sources, "context_used": len(docs)})


# ── MAIN ──────────────────────────────────────────────────────────────────────
if __name__ == "__main__":
    print("=" * 55)
    print("  RAG Server — Proyecto 3 IA (DAW2) [ChromaDB]")
    print("=" * 55)
    print(f"  Puerto    : {PORT}")
    print(f"  Ollama VM : {OLLAMA_URL}")
    print(f"  Embeddings: {EMBED_MODEL}")
    print(f"  Generación: {GEN_MODEL}")
    print()

    # Ingestión en hilo de fondo → Flask responde de inmediato
    threading.Thread(target=init_collection, name="ingest-thread", daemon=True).start()

    print(f"  Servidor HTTP listo en http://127.0.0.1:{PORT}")
    print("  GET  /health  → estado del servidor")
    print("  POST /query   → consulta RAG")
    print("  La indexación corre en segundo plano (ver progreso arriba).")
    print("  Ctrl+C para detener.")
    print("=" * 55)

    app.run(host="127.0.0.1", port=PORT, debug=False, use_reloader=False)
