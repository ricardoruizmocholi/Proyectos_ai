<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>IA Dashboard — DAW2</title>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --bg:        #08080f;
      --surface:   rgba(255,255,255,0.04);
      --border:    rgba(255,255,255,0.08);
      --text:      #e2e8f0;
      --muted:     rgba(226,232,240,0.45);
      --c1:        #6366f1; /* indigo  – P1 */
      --c2:        #22d3ee; /* cyan    – P2 */
      --c3:        #a78bfa; /* purple  – P3 */
      --c4:        #f59e0b; /* amber   – P4 */
      --radius:    14px;
    }

    html, body { height: 100%; font-family: 'Segoe UI', system-ui, sans-serif; background: var(--bg); color: var(--text); }

    /* ── HEADER ──────────────────────────────── */
    header {
      display: flex; align-items: center; gap: 16px;
      padding: 14px 28px;
      border-bottom: 1px solid var(--border);
      background: rgba(8,8,15,0.85);
      backdrop-filter: blur(14px);
      position: sticky; top: 0; z-index: 100;
    }
    header .logo { font-size: 20px; font-weight: 700; letter-spacing: .5px; }
    header .sub  { font-size: 12px; color: var(--muted); border-left: 1px solid var(--border); padding-left: 16px; }

    /* ── TABS ────────────────────────────────── */
    .tab-bar {
      display: flex; gap: 6px; padding: 12px 28px;
      border-bottom: 1px solid var(--border);
      background: rgba(8,8,15,0.6);
      backdrop-filter: blur(10px);
      position: sticky; top: 53px; z-index: 99;
    }
    .tab-btn {
      display: flex; align-items: center; gap: 10px;
      padding: 9px 18px;
      border: 1px solid var(--border);
      border-radius: 10px;
      background: var(--surface);
      color: var(--muted);
      cursor: pointer; font-size: 13px; font-weight: 600;
      transition: all .2s ease;
    }
    .tab-btn:hover { color: var(--text); background: rgba(255,255,255,0.07); }
    .tab-btn.active[data-tab="p1"] { color: var(--c1); border-color: var(--c1); background: rgba(99,102,241,.1); }
    .tab-btn.active[data-tab="p2"] { color: var(--c2); border-color: var(--c2); background: rgba(34,211,238,.1); }
    .tab-btn.active[data-tab="p3"] { color: var(--c3); border-color: var(--c3); background: rgba(167,139,250,.1); }
    .tab-btn.active[data-tab="p4"] { color: var(--c4); border-color: var(--c4); background: rgba(245,158,11,.1);  }
    .tab-dot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; flex-shrink: 0; }
    .badge {
      font-size: 10px; padding: 2px 7px;
      border-radius: 20px; border: 1px solid currentColor;
      opacity: .7;
    }

    /* ── CONTENT ─────────────────────────────── */
    .tab-pane { display: none; padding: 28px; min-height: calc(100vh - 110px); }
    .tab-pane.active { display: flex; flex-direction: column; gap: 20px; }

    /* ── EXERCISE BANNER ─────────────────────── */
    .ex-banner {
      display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
      padding: 10px 16px;
      border-radius: 10px; border: 1px solid var(--border);
      background: var(--surface);
      font-size: 12px; color: var(--muted);
    }
    .ex-banner strong { color: var(--text); }
    .ex-tag {
      padding: 3px 10px; border-radius: 20px;
      font-weight: 700; font-size: 11px;
    }
    .ex-tag.p1 { background: rgba(99,102,241,.2); color: var(--c1); }
    .ex-tag.p2 { background: rgba(34,211,238,.2);  color: var(--c2); }
    .ex-tag.p3 { background: rgba(167,139,250,.2); color: var(--c3); }
    .ex-tag.p4 { background: rgba(245,158,11,.2);  color: var(--c4); }

    /* ── GLASS CARD ──────────────────────────── */
    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 20px;
      box-shadow: 0 8px 32px rgba(0,0,0,.35);
      backdrop-filter: blur(16px);
    }
    .card-title { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--muted); margin-bottom: 14px; }

    /* ── P1: CHAT ────────────────────────────── */
    #p1 { max-width: 820px; margin: 0 auto; width: 100%; }
    .chat-info { display:flex; gap:12px; font-size:12px; color:var(--muted); align-items:center; }
    .chat-info span { padding: 3px 10px; border: 1px solid var(--border); border-radius: 20px; }
    .chat-messages {
      flex: 1; min-height: 380px; max-height: 480px;
      overflow-y: auto; display: flex; flex-direction: column; gap: 14px;
      padding: 6px 4px;
      scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.1) transparent;
    }
    .msg { display: flex; gap: 10px; max-width: 85%; }
    .msg.user { align-self: flex-end; flex-direction: row-reverse; }
    .msg-avatar {
      width: 32px; height: 32px; border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-size: 15px; flex-shrink: 0; border: 1px solid var(--border);
    }
    .msg.assistant .msg-avatar { background: rgba(99,102,241,.2); }
    .msg.user       .msg-avatar { background: rgba(34,211,238,.15); }
    .msg-bubble {
      padding: 11px 15px; border-radius: 12px;
      line-height: 1.6; font-size: 14px;
      white-space: pre-wrap; word-break: break-word;
    }
    .msg.assistant .msg-bubble { background: rgba(255,255,255,.06); border: 1px solid var(--border); border-top-left-radius: 4px; }
    .msg.user       .msg-bubble { background: rgba(99,102,241,.25); border: 1px solid rgba(99,102,241,.4); border-top-right-radius: 4px; }
    .msg.error      .msg-bubble { background: rgba(239,68,68,.15);  border: 1px solid rgba(239,68,68,.3); color: #fca5a5; max-width: 85%; }
    .msg.error { align-self: center; max-width: 90%; }

    .thinking { display: flex; align-items: center; gap: 6px; color: var(--muted); font-size: 13px; padding: 4px; }
    .dots span { display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: var(--c1); animation: bounce .9s infinite; }
    .dots span:nth-child(2) { animation-delay: .2s; }
    .dots span:nth-child(3) { animation-delay: .4s; }
    @keyframes bounce { 0%,80%,100%{transform:translateY(0)} 40%{transform:translateY(-5px)} }

    .chat-input-row {
      display: flex; gap: 10px; align-items: flex-end;
    }
    .chat-input-row textarea {
      flex: 1; min-height: 48px; max-height: 140px;
      background: rgba(255,255,255,.05); border: 1px solid var(--border);
      border-radius: 10px; padding: 12px 14px;
      color: var(--text); font-size: 14px; resize: none; outline: none;
      transition: border-color .2s;
    }
    .chat-input-row textarea:focus { border-color: rgba(99,102,241,.5); }
    .chat-input-row textarea::placeholder { color: var(--muted); }

    /* ── BUTTONS ─────────────────────────────── */
    .btn {
      padding: 11px 20px; border-radius: 10px;
      border: 1px solid var(--border);
      background: rgba(255,255,255,.08);
      color: var(--text); font-size: 13px; font-weight: 600;
      cursor: pointer; transition: all .2s ease;
      display: flex; align-items: center; gap: 8px;
    }
    .btn:hover { background: rgba(255,255,255,.14); }
    .btn:disabled { opacity: .4; cursor: not-allowed; }
    .btn.primary-p1 { background: rgba(99,102,241,.3); border-color: var(--c1); color: #c7d2fe; }
    .btn.primary-p1:hover { background: rgba(99,102,241,.45); }
    .btn.primary-p3 { background: rgba(167,139,250,.25); border-color: var(--c3); color: #ddd6fe; }
    .btn.primary-p3:hover { background: rgba(167,139,250,.4); }
    .btn-sm { padding: 7px 14px; font-size: 12px; border-radius: 8px; }

    /* ── P2: IFRAME ──────────────────────────── */
    #p2 { padding: 0; }
    #p2 .tab-pane-inner { padding: 0; height: calc(100vh - 112px); display: flex; flex-direction: column; gap: 0; }
    .corrector-iframe {
      flex: 1; border: none;
      border-radius: 0;
      width: 100%; height: 100%;
    }

    /* ── P3: RAG ─────────────────────────────── */
    #p3 { max-width: 860px; margin: 0 auto; width: 100%; }
    .stack-diagram {
      display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
      font-size: 12px; color: var(--muted);
    }
    .stack-node {
      padding: 5px 12px; border-radius: 8px;
      border: 1px solid var(--border); background: var(--surface);
      font-weight: 600; color: var(--text);
    }
    .stack-arrow { color: var(--muted); font-size: 16px; }
    .stack-node.php    { border-color: rgba(99,102,241,.5);  color: var(--c1); }
    .stack-node.python { border-color: rgba(34,211,238,.5);  color: var(--c2); }
    .stack-node.chroma { border-color: rgba(167,139,250,.5); color: var(--c3); }
    .stack-node.ollama { border-color: rgba(251,146,60,.5);  color: #fb923c;   }

    .rag-query-row { display: flex; gap: 10px; }
    .rag-query-row textarea {
      flex: 1; min-height: 60px; max-height: 120px;
      background: rgba(255,255,255,.05); border: 1px solid var(--border);
      border-radius: 10px; padding: 12px 14px;
      color: var(--text); font-size: 14px; resize: none; outline: none;
      transition: border-color .2s;
    }
    .rag-query-row textarea:focus { border-color: rgba(167,139,250,.5); }
    .rag-query-row textarea::placeholder { color: var(--muted); }

    .rag-answer-box {
      min-height: 120px; padding: 16px;
      border-radius: 10px; border: 1px solid var(--border);
      background: rgba(255,255,255,.03);
      font-size: 14px; line-height: 1.7;
      white-space: pre-wrap; word-break: break-word;
      color: var(--muted);
    }
    .rag-answer-box.has-content { color: var(--text); }

    .sources-grid { display: flex; flex-direction: column; gap: 8px; }
    .source-card {
      display: flex; align-items: center; gap: 12px;
      padding: 10px 14px; border-radius: 10px;
      border: 1px solid rgba(167,139,250,.2);
      background: rgba(167,139,250,.06);
    }
    .source-rank {
      width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0;
      display: flex; align-items: center; justify-content: center;
      font-size: 12px; font-weight: 700;
      background: rgba(167,139,250,.2); color: var(--c3);
    }
    .source-info { flex: 1; }
    .source-title { font-size: 13px; font-weight: 600; }
    .source-meta  { font-size: 11px; color: var(--muted); margin-top: 2px; }
    .source-rel { font-size: 12px; color: var(--c3); font-weight: 700; white-space: nowrap; }

    /* ── SPINNER ─────────────────────────────── */
    .spinner-wrap { display:flex; justify-content:center; align-items:center; padding:24px; }
    .spinner {
      width: 28px; height: 28px;
      border: 3px solid var(--border);
      border-top-color: var(--c3);
      border-radius: 50%;
      animation: spin .7s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    /* ── STATUS BAR ──────────────────────────── */
    .status-bar { font-size: 11px; color: var(--muted); min-height: 16px; }
    .status-bar.ok   { color: #4ade80; }
    .status-bar.err  { color: #f87171; }

    @media (max-width: 680px) {
      header .sub { display: none; }
      .tab-btn .badge { display: none; }
      .rag-query-row { flex-direction: column; }
    }
  </style>
</head>
<body>

<header>
  <div class="logo">IA Dashboard</div>
  <div class="sub">DAW2 — Diseño de Interfaces Web &amp; IA · Ollama @ 192.168.0.19:11434</div>
</header>

<div class="tab-bar">
  <button class="tab-btn active" data-tab="p1" onclick="switchTab('p1')">
    <span class="tab-dot"></span>
    Chat Fichajes
    <span class="badge">EJ 1·2·3</span>
  </button>
  <button class="tab-btn" data-tab="p2" onclick="switchTab('p2')">
    <span class="tab-dot"></span>
    Corrector IA
    <span class="badge">EJ 4</span>
  </button>
  <button class="tab-btn" data-tab="p3" onclick="switchTab('p3')">
    <span class="tab-dot"></span>
    RAG System
    <span class="badge">EJ 5·6·7</span>
  </button>
  <button class="tab-btn" data-tab="p4" onclick="switchTab('p4')">
    <span class="tab-dot"></span>
    Analogías IA
    <span class="badge">EJ 8</span>
  </button>
</div>

<!-- ════════════════════════════════════════════
     PROYECTO 1 — Chat con IA de Fichajes
     ═══════════════════════════════════════════ -->
<div class="tab-pane active" id="p1">

  <div class="ex-banner">
    <strong>Proyecto 1</strong>
    <span class="ex-tag p1">Ej 1 — Ollama local</span>
    <span class="ex-tag p1">Ej 2 — MicroChatGPT PHP</span>
    <span class="ex-tag p1">Ej 3 — Pregunta/Respuesta</span>
    <span style="margin-left:auto">Modelo: <strong>asistente-fichajes:latest</strong> · Backend: <strong>PHP cURL → Ollama /api/chat</strong></span>
  </div>

  <div class="card" style="display:flex;gap:10px;align-items:center;padding:12px 18px;">
    <div class="chat-info">
      <span>🤖 asistente-fichajes:latest</span>
      <span>📡 192.168.0.19:11434</span>
      <span>🔗 /api/chat</span>
    </div>
    <button class="btn btn-sm" style="margin-left:auto" onclick="clearChat()">Limpiar chat</button>
  </div>

  <div class="card" style="flex:1; display:flex; flex-direction:column; gap:14px;">
    <div class="chat-messages" id="chat-messages">
      <div class="msg assistant">
        <div class="msg-avatar">🤖</div>
        <div class="msg-bubble">Hola, soy el asistente de fichajes. Puedes preguntarme sobre horarios, registros de entrada/salida, normativa laboral o cualquier duda sobre el sistema de control de presencia. ¿En qué puedo ayudarte?</div>
      </div>
    </div>

    <div class="chat-input-row">
      <textarea
        id="chat-input"
        placeholder="Escribe tu pregunta sobre fichajes... (Enter para enviar, Shift+Enter para nueva línea)"
        rows="2"
        onkeydown="handleChatKey(event)"
      ></textarea>
      <button class="btn primary-p1" id="chat-send-btn" onclick="sendMessage()">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
        Enviar
      </button>
    </div>
    <div class="status-bar" id="chat-status"></div>
  </div>

</div>

<!-- ════════════════════════════════════════════
     PROYECTO 2 — Corrector de Correos (iframe)
     ═══════════════════════════════════════════ -->
<div class="tab-pane" id="p2" style="padding:0; flex-direction:column; gap:0;">

  <div class="ex-banner" style="margin: 14px 20px 0; border-radius:10px;">
    <strong>Proyecto 2</strong>
    <span class="ex-tag p2">Ej 4 — Corrector con formateo IA</span>
    <span style="margin-left:auto">Modelo: <strong>llama3.2:latest</strong> · Backend: <strong>dictado_emails/back.php</strong></span>
  </div>

  <iframe
    class="corrector-iframe"
    src="dictado_emails/index.html"
    title="Corrector de correos IA"
    style="flex:1; border:none; width:100%; height:calc(100vh - 155px);"
  ></iframe>

</div>

<!-- ════════════════════════════════════════════
     PROYECTO 3 — RAG + Stack PHP→Python→Ollama
     ═══════════════════════════════════════════ -->
<div class="tab-pane" id="p3">
<style>
  .embed-input { flex:1; min-width:0; background:rgba(255,255,255,.05); border:1px solid var(--border); border-radius:10px; padding:10px 14px; color:var(--text); font-size:14px; outline:none; transition:border-color .2s; }
  .embed-input:focus { border-color:rgba(167,139,250,.5); }
  .embed-row   { display:flex; align-items:center; gap:10px; }
  .bar-track   { height:10px; background:rgba(255,255,255,.07); border-radius:6px; overflow:hidden; }
  .bar-fill    { height:100%; width:0%; border-radius:6px; transition:width .8s ease; }
</style>

  <div class="ex-banner">
    <strong>Proyecto 3</strong>
    <span class="ex-tag p3">Ej 5 — Embeddings</span>
    <span class="ex-tag p3">Ej 6 — Similitud Coseno</span>
    <span class="ex-tag p3">Ej 7 — Semantic Search</span>
    <span style="margin-left:auto">Modelo: <strong>nomic-embed-text</strong> · API: <strong>/api/embeddings</strong></span>
  </div>

  <div class="card" style="padding:14px 18px;">
    <div class="card-title">Arquitectura del stack</div>
    <div class="stack-diagram">
      <span class="stack-node php">JS</span>
      <span class="stack-arrow">→</span>
      <span class="stack-node php">PHP</span>
      <span class="stack-arrow">→</span>
      <span class="stack-node ollama">Ollama</span>
      <span class="stack-arrow">→</span>
      <span class="stack-node python">cos θ</span>
      <span style="margin-left:8px;font-size:11px;">(nomic-embed-text · 4 embeddings · similitud coseno)</span>
    </div>
  </div>

  <div class="card">
    <div class="card-title">¿Qué par de conceptos se parece más?</div>

    <div class="embed-row" style="margin-bottom:10px;">
      <span style="font-size:12px;color:var(--muted);width:44px;flex-shrink:0;font-weight:700;">Par A</span>
      <input type="text" id="parA1" class="embed-input" placeholder="ej: gato">
      <span style="color:var(--muted);font-size:20px;font-weight:700;flex-shrink:0;">↔</span>
      <input type="text" id="parA2" class="embed-input" placeholder="ej: perro">
    </div>

    <div class="embed-row" style="margin-bottom:16px;">
      <span style="font-size:12px;color:var(--muted);width:44px;flex-shrink:0;font-weight:700;">Par B</span>
      <input type="text" id="parB1" class="embed-input" placeholder="ej: avión">
      <span style="color:var(--muted);font-size:20px;font-weight:700;flex-shrink:0;">↔</span>
      <input type="text" id="parB2" class="embed-input" placeholder="ej: galaxia">
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;align-items:center;">
      <span style="font-size:11px;color:var(--muted);">Ejemplos:</span>
      <button class="btn btn-sm" onclick="setExample(0)">gato ↔ perro · pizza ↔ coche</button>
      <button class="btn btn-sm" onclick="setExample(1)">rey ↔ reina · hombre ↔ mujer</button>
      <button class="btn btn-sm" onclick="setExample(2)">Madrid ↔ España · Tokio ↔ Marte</button>
    </div>

    <button class="btn primary-p3" id="embed-btn" onclick="compareEmbeddings()" style="width:100%;justify-content:center;">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>
      Comparar similitud semántica
    </button>
    <div class="status-bar" id="embed-status" style="margin-top:8px;"></div>
  </div>

  <div class="card" id="embed-result" style="display:none;flex-direction:column;gap:14px;">
    <div class="card-title">Resultado</div>

    <div>
      <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
        <span id="labelA" style="font-size:13px;font-weight:600;"></span>
        <span id="pctA"   style="font-size:13px;font-weight:700;color:var(--c3);"></span>
      </div>
      <div class="bar-track"><div id="barA" class="bar-fill" style="background:linear-gradient(90deg,var(--c3),var(--c1));"></div></div>
    </div>

    <div>
      <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
        <span id="labelB" style="font-size:13px;font-weight:600;"></span>
        <span id="pctB"   style="font-size:13px;font-weight:700;color:var(--c2);"></span>
      </div>
      <div class="bar-track"><div id="barB" class="bar-fill" style="background:linear-gradient(90deg,var(--c2),#38bdf8);"></div></div>
    </div>

    <div id="winner-text" style="padding:12px 16px;border-radius:10px;border:1px solid rgba(167,139,250,.3);background:rgba(167,139,250,.08);font-size:14px;line-height:1.6;"></div>

    <div style="padding:10px 14px;border-radius:8px;border:1px solid var(--border);background:rgba(255,255,255,.02);font-size:12px;color:var(--muted);line-height:1.6;">
      <strong style="color:var(--text);">¿Para qué sirve esto?</strong> RAG usa este mismo cálculo de similitud coseno para encontrar los fragmentos más relevantes de una base de conocimiento antes de enviárselos al modelo de lenguaje.
    </div>
  </div>

</div>

<!-- ════════════════════════════════════════════
     PROYECTO 4 — Aritmética Semántica (A − B + C)
     ═══════════════════════════════════════════ -->
<div class="tab-pane" id="p4">
<style>
  .ana-input { flex:1; min-width:0; background:rgba(255,255,255,.05); border:1px solid var(--border); border-radius:10px; padding:10px 14px; color:var(--text); font-size:15px; font-weight:600; outline:none; transition:border-color .2s; text-align:center; }
  .ana-input:focus { border-color:rgba(245,158,11,.5); }
  .ana-op    { font-size:24px; font-weight:800; color:var(--c4); flex-shrink:0; }
  .cand-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(130px,1fr)); gap:8px; }
  .cand-inp  { background:rgba(255,255,255,.05); border:1px solid var(--border); border-radius:10px; padding:9px 12px; color:var(--text); font-size:13px; outline:none; transition:border-color .2s; text-align:center; width:100%; }
  .cand-inp:focus { border-color:rgba(245,158,11,.5); }
</style>

  <div class="ex-banner">
    <strong>Proyecto 4</strong>
    <span class="ex-tag p4">Ej 8 — Analogías Vectoriales</span>
    <span class="ex-tag p4">word2vec arithmetic</span>
    <span style="margin-left:auto">Modelo: <strong>nomic-embed-text</strong> · Operación: <strong>A − B + C</strong></span>
  </div>

  <div class="card" style="padding:14px 18px;">
    <div class="card-title">Arquitectura del stack</div>
    <div class="stack-diagram">
      <span class="stack-node php">JS</span>
      <span class="stack-arrow">→</span>
      <span class="stack-node php">PHP</span>
      <span class="stack-arrow">→</span>
      <span class="stack-node ollama">Ollama</span>
      <span class="stack-arrow">→</span>
      <span class="stack-node" style="border-color:rgba(245,158,11,.5);color:var(--c4);">A−B+C</span>
      <span style="margin-left:8px;font-size:11px;">(nomic-embed-text · 3+N embeddings · aritmética vectorial)</span>
    </div>
  </div>

  <div class="card">
    <div class="card-title">Completa la analogía — «A es a B como C es a…»</div>

    <div style="display:flex;align-items:center;gap:10px;margin-bottom:18px;flex-wrap:wrap;">
      <input type="text" id="anaA" class="ana-input" placeholder="A · ej: rey">
      <span class="ana-op">−</span>
      <input type="text" id="anaB" class="ana-input" placeholder="B · ej: hombre">
      <span class="ana-op">+</span>
      <input type="text" id="anaC" class="ana-input" placeholder="C · ej: mujer">
      <span class="ana-op" style="font-size:18px;">=&nbsp;?</span>
    </div>

    <div style="font-size:11px;color:var(--muted);margin-bottom:8px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;">Candidatos a la respuesta (escribe 2–6)</div>
    <div class="cand-grid" id="cand-grid">
      <input type="text" class="cand-inp" placeholder="candidato 1">
      <input type="text" class="cand-inp" placeholder="candidato 2">
      <input type="text" class="cand-inp" placeholder="candidato 3">
      <input type="text" class="cand-inp" placeholder="candidato 4">
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px;margin-bottom:14px;align-items:center;">
      <span style="font-size:11px;color:var(--muted);">Prueba:</span>
      <button class="btn btn-sm" onclick="setAnalogy(0)">rey − hombre + mujer</button>
      <button class="btn btn-sm" onclick="setAnalogy(1)">Madrid − España + Francia</button>
      <button class="btn btn-sm" onclick="setAnalogy(2)">perro − tierra + agua</button>
    </div>

    <button class="btn" id="ana-btn" onclick="resolveAnalogy()" style="width:100%;justify-content:center;background:rgba(245,158,11,.2);border-color:var(--c4);color:#fcd34d;">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3H5a2 2 0 0 0-2 2v4m6-6h10a2 2 0 0 1 2 2v4M9 3v18m0 0h10a2 2 0 0 0 2-2v-4M9 21H5a2 2 0 0 1-2-2v-4m0 0h18"/></svg>
      Resolver analogía
    </button>
    <div class="status-bar" id="ana-status" style="margin-top:8px;"></div>
  </div>

  <div class="card" id="ana-result" style="display:none;flex-direction:column;gap:14px;">
    <div class="card-title">Resultado de la analogía</div>
    <div id="ana-winner" style="padding:14px 16px;border-radius:10px;border:1px solid rgba(245,158,11,.3);background:rgba(245,158,11,.08);text-align:center;line-height:1.8;"></div>
    <div id="ana-bars"  style="display:flex;flex-direction:column;gap:10px;"></div>
    <div style="padding:10px 14px;border-radius:8px;border:1px solid var(--border);background:rgba(255,255,255,.02);font-size:12px;color:var(--muted);line-height:1.6;">
      <strong style="color:var(--text);">¿Cómo funciona?</strong> Cada palabra se convierte en un vector de 768 números (su «firma semántica»). Al restar y sumar vectores (A − B + C) se obtiene un vector que apunta hacia la respuesta correcta. Esta es exactamente la operación que hizo famoso a word2vec en 2013 y que sigue siendo la base de los sistemas RAG modernos.
    </div>
  </div>

</div>

<script>
/* ── TAB NAVIGATION ──────────────────────────── */
function switchTab(id) {
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.toggle('active', b.dataset.tab === id));
  document.querySelectorAll('.tab-pane').forEach(p => p.classList.toggle('active', p.id === id));
}

/* ── PROJECT 1: CHAT ─────────────────────────── */
let chatHistory = [];
let peticionActiva = false;
let abortController = null;

function appendMessage(role, content) {
  const box = document.getElementById('chat-messages');
  const div = document.createElement('div');
  div.className = 'msg ' + role;
  const avatar = role === 'user' ? '👤' : (role === 'error' ? '⚠️' : '🤖');
  div.innerHTML = `<div class="msg-avatar">${avatar}</div><div class="msg-bubble">${escHtml(content)}</div>`;
  box.appendChild(div);
  box.scrollTop = box.scrollHeight;
  return div;
}

function appendThinking() {
  const box = document.getElementById('chat-messages');
  const div = document.createElement('div');
  div.className = 'msg assistant';
  div.innerHTML = `<div class="msg-avatar">🤖</div>
    <div class="thinking"><div class="dots"><span></span><span></span><span></span></div> Procesando en la VM...</div>`;
  box.appendChild(div);
  box.scrollTop = box.scrollHeight;
  return div;
}

async function sendMessage() {
  const input  = document.getElementById('chat-input');
  const btn    = document.getElementById('chat-send-btn');
  const status = document.getElementById('chat-status');
  const msgs   = document.getElementById('chat-messages');
  const msg    = input.value.trim();
  if (!msg || peticionActiva) return;

  input.value = '';
  input.style.height = '';
  appendMessage('user', msg);
  chatHistory.push({ role: 'user', content: msg });

  peticionActiva = true;
  btn.disabled = true;
  status.textContent = 'Consultando asistente-fichajes…';
  status.className = 'status-bar';

  const thinkEl = appendThinking();
  abortController = new AbortController();

  let prompt = '';
  for (let i = 0; i < chatHistory.length - 1; i++) {
    const h = chatHistory[i];
    prompt += (h.role === 'user' ? 'Usuario: ' : 'Asistente: ') + h.content + '\n';
  }
  prompt += 'Usuario: ' + msg + '\nAsistente:';

  try {
    const res = await fetch('proxy_chat.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ model: 'asistente-fichajes:latest', prompt, stream: true }),
      signal: abortController.signal
    });

    if (!res.ok) {
      const errData = await res.json().catch(() => ({}));
      throw new Error(errData.error || 'Error HTTP ' + res.status);
    }

    thinkEl.remove();
    const msgEl = document.createElement('div');
    msgEl.className = 'msg assistant';
    msgEl.innerHTML = '<div class="msg-avatar">🤖</div><div class="msg-bubble"></div>';
    msgs.appendChild(msgEl);
    const bubble = msgEl.querySelector('.msg-bubble');
    msgs.scrollTop = msgs.scrollHeight;

    const reader = res.body.getReader();
    const decoder = new TextDecoder();
    let buf = '';
    let fullText = '';

    while (true) {
      const { done, value } = await reader.read();
      if (done) break;
      buf += decoder.decode(value, { stream: true });
      const lines = buf.split('\n');
      buf = lines.pop();
      for (const line of lines) {
        if (!line.trim()) continue;
        let obj;
        try { obj = JSON.parse(line); } catch (e) { continue; }
        if (obj.error) throw new Error(obj.error);
        if (obj.response) {
          fullText += obj.response;
          bubble.textContent = fullText;
          msgs.scrollTop = msgs.scrollHeight;
        }
      }
    }

    chatHistory.push({ role: 'assistant', content: fullText });
    status.textContent = 'Respuesta recibida · ' + new Date().toLocaleTimeString();
    status.className = 'status-bar ok';

  } catch (e) {
    if (thinkEl.isConnected) thinkEl.remove();
    if (e.name !== 'AbortError') {
      appendMessage('error', '⚠️ ' + (e.message || 'Error de conexión'));
      status.textContent = 'Error';
      status.className = 'status-bar err';
      chatHistory.pop();
    } else {
      status.textContent = 'Petición cancelada';
      status.className = 'status-bar';
    }
  } finally {
    peticionActiva = false;
    btn.disabled = false;
    abortController = null;
    input.focus();
  }
}

function handleChatKey(e) {
  if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
}

function clearChat() {
  chatHistory = [];
  const box = document.getElementById('chat-messages');
  box.innerHTML = `<div class="msg assistant">
    <div class="msg-avatar">🤖</div>
    <div class="msg-bubble">Chat reiniciado. ¿En qué puedo ayudarte con el sistema de fichajes?</div>
  </div>`;
  document.getElementById('chat-status').textContent = '';
}

/* ── PROJECT 3: EMBEDDINGS ───────────────────── */
const ejemplos = [
  { parA: ['gato',   'perro'],  parB: ['pizza',  'coche']  },
  { parA: ['rey',    'reina'],  parB: ['hombre', 'mujer']  },
  { parA: ['Madrid', 'España'], parB: ['Tokio',  'Marte']  },
];

function setExample(i) {
  const ex = ejemplos[i];
  document.getElementById('parA1').value = ex.parA[0];
  document.getElementById('parA2').value = ex.parA[1];
  document.getElementById('parB1').value = ex.parB[0];
  document.getElementById('parB2').value = ex.parB[1];
}

async function compareEmbeddings() {
  const parA = [
    document.getElementById('parA1').value.trim(),
    document.getElementById('parA2').value.trim(),
  ];
  const parB = [
    document.getElementById('parB1').value.trim(),
    document.getElementById('parB2').value.trim(),
  ];

  const btn    = document.getElementById('embed-btn');
  const status = document.getElementById('embed-status');
  const result = document.getElementById('embed-result');

  if (parA.some(w => !w) || parB.some(w => !w)) {
    status.textContent = 'Rellena los cuatro campos antes de comparar';
    status.className   = 'status-bar err';
    return;
  }

  btn.disabled = true;
  result.style.display = 'none';
  document.getElementById('barA').style.width = '0%';
  document.getElementById('barB').style.width = '0%';
  status.textContent = 'Calculando similitud semántica…';
  status.className   = 'status-bar';

  try {
    const res = await fetch('proxy_rag.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ par_a: parA, par_b: parB })
    });
    const data = await res.json();
    if (data.error) throw new Error(data.error);

    const pctA = Math.round(data.par_a.score * 100);
    const pctB = Math.round(data.par_b.score * 100);
    const [w1, w2] = data.par_a.palabras;
    const [w3, w4] = data.par_b.palabras;

    document.getElementById('labelA').textContent = `«${w1}» ↔ «${w2}»`;
    document.getElementById('labelB').textContent = `«${w3}» ↔ «${w4}»`;
    document.getElementById('pctA').textContent   = pctA + '%';
    document.getElementById('pctB').textContent   = pctB + '%';

    result.style.display = 'flex';
    setTimeout(() => {
      document.getElementById('barA').style.width = Math.max(pctA, 2) + '%';
      document.getElementById('barB').style.width = Math.max(pctB, 2) + '%';
    }, 50);

    const ganEsA     = data.ganador === 'par_a';
    const [gW1, gW2] = ganEsA ? [w1, w2] : [w3, w4];
    const [pW1, pW2] = ganEsA ? [w3, w4] : [w1, w2];
    const pctGan     = ganEsA ? pctA : pctB;
    const pctPer     = ganEsA ? pctB : pctA;
    const dif        = Math.round(data.diferencia * 100);

    document.getElementById('winner-text').innerHTML =
      `🏆 <strong>«${gW1}» y «${gW2}»</strong> se parecen un <strong>${pctGan}%</strong> · ` +
      `«${pW1}» y «${pW2}» solo un <strong>${pctPer}%</strong>` +
      (dif > 0 ? ` · diferencia de <strong>${dif} puntos</strong>` : '');

    status.textContent = 'Cálculo completado · ' + new Date().toLocaleTimeString();
    status.className   = 'status-bar ok';

  } catch (e) {
    status.textContent = '⚠️ ' + (e.message || 'Error de conexión');
    status.className   = 'status-bar err';
  } finally {
    btn.disabled = false;
  }
}

/* ── PROJECT 4: ANALOGÍAS ───────────────────── */
const analogias = [
  { a: 'rey',    b: 'hombre', c: 'mujer',   candidatos: ['reina', 'princesa', 'emperatriz', 'dama']         },
  { a: 'Madrid', b: 'España', c: 'Francia', candidatos: ['París', 'Lyon', 'Berlín', 'Bruselas']             },
  { a: 'perro',  b: 'tierra', c: 'agua',    candidatos: ['pez', 'delfín', 'ballena', 'tiburón']             },
];

function setAnalogy(i) {
  const ex     = analogias[i];
  const inputs = document.querySelectorAll('.cand-inp');
  document.getElementById('anaA').value = ex.a;
  document.getElementById('anaB').value = ex.b;
  document.getElementById('anaC').value = ex.c;
  inputs.forEach((inp, j) => { inp.value = ex.candidatos[j] ?? ''; });
}

async function resolveAnalogy() {
  const wordA      = document.getElementById('anaA').value.trim();
  const wordB      = document.getElementById('anaB').value.trim();
  const wordC      = document.getElementById('anaC').value.trim();
  const candidatos = [...document.querySelectorAll('.cand-inp')]
    .map(i => i.value.trim()).filter(v => v);

  const btn    = document.getElementById('ana-btn');
  const status = document.getElementById('ana-status');
  const result = document.getElementById('ana-result');

  if (!wordA || !wordB || !wordC) {
    status.textContent = 'Rellena los tres términos de la analogía (A, B, C)';
    status.className   = 'status-bar err';
    return;
  }
  if (candidatos.length < 2) {
    status.textContent = 'Escribe al menos 2 candidatos';
    status.className   = 'status-bar err';
    return;
  }

  btn.disabled         = true;
  result.style.display = 'none';
  status.textContent   = `Calculando «${wordA}» − «${wordB}» + «${wordC}» con ${candidatos.length + 3} embeddings…`;
  status.className     = 'status-bar';

  try {
    const res = await fetch('proxy_rag4.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ word_a: wordA, word_b: wordB, word_c: wordC, candidatos })
    });
    const data = await res.json();
    if (data.error) throw new Error(data.error);

    const f        = data.formula;
    const topScore = data.candidatos[0]?.score ?? 0;
    const topPct   = Math.round(topScore * 100);

    document.getElementById('ana-winner').innerHTML =
      `<span style="font-size:13px;color:var(--muted);">«${escHtml(f.a)}» − «${escHtml(f.b)}» + «${escHtml(f.c)}» =</span><br>` +
      `<span style="font-size:26px;font-weight:800;color:var(--c4);">«${escHtml(data.ganador)}»</span>` +
      `<span style="font-size:13px;color:var(--muted);"> · similitud ${topPct}%</span>`;

    document.getElementById('ana-bars').innerHTML = data.candidatos.map((c, i) => {
      const pct    = Math.round(c.score * 100);
      const relPct = topScore > 0 ? Math.round((c.score / topScore) * 100) : 0;
      const isWin  = i === 0;
      const color  = isWin ? 'var(--c4)' : 'rgba(255,255,255,.18)';
      return `<div>
        <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
          <span style="font-size:13px;font-weight:${isWin ? 700 : 400};color:${isWin ? 'var(--c4)' : 'var(--text)'};">
            ${isWin ? '🏆&nbsp;' : `${i + 1}.&nbsp;`}«${escHtml(c.palabra)}»
          </span>
          <span style="font-size:13px;color:var(--muted);font-weight:600;">${pct}%</span>
        </div>
        <div style="height:8px;background:rgba(255,255,255,.07);border-radius:4px;overflow:hidden;">
          <div style="height:100%;width:0%;border-radius:4px;background:${color};transition:width .7s ${i * 120}ms ease;"
               data-target="${relPct}"></div>
        </div>
      </div>`;
    }).join('');

    result.style.display = 'flex';
    setTimeout(() => {
      result.querySelectorAll('[data-target]').forEach(bar => {
        bar.style.width = bar.dataset.target + '%';
      });
    }, 50);

    status.textContent = `Analogía resuelta · ${data.candidatos.length} candidatos · ${new Date().toLocaleTimeString()}`;
    status.className   = 'status-bar ok';

  } catch (e) {
    status.textContent = '⚠️ ' + (e.message || 'Error de conexión');
    status.className   = 'status-bar err';
  } finally {
    btn.disabled = false;
  }
}

/* ── UTILS ───────────────────────────────────── */
function escHtml(str) {
  return String(str)
    .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
    .replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

/* ── AUTO-RESIZE TEXTAREAS ───────────────────── */
document.querySelectorAll('textarea').forEach(ta => {
  ta.addEventListener('input', () => {
    ta.style.height = 'auto';
    ta.style.height = Math.min(ta.scrollHeight, 140) + 'px';
  });
});
</script>
</body>
</html>
