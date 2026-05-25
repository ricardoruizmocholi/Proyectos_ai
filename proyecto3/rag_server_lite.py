"""
rag_server_lite.py — RAG Server SIN ChromaDB (Proyecto 3 IA DAW2)
Solo necesita: flask, requests  (stdlib: json, math, os, threading)

Los embeddings se guardan en embeddings_cache.json tras la primera ejecución.
Desde la segunda ejecución arranca en <1 segundo sin llamar a Ollama.
"""

import json
import math
import os
import threading
import requests
from flask import Flask, request, jsonify

OLLAMA_URL  = "http://192.168.0.19:11434"
EMBED_MODEL = "nomic-embed-text:latest"
GEN_MODEL   = "llama3.2:latest"
BASE_DIR    = os.path.dirname(os.path.abspath(__file__))
DATA_PATH   = os.path.join(BASE_DIR, "data", "knowledge_base.json")
CACHE_PATH  = os.path.join(BASE_DIR, "embeddings_cache.json")
PORT        = 5001

app = Flask(__name__)
_docs      = []              # [{id, titulo, contenido, categoria, embedding}]
_ready     = threading.Event()
_ready_err = None


# ── UTILS ─────────────────────────────────────────────────────────────────────
def cosine_sim(a: list, b: list) -> float:
    dot   = sum(x * y for x, y in zip(a, b))
    mag_a = math.sqrt(sum(x * x for x in a))
    mag_b = math.sqrt(sum(x * x for x in b))
    return dot / (mag_a * mag_b) if mag_a and mag_b else 0.0


def get_embedding(text: str) -> list:
    r = requests.post(
        f"{OLLAMA_URL}/api/embeddings",
        json={"model": EMBED_MODEL, "prompt": text},
        timeout=60
    )
    r.raise_for_status()
    return r.json()["embedding"]


# ── INIT EN HILO DE FONDO ─────────────────────────────────────────────────────
def init():
    global _docs, _ready_err
    try:
        # Cargar desde caché si existe
        if os.path.exists(CACHE_PATH):
            with open(CACHE_PATH, "r", encoding="utf-8") as f:
                cached = json.load(f)
            if cached:
                _docs = cached
                print(f"  [init] Caché cargado: {len(_docs)} documentos")
                return

        # Primera vez: generar embeddings
        with open(DATA_PATH, "r", encoding="utf-8") as f:
            raw = json.load(f)

        print(f"  [init] Generando embeddings para {len(raw)} documentos...")
        result = []
        for i, doc in enumerate(raw):
            text = f"{doc['titulo']}: {doc['contenido']}"
            print(f"  [init] [{i+1}/{len(raw)}] {doc['titulo']}")
            emb = get_embedding(text)
            result.append({
                "id":        doc["id"],
                "titulo":    doc["titulo"],
                "contenido": doc["contenido"],
                "categoria": doc.get("categoria", ""),
                "embedding": emb
            })

        with open(CACHE_PATH, "w", encoding="utf-8") as f:
            json.dump(result, f, ensure_ascii=False, indent=2)

        _docs = result
        print(f"  [init] Caché guardado: {len(_docs)} documentos")

    except Exception as e:
        _ready_err = str(e)
        print(f"  [init] ERROR: {e}")
    finally:
        _ready.set()


# ── ENDPOINTS ─────────────────────────────────────────────────────────────────
@app.route("/health", methods=["GET"])
def health():
    if not _ready.is_set():
        return jsonify({
            "status":  "loading",
            "message": "Indexando base vectorial con Ollama… espera un momento."
        }), 503
    if _ready_err:
        return jsonify({"status": "error", "detail": _ready_err}), 500
    return jsonify({
        "status":     "ok",
        "docs":       len(_docs),
        "embed_model": EMBED_MODEL,
        "gen_model":   GEN_MODEL,
        "mode":       "lite (sin ChromaDB)"
    })


@app.route("/query", methods=["POST"])
def query():
    if not _ready.wait(timeout=300):
        return jsonify({"error": "Timeout: ingestión inicial superó 5 minutos"}), 503
    if _ready_err:
        return jsonify({"error": f"Base vectorial no disponible: {_ready_err}"}), 500

    data = request.get_json(silent=True) or {}
    q    = data.get("query", "").strip()
    n    = min(int(data.get("n_results", 3)), 5)
    if not q:
        return jsonify({"error": "query vacío"}), 400

    try:
        q_emb = get_embedding(q)
    except Exception as e:
        return jsonify({"error": f"Error al generar embedding (¿Ollama activo?): {e}"}), 500

    # Ranking por similitud coseno
    ranked = sorted(_docs, key=lambda d: cosine_sim(q_emb, d["embedding"]), reverse=True)[:n]

    context = "\n\n".join(
        f"[Fuente {i+1}] {d['titulo']}: {d['contenido']}"
        for i, d in enumerate(ranked)
    )
    prompt = (
        "Eres un asistente experto en recursos humanos y sistemas de control horario. "
        "Responde ÚNICAMENTE basándote en los documentos de contexto. "
        "Si la respuesta no está en el contexto, indícalo. Responde en español.\n\n"
        f"CONTEXTO:\n{context}\n\nPREGUNTA: {q}\n\nRESPUESTA:"
    )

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

    sources = [
        {
            "titulo":    d["titulo"],
            "categoria": d["categoria"],
            "relevancia": round(cosine_sim(q_emb, d["embedding"]) * 100, 1)
        }
        for d in ranked
    ]

    return jsonify({"answer": answer, "sources": sources, "context_used": len(ranked)})


# ── MAIN ──────────────────────────────────────────────────────────────────────
if __name__ == "__main__":
    print("=" * 55)
    print("  RAG Server LITE — Proyecto 3 IA (DAW2)")
    print("  [Sin ChromaDB — caché en embeddings_cache.json]")
    print("=" * 55)
    print(f"  Puerto    : {PORT}")
    print(f"  Ollama VM : {OLLAMA_URL}")
    print(f"  Embeddings: {EMBED_MODEL}")
    print(f"  Generación: {GEN_MODEL}")
    print()

    threading.Thread(target=init, name="ingest-thread", daemon=True).start()

    print(f"  Servidor HTTP listo en http://127.0.0.1:{PORT}")
    print("  GET  /health  → estado")
    print("  POST /query   → consulta RAG")
    print("  Ctrl+C para detener.")
    print("=" * 55)

    app.run(host="127.0.0.1", port=PORT, debug=False, use_reloader=False)
