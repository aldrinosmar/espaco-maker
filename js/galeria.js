/* ==========================================================================
   galeria.js — página de arquivo completo (fotos e vídeos), com paginação
   e filtro por categoria (Tudo / Em Acção / Obra).
   As funções de formatação/render partilhadas vivem em script.js (window.EM).
   ========================================================================== */

(function () {
  const ITEMS_PER_PAGE = 8;
  let TODOS_ITENS = [];
  let filtroActual = "tudo";

  const grid = document.getElementById("archiveGrid");
  const emptyMsg = document.getElementById("archiveEmpty");
  const paginationEl = document.getElementById("pagination");
  const filtrosEl = document.getElementById("galFiltros");

  function itensFiltrados() {
    if (filtroActual === "tudo") return TODOS_ITENS;
    return TODOS_ITENS.filter((item) => item.categoria === filtroActual);
  }

  function render(page) {
    const lang = window.EM.getLang();
    const itens = itensFiltrados();
    const start = (page - 1) * ITEMS_PER_PAGE;
    const pageItems = itens.slice(start, start + ITEMS_PER_PAGE);

    grid.innerHTML = "";
    emptyMsg.style.display = itens.length === 0 ? "block" : "none";

    pageItems.forEach((item) => {
      const el = document.createElement("button");
      el.type = "button";
      el.className = "gal-item gal-item-real";
      el.style.borderColor = `var(--room${item.sala})`;
      el.style.padding = "0";
      el.style.overflow = "hidden";
      el.innerHTML = `
        <div style="width:100%; height:70%;">${window.EM.miniaturaItem(item)}</div>
        <div style="padding:10px; display:flex; align-items:center; gap:6px; width:100%;">
          ${window.EM.iconeTipo(item.tipo)}
          <span style="text-align:left;">${(item.titulo[lang] || item.titulo.pt)}</span>
        </div>
      `;
      el.addEventListener("click", () => {
        const listaActual = itensFiltrados();
        window.EM.abrirGaleria(item, window.EM.getLang(), { lista: listaActual, indice: listaActual.indexOf(item) });
      });
      grid.appendChild(el);
    });

    renderPagination(page);
  }

  function renderPagination(current) {
    const totalPages = Math.max(1, Math.ceil(itensFiltrados().length / ITEMS_PER_PAGE));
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

  function activarFiltros() {
    if (!filtrosEl) return;
    filtrosEl.querySelectorAll(".filtro-btn").forEach((btn) => {
      btn.addEventListener("click", () => {
        filtroActual = btn.dataset.filtro;
        filtrosEl.querySelectorAll(".filtro-btn").forEach((b) => b.classList.toggle("active", b === btn));
        render(1); // volta sempre à primeira página ao trocar de filtro
      });
    });
  }

  async function carregarDados() {
    const publicacoes = await window.EM.buscarPublicacoes();
    TODOS_ITENS = publicacoes.filter((p) => p.tipo === "foto" || p.tipo === "video");
    activarFiltros();
    render(1);
  }

  document.addEventListener("DOMContentLoaded", carregarDados);
  document.addEventListener("em:langchanged", () => {
    const activeBtn = document.querySelector(".page-btn.active");
    render(activeBtn ? parseInt(activeBtn.textContent, 10) : 1);
  });
})();
