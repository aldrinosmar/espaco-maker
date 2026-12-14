/* ==========================================================================
   Espaço Maker — script.js
   - Tema claro/escuro (com memória via localStorage)
   - Idioma PT/EN (carrega /lang/pt.json e /lang/en.json)
   - Painel de salas (interruptores sincronizados)
   - Menu mobile
   - Scroll: header discreto + voltar ao topo
   - Modal partilhado (usado pela Galeria e Protocolos)
   ========================================================================== */

window.EM = window.EM || {};

(function () {
  const STORAGE_THEME = "em_theme";
  const STORAGE_LANG = "em_lang";
  const DEFAULT_LANG = "pt";

  let translations = {};

  /* ---------- TEMA ---------- */
  function applyTheme(theme) {
    document.body.setAttribute("data-theme", theme);
    localStorage.setItem(STORAGE_THEME, theme);
  }

  function initTheme() {
    const saved = localStorage.getItem(STORAGE_THEME);
    const prefersLight = window.matchMedia && window.matchMedia("(prefers-color-scheme: light)").matches;
    applyTheme(saved || (prefersLight ? "light" : "dark"));

    document.getElementById("themeToggle").addEventListener("click", () => {
      const current = document.body.getAttribute("data-theme");
      applyTheme(current === "dark" ? "light" : "dark");
    });
  }

  /* ---------- IDIOMA ---------- */
  async function loadLang(lang) {
    const res = await fetch(`lang/${lang}.json`);
    if (!res.ok) throw new Error(`Não foi possível carregar lang/${lang}.json`);
    return res.json();
  }

  function applyTranslations(dict) {
    document.querySelectorAll("[data-i18n]").forEach((el) => {
      const key = el.getAttribute("data-i18n");
      if (dict[key] !== undefined) el.innerHTML = dict[key];
    });
    document.querySelectorAll("[data-i18n-placeholder]").forEach((el) => {
      const key = el.getAttribute("data-i18n-placeholder");
      if (dict[key] !== undefined) el.setAttribute("placeholder", dict[key]);
    });
  }

  async function setLang(lang) {
    try {
      translations = await loadLang(lang);
      applyTranslations(translations);
      document.documentElement.setAttribute("lang", lang === "pt" ? "pt-AO" : "en-GB");
      const currentLabel = document.querySelector("[data-lang-current]");
      if (currentLabel) currentLabel.textContent = lang.toUpperCase();
      localStorage.setItem(STORAGE_LANG, lang);

      // Avisa outras partes da página (ex: galeria.js, protocolos.js) que o idioma mudou
      document.dispatchEvent(new CustomEvent("em:langchanged", { detail: { lang } }));
    } catch (err) {
      console.error(err);
    }
  }

  function initLang() {
    const saved = localStorage.getItem(STORAGE_LANG) || DEFAULT_LANG;
    setLang(saved);

    const toggle = document.getElementById("langToggle");
    if (toggle) {
      toggle.addEventListener("click", () => {
        const current = localStorage.getItem(STORAGE_LANG) || DEFAULT_LANG;
        setLang(current === "pt" ? "en" : "pt");
      });
    }
  }

  /* ---------- MENU MOBILE ---------- */
  function initNav() {
    const navToggle = document.getElementById("navToggle");
    if (navToggle) {
      navToggle.addEventListener("click", () => {
        document.getElementById("navLinks").classList.toggle("open");
      });
    }
  }

  /* ---------- PAINEL DE SALAS (só existe na página principal) ---------- */
  function initRooms() {
    const heroGroup = document.getElementById("heroSwitches");
    const salasGroup = document.getElementById("salasSwitches");

    // Filtra os grupos que realmente existem nesta página — assim,
    // se um deles não existir (ex: o hero já não tem painel próprio),
    // o outro continua a funcionar normalmente.
    const groups = [heroGroup, salasGroup].filter(Boolean);
    if (groups.length === 0) return;
    const details = document.querySelectorAll("[data-room-detail]");

    function setRoom(room) {
      groups.forEach((group) => {
        group.querySelectorAll(".switch").forEach((btn) => {
          btn.classList.toggle("active", btn.dataset.room === room);
        });
      });
      details.forEach((d) => {
        d.classList.toggle("active", d.dataset.roomDetail === room);
      });
    }

    groups.forEach((group) => {
      group.querySelectorAll(".switch").forEach((btn) => {
        btn.addEventListener("click", () => {
          setRoom(btn.dataset.room);
          if (group.id === "heroSwitches") {
            document.getElementById("salas").scrollIntoView({ behavior: "smooth" });
          }
        });
      });
    });

    setRoom("1");
  }

  /* ---------- SCROLL: header discreto + voltar ao topo ---------- */
  function initScrollEffects() {
    const header = document.querySelector("header");
    const backToTop = document.getElementById("backToTop");
    if (!header || !backToTop) return;
    const THRESHOLD = 40;

    function onScroll() {
      header.classList.toggle("scrolled", window.scrollY > THRESHOLD);
      backToTop.classList.toggle("visible", window.scrollY > 480);
    }

    window.addEventListener("scroll", onScroll, { passive: true });
    onScroll();

    backToTop.addEventListener("click", () => {
      window.scrollTo({ top: 0, behavior: "smooth" });
    });
  }

  /* ---------- FORMULÁRIO (exemplo — ligar ao backend depois) ---------- */
  function initForm() {
    const btn = document.getElementById("formSubmit");
    if (!btn) return;
    btn.addEventListener("click", () => {
      const msg =
        (translations && translations.form_alert) ||
        "Formulário de exemplo — este botão será ligado ao backend.";
      alert(msg);
    });
  }

  /* ---------- MODAL PARTILHADO ---------- */
  function initModal() {
    if (document.getElementById("emModal")) return;

    const overlay = document.createElement("div");
    overlay.id = "emModal";
    overlay.className = "modal-overlay";
    overlay.innerHTML = `
      <button class="modal-nav modal-nav-prev" id="emModalPrev" aria-label="Anterior" style="display:none;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
      </button>
      <div class="modal-box" role="dialog" aria-modal="true">
        <button class="modal-close" id="emModalClose" aria-label="Fechar">✕</button>
        <div class="modal-body" id="emModalBody"></div>
      </div>
      <button class="modal-nav modal-nav-next" id="emModalNext" aria-label="Seguinte" style="display:none;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
      </button>
    `;
    document.body.appendChild(overlay);

    let navPrevActual = null;
    let navNextActual = null;

    function close() {
      overlay.classList.remove("open");
      document.getElementById("emModalBody").innerHTML = "";
      document.body.style.overflow = "";
      navPrevActual = null;
      navNextActual = null;
    }

    overlay.addEventListener("click", (e) => {
      if (e.target === overlay) close();
    });
    document.getElementById("emModalClose").addEventListener("click", close);
    document.getElementById("emModalPrev").addEventListener("click", () => navPrevActual && navPrevActual());
    document.getElementById("emModalNext").addEventListener("click", () => navNextActual && navNextActual());

    document.addEventListener("keydown", (e) => {
      if (!overlay.classList.contains("open")) return;
      if (e.key === "Escape") close();
      if (e.key === "ArrowLeft" && navPrevActual) navPrevActual();
      if (e.key === "ArrowRight" && navNextActual) navNextActual();
    });

    window.EM.openModal = function (html, opcoes) {
      opcoes = opcoes || {};
      document.getElementById("emModalBody").innerHTML = html;
      overlay.querySelector(".modal-box").classList.toggle("modal-box-largo", !!opcoes.largo);
      overlay.classList.add("open");
      document.body.style.overflow = "hidden";

      navPrevActual = typeof opcoes.navPrev === "function" ? opcoes.navPrev : null;
      navNextActual = typeof opcoes.navNext === "function" ? opcoes.navNext : null;
      document.getElementById("emModalPrev").style.display = navPrevActual ? "flex" : "none";
      document.getElementById("emModalNext").style.display = navNextActual ? "flex" : "none";
    };
    window.EM.closeModal = close;
  }

  /* ---------- Utilitário: idioma atual, para os scripts das páginas de arquivo ---------- */
  window.EM.getLang = function () {
    return localStorage.getItem(STORAGE_LANG) || DEFAULT_LANG;
  };

  /* ---------- SEPARADOR LATERAL: CIÊNCIA SOBRE RODAS ---------- */
  function initCSRTab() {
    // Não faz sentido mostrar o botão dentro da própria página do CSR.
    if (window.location.pathname.includes("ciencia-sobre-rodas")) return;
    if (document.getElementById("csrTab")) return;

    const tab = document.createElement("a");
    tab.id = "csrTab";
    tab.className = "csr-tab";
    tab.href = "ciencia-sobre-rodas.html";
    tab.innerHTML = `
      <svg class="csr-wheel" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2"/>
        <path d="M12 3v4M12 17v4M3 12h4M17 12h4M5.6 5.6l2.8 2.8M15.6 15.6l2.8 2.8M18.4 5.6l-2.8 2.8M8.4 15.6l-2.8 2.8"/>
      </svg>
      <span data-csr-label>Ciência Sobre Rodas</span>
    `;
    document.body.appendChild(tab);

    atualizarLabelCSR();
  }

  function atualizarLabelCSR() {
    const label = document.querySelector("[data-csr-label]");
    if (!label) return;
    const lang = localStorage.getItem(STORAGE_LANG) || DEFAULT_LANG;
    label.textContent = lang === "pt" ? "Ciência Sobre Rodas" : "Science on Wheels";
  }

  /* ---------- PUBLICAÇÕES: funções partilhadas (index, galeria, protocolos) ---------- */

  window.EM.formatarData = function (iso, lang) {
    const d = new Date(iso + "T00:00:00");
    return d.toLocaleDateString(lang === "pt" ? "pt-AO" : "en-GB", { day: "2-digit", month: "short", year: "numeric" });
  };

  window.EM.limparHtml = function (html) {
    const tmp = document.createElement("div");
    tmp.innerHTML = html;
    return (tmp.textContent || tmp.innerText || "").trim();
  };

  // Encurta um texto para caber numa linha só, sem empurrar o que vier
  // a seguir (ex: os botões "Visualizar"/"Download" ao lado do resumo
  // de um protocolo, ou o título por baixo de uma miniatura da galeria).
  // Só corta se for mesmo preciso — nunca mexe em textos já curtos.
  window.EM.truncar = function (texto, maximo) {
    if (!texto) return "";
    if (texto.length <= maximo) return texto;
    return texto.slice(0, maximo).trim() + "…";
  };

  // Encurta um texto para um número máximo de PALAVRAS (não
  // caracteres) — usado na descrição dos protocolos, para garantir
  // que sobra sempre espaço para a duração e a data aparecerem a
  // seguir, por muito comprida que a descrição original seja.
  window.EM.limitarPalavras = function (texto, numPalavras) {
    if (!texto) return "";
    const palavras = texto.trim().split(/\s+/);
    if (palavras.length <= numPalavras) return texto.trim();
    return palavras.slice(0, numPalavras).join(" ") + "…";
  };

  window.EM.iconeTipo = function (tipo) {
    if (tipo === "video") {
      return `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="5" width="14" height="14" rx="2"/><path d="M17 9l4-2v10l-4-2"/></svg>`;
    }
    return `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="6" width="18" height="14" rx="2"/><circle cx="12" cy="13" r="3.5"/><path d="M9 6l1-2h4l1 2"/></svg>`;
  };

  window.EM.miniaturaItem = function (item) {
    if (item.tipo === "video") {
      return `<img src="https://img.youtube.com/vi/${item.ficheiro}/hqdefault.jpg" alt="" style="width:100%; height:100%; object-fit:cover; border-radius:10px 10px 0 0;">`;
    }
    return `<img src="${item.ficheiro}" alt="" style="width:100%; height:100%; object-fit:cover; border-radius:10px 10px 0 0;">`;
  };

  // Nomes das 2 categorias da Galeria — partilhado entre a grelha,
  // o filtro e o popup.
  window.EM.NOMES_CATEGORIA = {
    em_accao: { pt: "Em Acção", en: "In Action" },
    obra: { pt: "Obra", en: "Finished Work" },
  };

  // Abre o popup de uma publicação de galeria (foto ou vídeo).
  // opcoes.lista + opcoes.indice (opcionais) dão o contexto para as
  // setas de navegação — sem eles, o popup abre sem setas (como
  // acontecia antes desta funcionalidade existir).
  window.EM.abrirGaleria = function (item, lang, opcoes) {
    opcoes = opcoes || {};
    const semSala = opcoes.semSala;
    const lista = opcoes.lista;
    const indice = opcoes.indice;
    const title = item.titulo[lang] || item.titulo.pt;
    const desc = item.descricao[lang] || item.descricao.pt;
    const nomeCategoria = item.categoria ? (window.EM.NOMES_CATEGORIA[item.categoria] || {})[lang] : "";

    const mediaHtml = item.tipo === "video"
      ? `<div class="modal-media" style="padding:0; aspect-ratio:16/9;">
           <iframe width="100%" height="100%" style="border:0; border-radius:10px;"
             src="https://www.youtube.com/embed/${item.ficheiro}"
             title="${title}" allowfullscreen></iframe>
         </div>`
      : `<div class="modal-media" style="padding:0; background:none; border:none;">
           <img src="${item.ficheiro}" alt="${title}" style="width:100%; border-radius:10px; display:block;">
         </div>`;

    let navPrev = null;
    let navNext = null;
    if (Array.isArray(lista) && typeof indice === "number") {
      if (indice > 0) {
        navPrev = () => window.EM.abrirGaleria(lista[indice - 1], lang, { semSala, lista, indice: indice - 1 });
      }
      if (indice < lista.length - 1) {
        navNext = () => window.EM.abrirGaleria(lista[indice + 1], lang, { semSala, lista, indice: indice + 1 });
      }
    }

    window.EM.openModal(`
      ${mediaHtml}
      <div class="modal-text" style="margin-top:20px;">
        <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:10px;">
          ${semSala ? "" : `<span class="room-tag" style="color:var(--room${item.sala}); border-color:var(--room${item.sala});">${lang === "pt" ? "Sala " + item.sala : "Room " + item.sala}</span>`}
          ${nomeCategoria ? `<span class="room-tag" style="color:var(--accent); border-color:var(--accent);">${nomeCategoria}</span>` : ""}
        </div>
        <h3>${title}</h3>
        <div class="rich-text">${desc}</div>
        <p class="modal-date">${window.EM.formatarData(item.data, lang)}</p>
      </div>
    `, { navPrev, navNext });
  };

  // Abre o popup "Visualizar" de um protocolo (PDF embutido).
  window.EM.abrirProtocolo = function (item, lang) {
    const title = item.titulo[lang] || item.titulo.pt;
    const desc = item.descricao[lang] || item.descricao.pt;
    window.EM.openModal(`
      <div class="modal-text">
        <span class="room-tag" style="color:var(--room${item.sala}); border-color:var(--room${item.sala});">${lang === "pt" ? "Sala " + item.sala : "Room " + item.sala}</span>
        <h3>${title}</h3>
        <div class="rich-text">${desc}</div>
      </div>
      <div style="margin-top:20px; border:1px solid var(--line); border-radius:10px; overflow:hidden;">
        <iframe src="${item.ficheiro}" width="100%" height="640" style="border:0; display:block;" title="${title}"></iframe>
      </div>
    `, { largo: true });
  };

  // Nomes dos 3 programas do CCL, para mostrar como etiqueta nos
  // eventos — partilhado entre a página principal e o arquivo.
  window.EM.NOMES_PROGRAMA = {
    ferias_ciencia: { pt: "Férias com Ciência", en: "Science Holidays" },
    luanda_universo: { pt: "De Luanda ao Universo", en: "From Luanda to the Universe" },
    conversas_ciencia: { pt: "Conversas com Ciência", en: "Science Talks" },
  };

  window.EM.formatarDataHora = function (iso, horaInicio, horaFim, lang) {
    const d = new Date(iso + "T00:00:00");
    const dataFmt = d.toLocaleDateString(lang === "pt" ? "pt-AO" : "en-GB", { weekday: "short", day: "2-digit", month: "short", year: "numeric" });
    const horas = horaFim ? `${horaInicio} – ${horaFim}` : horaInicio;
    return `${dataFmt} · ${horas}`;
  };

  // Abre o popup com os detalhes completos de um evento.
  window.EM.abrirEvento = function (item, lang) {
    const title = item.titulo[lang] || item.titulo.pt;
    const desc = item.descricao[lang] || item.descricao.pt;
    const nomePrograma = (window.EM.NOMES_PROGRAMA[item.programa] || {})[lang] || item.programa;

    window.EM.openModal(`
      <div class="modal-media" style="padding:0; background:none; border:none;">
        <img src="${item.foto}" alt="${title}" style="width:100%; border-radius:10px; display:block;">
      </div>
      <div class="modal-text" style="margin-top:20px;">
        <span class="room-tag" style="color:var(--accent); border-color:var(--accent);">${nomePrograma}</span>
        <h3>${title}</h3>
        <p class="modal-date">${window.EM.formatarDataHora(item.data, item.hora_inicio, item.hora_fim, lang)}</p>
        <div class="rich-text">${desc}</div>
      </div>
    `);
  };

  // Vai buscar todos os eventos à API. Devolve sempre um array.
  window.EM.buscarEventos = async function () {
    try {
      const res = await fetch("api/eventos.php");
      const dados = await res.json();
      return dados.eventos || [];
    } catch (err) {
      console.error("Não foi possível carregar os eventos:", err);
      return [];
    }
  };

  // Vai buscar todas as publicações à API. Devolve sempre um array
  // (vazio em caso de erro), nunca deixa a página rebentar.
  window.EM.buscarPublicacoes = async function () {
    try {
      const res = await fetch("api/publicacoes.php");
      const dados = await res.json();
      return dados.publicacoes || [];
    } catch (err) {
      console.error("Não foi possível carregar as publicações:", err);
      return [];
    }
  };

  /* ---------- Contadores animados (faixa de estatísticas) ---------- */

  function animarContadorStat(elemento) {
    const alvo = parseInt(elemento.dataset.alvo, 10) || 0;
    const sufixo = elemento.dataset.sufixo || "";
    const DURACAO_MS = 2600;
    const inicio = performance.now();

    function passo(agora) {
      const progresso = Math.min((agora - inicio) / DURACAO_MS, 1);
      const suavizado = 1 - Math.pow(1 - progresso, 3);
      elemento.textContent = Math.round(suavizado * alvo) + sufixo;
      if (progresso < 1) requestAnimationFrame(passo);
    }
    requestAnimationFrame(passo);
  }

  function initContadoresStats() {
    const zona = document.querySelector(".stats-strip");
    if (!zona || !window.IntersectionObserver) return;
    const numeros = zona.querySelectorAll(".stat-num");

    const observador = new IntersectionObserver((entradas) => {
      entradas.forEach((entrada) => {
        if (!entrada.isIntersecting) return;
        numeros.forEach(animarContadorStat);
        observador.disconnect();
      });
    }, { threshold: 0.4 });

    observador.observe(zona);
  }

  document.addEventListener("DOMContentLoaded", () => {
    initTheme();
    initLang();
    initNav();
    initRooms();
    initForm();
    initScrollEffects();
    initModal();
    initCSRTab();
    initContadoresStats();
  });

  document.addEventListener("em:langchanged", atualizarLabelCSR);
})();
