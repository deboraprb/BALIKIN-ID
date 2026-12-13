(() => {
  const currentScript = document.currentScript;
  const API_URL = currentScript?.dataset?.endpoint || "/chatbot/message";
  const CSRF_TOKEN =
    currentScript?.dataset?.csrfToken ||
    document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") ||
    "";
  let previousInteractionId = null;

  function isSafeReportUrl(rawUrl) {
    if (!rawUrl || typeof rawUrl !== "string") return false;
    try {
      const parsed = new URL(rawUrl, window.location.origin);
      return (
        (parsed.protocol === "http:" || parsed.protocol === "https:") &&
        parsed.origin === window.location.origin
      );
    } catch {
      return false;
    }
  }

  function initChatbot() {
    if (document.getElementById("chatbot-container")) return;

    const style = document.createElement("style");
    style.textContent = `
      #chatbot-container {
        --cb-navy: #24334a;
        --cb-gold: #f5bd32;
        --cb-sunshine: #ffd43b;
        --cb-cream: #fff8e7;
        --cb-border: #e8e5dc;
        position: fixed;
        right: 24px;
        bottom: 24px;
        z-index: 99999;
        font-family: var(--font-body, 'IBM Plex Mono', 'Space Mono', monospace);
      }
      #chatbot-toggle {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        padding: 12px 22px;
        border: 1px solid var(--cb-navy);
        border-radius: 9999px;
        background: var(--cb-sunshine);
        color: var(--cb-navy);
        cursor: pointer;
        font-family: var(--font-body, 'IBM Plex Mono', 'Space Mono', monospace);
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        box-shadow: none;
        transition: transform 160ms ease, background-color 160ms ease, border-color 160ms ease;
      }
      #chatbot-toggle:hover {
        transform: translateY(-2px);
        background: var(--cb-gold);
      }
      #chatbot-box {
        display: none;
        width: 390px;
        max-width: calc(100vw - 32px);
        height: 540px;
        max-height: calc(100vh - 40px);
        flex-direction: column;
        overflow: hidden;
        border: 1px solid var(--cb-navy);
        border-radius: 2px;
        background: #fff;
        box-shadow: none;
      }
      #chatbot-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 15px 18px;
        border-bottom: 1px solid var(--cb-border);
        background: var(--cb-cream);
        color: var(--cb-navy);
        font-family: var(--font-heading, 'Plus Jakarta Sans', sans-serif);
        font-size: 15px;
        font-weight: 800;
        letter-spacing: -0.03em;
      }
      #chatbot-header span {
        display: inline-flex;
        align-items: center;
        gap: 10px;
      }
      #chatbot-header span::before {
        display: grid;
        width: 30px;
        height: 30px;
        place-items: center;
        border: 1px solid var(--cb-gold);
        border-radius: 2px;
        background: var(--cb-sunshine);
        color: var(--cb-navy);
        content: "✦";
        font-size: 15px;
      }
      #chatbot-close {
        display: grid;
        width: 32px;
        height: 32px;
        place-items: center;
        border: 1px solid var(--cb-navy) !important;
        border-radius: 9999px;
        background: #fff !important;
        color: var(--cb-navy) !important;
        cursor: pointer;
        font-size: 13px !important;
        transition: background-color 160ms ease, transform 160ms ease;
      }
      #chatbot-close:hover {
        transform: rotate(90deg);
        background: var(--cb-sunshine) !important;
      }
      #chatbot-messages {
        display: flex;
        flex: 1;
        flex-direction: column;
        gap: 10px;
        overflow-y: auto;
        padding: 16px;
        background: #fffdf8;
        scrollbar-color: #d7d2c4 transparent;
        scrollbar-width: thin;
      }
      #chatbot-container .cb-msg {
        max-width: 86%;
        padding: 10px 13px;
        border-radius: 2px;
        font-size: 12.5px;
        line-height: 1.6;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
      }
      #chatbot-container .cb-msg.bot {
        align-self: flex-start;
        border: 1px solid var(--cb-border);
        background: #fff;
        color: var(--cb-navy);
      }
      #chatbot-container .cb-msg.user {
        align-self: flex-end;
        border: 1px solid var(--cb-navy);
        background: var(--cb-navy);
        color: #fff;
      }
      #chatbot-container .cb-cards {
        display: flex;
        width: 94%;
        flex-direction: column;
        align-self: flex-start;
        gap: 10px;
      }
      #chatbot-container .cb-card {
        overflow: hidden;
        border: 1px solid var(--cb-border);
        border-radius: 2px;
        background: #fff;
        box-shadow: none;
      }
      #chatbot-container .cb-card img {
        display: block;
        width: 100%;
        height: 138px;
        background: var(--cb-cream);
        border-bottom: 1px solid var(--cb-border);
        object-fit: cover;
      }
      #chatbot-container .cb-card-body {
        padding: 12px 13px;
      }
      #chatbot-container .cb-badge {
        display: inline-block;
        margin-bottom: 6px;
        padding: 3px 9px;
        border: 1px solid transparent;
        border-radius: 9999px;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
      }
      #chatbot-container .cb-badge.lost {
        border-color: #f4c8ad;
        background: #fff0e8;
        color: #a64b2a;
      }
      #chatbot-container .cb-badge.found {
        border-color: #b7dfc4;
        background: #e8f2ed;
        color: #2f765c;
      }
      #chatbot-container .cb-card-title {
        margin-bottom: 4px;
        color: var(--cb-navy);
        font-family: var(--font-heading, 'Plus Jakarta Sans', sans-serif);
        font-size: 14px;
        font-weight: 700;
        letter-spacing: -0.03em;
        line-height: 1.2;
      }
      #chatbot-container .cb-card-meta {
        margin-bottom: 10px;
        color: #667085;
        font-size: 11px;
      }
      #chatbot-container .cb-card-btn {
        display: inline-block;
        box-sizing: border-box;
        width: 100%;
        padding: 8px 12px;
        border: 1px solid var(--cb-gold);
        border-radius: 9999px;
        background: var(--cb-sunshine);
        color: var(--cb-navy) !important;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        text-align: center;
        text-decoration: none;
        transition: background-color 160ms ease, border-color 160ms ease;
      }
      #chatbot-container .cb-card-btn:hover {
        background: var(--cb-gold);
        border-color: var(--cb-navy);
      }
      #chatbot-quick {
        display: flex;
        gap: 7px;
        overflow-x: auto;
        padding: 10px 12px 8px;
        border-top: 1px solid var(--cb-border);
        background: #fff;
        scrollbar-width: none;
      }
      #chatbot-quick::-webkit-scrollbar {
        display: none;
      }
      #chatbot-container .cb-quick-btn {
        flex-shrink: 0;
        padding: 6px 12px;
        border: 1px solid var(--cb-border);
        border-radius: 9999px;
        background: var(--cb-cream);
        color: var(--cb-navy);
        cursor: pointer;
        font-family: var(--font-body, 'IBM Plex Mono', 'Space Mono', monospace);
        font-size: 10.5px;
        font-weight: 600;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        transition: border-color 160ms ease, background-color 160ms ease;
      }
      #chatbot-container .cb-quick-btn:hover {
        border-color: var(--cb-navy);
        background: #fff1bd;
      }
      #chatbot-input-area {
        display: flex;
        gap: 8px;
        padding: 10px 12px 12px;
        border-top: 1px solid var(--cb-border);
        background: #fff;
      }
      #chatbot-input {
        min-width: 0;
        flex: 1;
        padding: 9px 12px;
        border: 1px solid #d7dbe0;
        border-radius: 2px;
        outline: none;
        background: #fff;
        color: var(--cb-navy);
        font-family: var(--font-body, 'IBM Plex Mono', 'Space Mono', monospace);
        font-size: 12px;
        transition: border-color 160ms ease;
      }
      #chatbot-input:focus {
        border-color: var(--cb-navy);
        outline: 2px solid rgba(255, 212, 59, 0.35);
        outline-offset: 0;
      }
      #chatbot-send-btn {
        padding: 9px 16px;
        border: 1px solid var(--cb-gold);
        border-radius: 9999px;
        background: var(--cb-sunshine);
        color: var(--cb-navy);
        cursor: pointer;
        font-family: var(--font-body, 'IBM Plex Mono', 'Space Mono', monospace);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        transition: background-color 160ms ease, border-color 160ms ease;
      }
      #chatbot-send-btn:hover:not(:disabled) {
        background: var(--cb-gold);
        border-color: var(--cb-navy);
      }
      #chatbot-send-btn:disabled {
        background: #f0f1f3;
        border-color: #d7dbe0;
        color: #707782;
        cursor: not-allowed;
      }
      #chatbot-container button:focus-visible,
      #chatbot-container a:focus-visible {
        outline: 2px solid var(--cb-gold);
        outline-offset: 2px;
      }
      @media (max-width: 480px) {
        #chatbot-container {
          right: 14px;
          bottom: 14px;
        }
        #chatbot-box {
          width: calc(100vw - 28px);
          max-height: calc(100vh - 28px);
          border-radius: 2px;
        }
      }
    `;
    document.head.appendChild(style);

    const container = document.createElement("div");
    container.id = "chatbot-container";
    container.innerHTML = `
      <button id="chatbot-toggle" type="button" aria-label="Buka Asisten BALIKIN-ID">💬 Tanya AI</button>
      <div id="chatbot-box" role="dialog" aria-label="Asisten BALIKIN-ID">
        <div id="chatbot-header">
          <span>Asisten BALIKIN-ID</span>
          <button id="chatbot-close" type="button" aria-label="Tutup chat">✖</button>
        </div>
        <div id="chatbot-messages">
          <div class="cb-msg bot">Halo! Mau cari barang hilang atau temuan apa hari ini? Ketik ciri-cirinya atau pilih tombol cepat di bawah.</div>
        </div>
        <div id="chatbot-quick">
          <button class="cb-quick-btn" type="button" data-q="Tampilkan barang hilang terbaru">🔍 Barang Hilang</button>
          <button class="cb-quick-btn" type="button" data-q="Tampilkan barang temuan terbaru">📦 Barang Temuan</button>
          <button class="cb-quick-btn" type="button" data-q="Berapa total laporan di sistem saat ini?">📊 Statistik</button>
        </div>
        <div id="chatbot-input-area">
          <input type="text" id="chatbot-input" placeholder="Ketik barang / lokasi / warna..." maxlength="1000">
          <button id="chatbot-send-btn" type="button">Kirim</button>
        </div>
      </div>
    `;
    document.body.appendChild(container);

    const box = document.getElementById("chatbot-box");
    const toggleBtn = document.getElementById("chatbot-toggle");
    const closeBtn = document.getElementById("chatbot-close");
    const input = document.getElementById("chatbot-input");
    const sendBtn = document.getElementById("chatbot-send-btn");
    const messagesDiv = document.getElementById("chatbot-messages");

    function toggleChat() {
      const isHidden = box.style.display === "none" || box.style.display === "";
      box.style.display = isHidden ? "flex" : "none";
      toggleBtn.style.display = isHidden ? "none" : "inline-flex";
      if (isHidden) {
        input.focus();
      }
    }

    function addMessage(text, sender) {
      const msgDiv = document.createElement("div");
      msgDiv.className = "cb-msg " + sender;
      msgDiv.textContent = text;
      messagesDiv.appendChild(msgDiv);
      messagesDiv.scrollTop = messagesDiv.scrollHeight;
      return msgDiv;
    }

    function addCards(cards) {
      if (!Array.isArray(cards) || cards.length === 0) return;
      const wrapper = document.createElement("div");
      wrapper.className = "cb-cards";

      cards.forEach((c) => {
        const card = document.createElement("div");
        card.className = "cb-card";

        if (c.photo_url) {
          const img = document.createElement("img");
          img.src = c.photo_url;
          img.alt = c.title || "Foto barang";
          img.onerror = () => { img.style.display = "none"; };
          card.appendChild(img);
        }

        const body = document.createElement("div");
        body.className = "cb-card-body";

        const badge = document.createElement("span");
        const isLost = String(c.type || "").toLowerCase() === "lost";
        badge.className = "cb-badge " + (isLost ? "lost" : "found");
        badge.textContent = isLost ? "Barang Hilang" : "Barang Temuan";
        body.appendChild(badge);

        const title = document.createElement("div");
        title.className = "cb-card-title";
        title.textContent = `#${c.id} - ${c.title || "Tanpa Judul"}`;
        body.appendChild(title);

        const meta = document.createElement("div");
        meta.className = "cb-card-meta";
        const parts = [
          c.category_name ? `Kategori: ${c.category_name}` : null,
          c.color ? `Warna: ${c.color}` : null,
          c.location_area ? `Lokasi: ${c.location_area}` : null,
        ].filter(Boolean);
        meta.textContent = parts.join(" • ");
        body.appendChild(meta);

        if (isSafeReportUrl(c.url)) {
          const btn = document.createElement("a");
          btn.className = "cb-card-btn";
          btn.href = c.url;
          btn.textContent = "Lihat Barang →";
          body.appendChild(btn);
        }

        card.appendChild(body);
        wrapper.appendChild(card);
      });

      messagesDiv.appendChild(wrapper);
      messagesDiv.scrollTop = messagesDiv.scrollHeight;
    }

    async function sendMessage(overrideText) {
      const text = (typeof overrideText === "string" ? overrideText : input.value).trim();
      if (!text) return;

      addMessage(text, "user");
      if (typeof overrideText !== "string") input.value = "";
      input.disabled = true;
      sendBtn.disabled = true;

      const loadingBubble = addMessage("Sedang mencari...", "bot");

      try {
        const headers = {
          "Content-Type": "application/json",
          "Accept": "application/json",
          "X-Requested-With": "XMLHttpRequest",
        };
        if (CSRF_TOKEN) {
          headers["X-CSRF-TOKEN"] = CSRF_TOKEN;
        }

        const response = await fetch(API_URL, {
          method: "POST",
          headers,
          body: JSON.stringify({
            message: text,
            previousInteractionId: previousInteractionId,
          }),
        });

        const data = await response.json();

        if (response.ok) {
          loadingBubble.textContent = data.reply;
          previousInteractionId = data.interactionId;
          addCards(data.cards);
        } else {
          loadingBubble.textContent = data.error || data.message || "Terjadi kesalahan.";
        }
      } catch {
        loadingBubble.textContent = "Gagal terhubung ke server chatbot. Silakan coba lagi.";
      } finally {
        input.disabled = false;
        sendBtn.disabled = false;
        input.focus();
      }
    }

    toggleBtn.addEventListener("click", toggleChat);
    closeBtn.addEventListener("click", toggleChat);
    sendBtn.addEventListener("click", () => sendMessage());
    input.addEventListener("keydown", (e) => {
      if (e.key === "Enter") sendMessage();
    });

    container.querySelectorAll(".cb-quick-btn").forEach((btn) => {
      btn.addEventListener("click", () => sendMessage(btn.dataset.q));
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initChatbot);
  } else {
    initChatbot();
  }
})();
