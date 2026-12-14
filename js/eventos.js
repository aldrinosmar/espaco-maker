/* ==========================================================================
   eventos.js — página de arquivo completo dos eventos, com paginação.
   As funções de formatação/render partilhadas vivem em script.js (window.EM).
   Mostra TODOS os eventos, incluindo passados — ordenados do mais
   próximo para o mais distante, tal como a api/eventos.php já devolve.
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
      const nomePrograma = (window.EM.NOMES_PROGRAMA[item.programa] || {})[lang] || item.programa;
      const titulo = item.titulo[lang] || item.titulo.pt;
      const desc = item.descricao[lang] || item.descricao.pt;

      const card = document.createElement("button");
      card.type = "button";
      card.className = "evento-card";
      card.innerHTML = `
        <div class="evento-card-foto"><img src="${item.foto}" alt="" loading="lazy"></div>
        <div class="evento-card-corpo">
          <span class="evento-card-programa">${nomePrograma}</span>
          <div class="evento-card-titulo">${titulo}</div>
          <div class="evento-card-data">${window.EM.formatarDataHora(item.data, item.hora_inicio, item.hora_fim, lang)}</div>
          <div class="evento-card-desc">${desc}</div>
        </div>
      `;
      card.addEventListener("click", () => window.EM.abrirEvento(item, lang));
      list.appendChild(card);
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
    TODOS_ITENS = await window.EM.buscarEventos();
    render(1);
  }

  document.addEventListener("DOMContentLoaded", carregarDados);
  document.addEventListener("em:langchanged", () => {
    const activeBtn = document.querySelector(".page-btn.active");
    render(activeBtn ? parseInt(activeBtn.textContent, 10) : 1);
  });
})();
