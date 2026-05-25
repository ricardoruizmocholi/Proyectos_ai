"""
ingest.py — Herramienta standalone de ingestión para el RAG (Proyecto 3)

Uso: python ingest.py
  Lee data/knowledge_base.json, genera embeddings con nomic-embed-text via Ollama,
  y los almacena en ChromaDB (carpeta chroma_db/).

Ejecutar ANTES del primer arranque del servidor, o para actualizar los documentos.
"""

import json
import os
import sys
import requests
import chromadb

OLLAMA_URL      = "http://192.168.0.19:11434"
EMBED_MODEL     = "nomic-embed-text:latest"
BASE_DIR        = os.path.dirname(os.path.abspath(__file__))
DB_PATH         = os.path.join(BASE_DIR, "chroma_db")
DATA_PATH       = os.path.join(BASE_DIR, "data", "knowledge_base.json")
COLLECTION_NAME = "conocimiento_fichajes"


def check_ollama():
    try:
        r = requests.get(f"{OLLAMA_URL}/api/tags", timeout=8)
        r.raise_for_status()
        models = [m["name"] for m in r.json().get("models", [])]
        if not any(EMBED_MODEL.split(":")[0] in m for m in models):
            print(f"  AVISO: El modelo '{EMBED_MODEL}' no aparece listado en Ollama.")
            print(f"         Modelos disponibles: {models}")
        else:
            print(f"  OK: Ollama accesible y '{EMBED_MODEL}' disponible.")
    except Exception as e:
        print(f"  ERROR: No se puede conectar con Ollama en {OLLAMA_URL}: {e}")
        sys.exit(1)


def get_embedding(text: str) -> list:
    resp = requests.post(
        f"{OLLAMA_URL}/api/embeddings",
        json={"model": EMBED_MODEL, "prompt": text},
        timeout=60
    )
    resp.raise_for_status()
    return resp.json()["embedding"]


def main():
    print("=" * 55)
    print("  Ingestión RAG — Proyecto 3 IA (DAW2)")
    print("=" * 55)
    print(f"  Ollama   : {OLLAMA_URL}")
    print(f"  Embedding: {EMBED_MODEL}")
    print(f"  Datos    : {DATA_PATH}")
    print(f"  BD       : {DB_PATH}")
    print()

    # Comprobar conectividad
    print("[1/4] Comprobando Ollama...")
    check_ollama()

    # Leer documentos
    print("\n[2/4] Leyendo knowledge_base.json...")
    if not os.path.exists(DATA_PATH):
        print(f"  ERROR: No se encuentra {DATA_PATH}")
        sys.exit(1)
    with open(DATA_PATH, "r", encoding="utf-8") as f:
        docs = json.load(f)
    print(f"  {len(docs)} documentos cargados.")

    # Preparar ChromaDB
    print("\n[3/4] Preparando ChromaDB...")
    client = chromadb.PersistentClient(path=DB_PATH)
    try:
        client.delete_collection(COLLECTION_NAME)
        print("  Colección anterior eliminada.")
    except Exception:
        pass
    col = client.create_collection(
        COLLECTION_NAME,
        metadata={"hnsw:space": "cosine"}
    )

    # Generar embeddings
    print(f"\n[4/4] Generando embeddings ({len(docs)} documentos)...")
    ids, embeddings, texts, metas = [], [], [], []
    for i, doc in enumerate(docs):
        text = f"{doc['titulo']}: {doc['contenido']}"
        print(f"  [{i+1:2d}/{len(docs)}] {doc['titulo'][:60]}")
        try:
            emb = get_embedding(text)
        except Exception as e:
            print(f"        ERROR: {e}")
            sys.exit(1)
        ids.append(doc["id"])
        embeddings.append(emb)
        texts.append(text)
        metas.append({"titulo": doc["titulo"], "categoria": doc.get("categoria", "")})

    col.add(ids=ids, embeddings=embeddings, documents=texts, metadatas=metas)

    print()
    print("=" * 55)
    print(f"  INGESTIÓN COMPLETA: {col.count()} documentos indexados.")
    print(f"  La base vectorial está lista en: {DB_PATH}")
    print("  Ya puedes arrancar el servidor con: python rag_server.py")
    print("=" * 55)


if __name__ == "__main__":
    main()
