<?php
session_start();

if (!isset($_SESSION['txataren_mezuak'])) {
    $_SESSION['txataren_mezuak'] = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Txatbota</title>

  <style>
    :root{
      --blue:#1e73ff;
      --panel:#3f5665;
      --bot:#e9ecef;
      --text:#0f172a;
      --muted:#64748b;
      --border:#cbd5e1;
      --page:#f3f5f7;
    }

    *{ box-sizing:border-box; }

    body{
      margin:0;
      font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      background: var(--page);
      color: var(--text);
      display:flex;
      justify-content:center;
      padding:22px 12px;
    }

    .app{
      width: 760px;
      max-width: 100%;
    }

    /* Header */
    .header{
      display:flex;
      align-items:center;
      justify-content:center;
      gap:12px;
      margin-bottom:14px;
    }

    .logo{
      width:44px;
      height:44px;
      border-radius:10px;
      background: linear-gradient(135deg, #cfe5ff, #ffffff);
      display:flex;
      align-items:center;
      justify-content:center;
      border: 1px solid var(--border);
      box-shadow: 0 2px 10px rgba(15,23,42,.08);
      overflow:hidden;
    }

    /* iconito simple (sin imágenes externas) */
    .logo svg{ width:28px; height:28px; }

    .title{
      font-size:42px;
      line-height:1;
      font-weight:800;
      color: var(--blue);
      letter-spacing: .2px;
    }

    /* Chat shell */
    .shell{
      border-radius: 12px;
      overflow:hidden;
      border: 1px solid var(--border);
      background: #ffffff;
      box-shadow: 0 6px 24px rgba(15,23,42,.08);
    }

    .chat-area{
      background: var(--panel);
      padding: 18px;
      min-height: 360px;
      max-height: 520px;
      overflow:auto;
    }

    .bubble{
      max-width: 78%;
      padding: 12px 14px;
      border-radius: 12px;
      margin: 8px 0;
      white-space: pre-wrap;
      word-wrap: break-word;
    }

    /* user: derecha azul */
    .bubble.user{
      margin-left:auto;
      background: var(--blue);
      color: #fff;
      border-top-right-radius: 18px;
    }

    /* bot: izquierda gris */
    .bubble.bot{
      margin-right:auto;
      background: var(--bot);
      color: #111827;
      border-top-left-radius: 18px;
    }

    .bubble.thinking{
      opacity:.75;
      font-style: italic;
    }

    /* input bar */
    .inputbar{
      display:flex;
      gap:12px;
      padding: 14px;
      background:#fff;
      border-top: 1px solid var(--border);
      align-items:center;
    }

    .inputbar input{
      flex:1;
      height: 44px;
      border-radius: 8px;
      border: 1px solid var(--border);
      padding: 0 12px;
      font-size:16px;
      outline:none;
    }

    .inputbar input:focus{
      border-color:#7aa9ff;
      box-shadow: 0 0 0 3px rgba(30,115,255,.15);
    }

    .btn{
      height:44px;
      padding: 0 18px;
      border: none;
      border-radius: 8px;
      font-weight:700;
      cursor:pointer;
    }

    .btn.primary{
      background: var(--blue);
      color:#fff;
    }

    .btn.ghost{
      background:#eef2ff;
      color:#1d4ed8;
    }

    .btn:disabled{
      opacity:.6;
      cursor:not-allowed;
    }

    .status{
      margin: 0 0 10px 2px;
      font-size: 14px;
      color: var(--muted);
      min-height: 18px;
    }

    .status.error{
      color: #b00000;
      font-weight: 700;
    }
  </style>
</head>
<body>

<div class="app">
  <div class="header">
    <div class="logo" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none">
        <path d="M6.5 12.2c.3-2.4 2.3-4.2 4.8-4.2h1.4c2.6 0 4.7 2 4.9 4.5.2 2.7-1.9 4.9-4.6 4.9H11c-2.7 0-4.8-2.3-4.5-5.2Z" fill="#1e73ff" opacity=".85"/>
        <path d="M7.5 10.5c-1.8 0-3.2 1.2-3.2 2.8S5.7 16 7.5 16" stroke="#1e73ff" stroke-width="1.6" stroke-linecap="round"/>
        <circle cx="10.2" cy="12.1" r="0.9" fill="#0b3ea8"/>
        <circle cx="14.2" cy="12.1" r="0.9" fill="#0b3ea8"/>
      </svg>
    </div>
    <div class="title">Txatbota</div>
  </div>

  <div class="status" id="status"></div>

  <div class="shell">
    <div class="chat-area" id="chatbox">
      <?php foreach ($_SESSION['txataren_mezuak'] as $msg): ?>
        <?php if ($msg['role'] === 'user'): ?>
          <div class="bubble user"><?= nl2br(htmlspecialchars($msg['content'])) ?></div>
        <?php else: ?>
          <div class="bubble bot"><?= nl2br(htmlspecialchars($msg['content'])) ?></div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>

    <form class="inputbar" id="chatForm" autocomplete="off">
      <input type="text" id="mezua" name="mezua" maxlength="500" placeholder="Zer jakin nahi duzu?">
      <button class="btn primary" type="submit" id="sendBtn">Bidali</button>
      <button class="btn ghost" type="button" id="clearBtn">Garbitu</button>
    </form>
  </div>
</div>

<script>
  const form = document.getElementById('chatForm');
  const input = document.getElementById('mezua');
  const chatbox = document.getElementById('chatbox');
  const statusBox = document.getElementById('status');
  const sendBtn = document.getElementById('sendBtn');
  const clearBtn = document.getElementById('clearBtn');

  function escapeHtml(str) {
    return String(str)
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;")
      .replaceAll("'", "&#039;");
  }

  function setStatus(text, isError=false){
    statusBox.className = 'status' + (isError ? ' error' : '');
    statusBox.textContent = text || '';
  }

  function addBubble(role, text, extraClass=''){
    const div = document.createElement('div');
    div.className = `bubble ${role} ${extraClass}`.trim();
    div.innerHTML = escapeHtml(text).replaceAll("\n","<br>");
    chatbox.appendChild(div);
    div.scrollIntoView({behavior:'smooth', block:'end'});
    return div;
  }

  async function clearChat(){
    setStatus('');
    sendBtn.disabled = true;
    clearBtn.disabled = true;

    try{
      const res = await fetch('chat_api.php', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({action:'clear'})
      });
      const data = await res.json();
      if(!data.ok) throw new Error(data.error || 'Errore ezezaguna');

      chatbox.innerHTML = '';
      input.value = '';
      setStatus('Elkarrizketa garbitu da');
    } catch(e){
      setStatus(e.message, true);
    } finally{
      sendBtn.disabled = false;
      clearBtn.disabled = false;
      input.focus();
    }
  }

  clearBtn.addEventListener('click', clearChat);

  form.addEventListener('submit', async (e)=>{
    e.preventDefault();
    setStatus('');

    const text = input.value.trim();
    if(!text){
      setStatus('Mesedez, sartu mezua.', true);
      return;
    }
    if(text.length > 500){
      setStatus('Mezua luzeegia da (max 500).', true);
      return;
    }

    // user instant
    addBubble('user', text);

    // thinking bubble
    const thinking = addBubble('bot', 'pentsatzen...', 'thinking');

    sendBtn.disabled = true;
    clearBtn.disabled = true;
    input.value = '';

    try{
      const res = await fetch('chat_api.php', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({mezua:text})
      });
      const data = await res.json();

      if(!data.ok){
        thinking.classList.remove('thinking');
        thinking.innerHTML = `<span style="color:#b00000; font-weight:700;">${escapeHtml(data.error || 'Errore ezezaguna')}</span>`;
        return;
      }

      thinking.classList.remove('thinking');
      thinking.innerHTML = escapeHtml(data.bot).replaceAll("\n","<br>");
    } catch(err){
      thinking.classList.remove('thinking');
      thinking.innerHTML = `<span style="color:#b00000; font-weight:700;">${escapeHtml(err.message)}</span>`;
    } finally{
      sendBtn.disabled = false;
      clearBtn.disabled = false;
      input.focus();
    }
  });

  // auto-scroll al final al cargar
  if (chatbox.lastElementChild) {
    chatbox.lastElementChild.scrollIntoView({behavior:'auto', block:'end'});
  }
</script>

</body>
</html>
