/* ==========================================================================
   protocolos.js — página de arquivo completo dos protocolos, com paginação.
   As funções de formatação/render partilhadas vivem em script.js (window.EM).
   ========================================================================== */

(function () {
  const ITEMS_PER_PAGE = 6;
  let TODOS_ITENS = [];

  const list = document.getElementById("archiveList");
  const emptyMsg = document.getElementById("archiveEmpty");
  const paginationEl = document.getElementById("pagination");

  function render(page) {
    const lang = window.EM.getLang();
    const start = (page - 1) * ITEMS_PER_PAGE;
    const pageItems = TODOS_ITENS.slice(start, start + ITEMS_PER_PAGE);

    list.innerHTML = "";
    emptyMsg.style.display = TODOS_ITENS.length === 0 ? "block" : "none";

    pageItems.forEach((item) => {
      const title = item.titulo[lang] || item.titulo.pt;
      const desc = window.EM.limitarPalavras(window.EM.limparHtml(item.descricao[lang] || item.descricao.pt), 11);
      const row = document.createElement("div");
      row.className = "proto-row";
      row.innerHTML = `
        <div class="proto-left">
          <span class="proto-tag" style="color:var(--room${item.sala})">${lang === "pt" ? "Sala " + item.sala : "Room " + item.sala}</span>
          <div>
            <div class="proto-title">${title}</div>
            <div class="proto-sub">${desc} · ${item.duracao_min} min · ${window.EM.formatarData(item.data, lang)}</div>
          </div>
        </div>
        <div class="proto-actions">
          <button type="button" class="proto-view">${lang === "pt" ? "Visualizar" : "View"}</button>
          <a href="${item.ficheiro}" class="proto-dl" download>Download ↓</a>
        </div>
      `;
      row.querySelector(".proto-view").addEventListener("click", () => window.EM.abrirProtocolo(item, window.EM.getLang()));
      list.appendChild(row);
    });

    renderPagination(page);
  }

  function renderPagination(current) {
    const totalPages = Math.max(1, Math.ceil(TODOS_ITENS.length / ITEMS_PER_PAGE));
    paginationEl.innerHTML = "";
    if (totalPages <= 1) return;

    for (let p = 1; p <= totalPages; p++) {
      const btn = document.createElement("button");
      btn.className = "page-btn" + (p === current ? " active" : "");
      btn.textContent = p;
      btn.addEventListener("click", () => {
        render(p);
        window.scrollTo({ top: document.querySelector(".archive-content").offsetTop - 90, behavior: "smooth" });
      });
      paginationEl.appendChild(btn);
    }
  }

  async function carregarDados() {
    const publicacoes = await window.EM.buscarPublicacoes();
    TODOS_ITENS = publicacoes.filter((p) => p.tipo === "protocolo");
    render(1);
  }

  document.addEventListener("DOMContentLoaded", carregarDados);
  document.addEventListener("em:langchanged", () => {
    const activeBtn = document.querySelector(".page-btn.active");
    render(activeBtn ? parseInt(activeBtn.textContent, 10) : 1);
  });
})();
