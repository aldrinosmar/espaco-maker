/* ==========================================================================
   csr.js — efeitos próprios da página Ciência Sobre Rodas.

   Fase 1: efeito "odómetro" no título grande.
   Fase 3: Stories em círculo — uma por província (21), ecrã inteiro.
   Carrossel gigante: fotos em ecrã inteiro, entre o título e a Fase 2.
   Fase 2: grelha "Instagram" 4x4 com paginação.

   Corre à parte do sistema de tradução normal (data-i18n): o título
   usa data-odometer-pt / data-odometer-en, para podermos repetir a
   animação sempre que o idioma mudar, em vez de a tradução apagar
   silenciosamente as letras já animadas.
   ========================================================================== */

(function () {
  const CARACTERES_ALEATORIOS = "ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";

  /* --------------------------------------------------------------------
     STORIES — Fase 3
     Populadas a partir de api/csr_publicacoes.php, agrupadas por
     província e limitadas às 5 mais recentes de cada uma (ver
     carregarDadosCSR()). Antes dos dados chegarem, ficam vazias.
     -------------------------------------------------------------------- */
  const PROVINCIAS = [
    "Bengo", "Benguela", "Bié", "Cabinda", "Cuando", "Cuanza Norte", "Cuanza Sul",
    "Cubango", "Cunene", "Huambo", "Huíla", "Icolo e Bengo", "Luanda", "Lunda Norte",
    "Lunda Sul", "Malanje", "Moxico", "Moxico Leste", "Namibe", "Uíge", "Zaire"
  ];

  let STORIES_DADOS = [];
  let CSR_GRID_DADOS = [];
  const MAX_STORIES_POR_PROVINCIA = 5;

  /**
   * Vai buscar as publicações reais do CSR e organiza-as em dois
   * formatos: a lista plana para a grelha (Fase 2), e agrupada por
   * província — só as 5 mais recentes de cada — para as Stories.
   */
  async function carregarDadosCSR() {
    let publicacoes = [];
    try {
      const res = await fetch("api/csr_publicacoes.php");
      const dados = await res.json();
      publicacoes = dados.publicacoes || []; // já vem ordenado, mais recente primeiro
    } catch (err) {
      console.error("Não foi possível carregar as publicações do CSR:", err);
    }

    CSR_GRID_DADOS = publicacoes;

    STORIES_DADOS = PROVINCIAS.map((nomeProvincia, indice) => {
      const sala = (indice % 4) + 1;
      const itensProvincia = publicacoes
        .filter((p) => p.provincia === nomeProvincia)
        .slice(0, MAX_STORIES_POR_PROVINCIA)
        .map((p) => ({
          tipo: p.tipo,
          sala,
          ficheiro: p.ficheiro,
          titulo: p.titulo,
          descricao: p.descricao,
        }));

      const fotoCapa = itensProvincia.find((i) => i.tipo === "foto");

      return {
        capa: fotoCapa ? fotoCapa.ficheiro : null,
        sala,
        nome: { pt: nomeProvincia, en: nomeProvincia },
        itens: itensProvincia,
      };
    });
  }

  function animarLetra(span, letraFinal, atraso) {
    const TROCAS = 14;
    let contagem = 0;

    setTimeout(() => {
      const intervalo = setInterval(() => {
        if (contagem < TROCAS) {
          span.textContent = CARACTERES_ALEATORIOS[Math.floor(Math.random() * CARACTERES_ALEATORIOS.length)];
          contagem++;
        } else {
          span.textContent = letraFinal;
          clearInterval(intervalo);
        }
      }, 80);
    }, atraso);
  }

  function textoActual(elemento) {
    const lang = window.EM.getLang();
    return lang === "pt" ? elemento.dataset.odometerPt : elemento.dataset.odometerEn;
  }

  function prepararOdometro(elemento) {
    const textoFinal = textoActual(elemento);
    elemento.textContent = "";
    elemento.setAttribute("aria-label", textoFinal);

    const ATRASO_ENTRE_LETRAS = 65;

    [...textoFinal].forEach((letra, indice) => {
      if (letra === " ") {
        const espaco = document.createElement("span");
        espaco.className = "espaco";
        espaco.setAttribute("aria-hidden", "true");
        elemento.appendChild(espaco);
        return;
      }

      const span = document.createElement("span");
      span.className = "letra";
      span.setAttribute("aria-hidden", "true");
      span.textContent = letra;
      elemento.appendChild(span);

      animarLetra(span, letra, indice * ATRASO_ENTRE_LETRAS);
    });
  }

  function animarTodos() {
    document.querySelectorAll("[data-odometer-pt]").forEach(prepararOdometro);
  }

  /* ---------- Carrossel gigante (só fotos) ---------- */

  /* ---------- Grelha "Instagram" com paginação (Fase 2) ---------- */

  const ITENS_POR_PAGINA = 18; // 6 colunas x 3 linhas

  function construirCelula(item) {
    const lang = window.EM.getLang();
    const el = document.createElement("button");
    el.type = "button";
    el.className = "csr-grid-item";
    el.setAttribute("aria-label", item.titulo[lang] || item.titulo.pt);
    el.innerHTML = window.EM.miniaturaItem(item) + (item.tipo === "video"
      ? `<span class="csr-grid-play" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg></span>`
      : "");
    el.addEventListener("click", () => {
      window.EM.abrirGaleria(item, lang, { semSala: true, lista: CSR_GRID_DADOS, indice: CSR_GRID_DADOS.indexOf(item) });
    });
    return el;
  }

  function renderGrelha(pagina) {
    const grid = document.getElementById("csrGrid");
    if (!grid) return;

    const inicio = (pagina - 1) * ITENS_POR_PAGINA;
    const itensPagina = CSR_GRID_DADOS.slice(inicio, inicio + ITENS_POR_PAGINA);

    grid.innerHTML = "";
    itensPagina.forEach((item) => grid.appendChild(construirCelula(item)));

    renderPaginacao(pagina);
  }

  function renderPaginacao(actual) {
    const nav = document.getElementById("csrGridPaginacao");
    if (!nav) return;

    const totalPaginas = Math.max(1, Math.ceil(CSR_GRID_DADOS.length / ITENS_POR_PAGINA));
    nav.innerHTML = "";
    if (totalPaginas <= 1) return;

    for (let p = 1; p <= totalPaginas; p++) {
      const btn = document.createElement("button");
      btn.className = "page-btn" + (p === actual ? " active" : "");
      btn.textContent = p;
      btn.addEventListener("click", () => {
        renderGrelha(p);
        document.getElementById("csr-viagens")?.scrollIntoView({ behavior: "smooth", block: "start" });
      });
      nav.appendChild(btn);
    }
  }

  function montarGrelha() {
    renderGrelha(1);
  }

  /* ---------- Stories (Fase 3) ---------- */

  const DURACAO_FOTO_MS = 5000;
  let storyActual = 0;
  let itemActual = 0;
  let temporizador = null;

  // --- Stories já vistas por este visitante (por dispositivo,
  // via localStorage — não é uma conta, é só "este navegador já
  // viu isto"). Guardamos os nomes das províncias já vistas numa
  // única lista, para não criar uma chave por província.
  const CHAVE_STORIES_VISTAS = "csr_stories_vistas";

  function obterStoriesVistas() {
    try {
      const guardado = localStorage.getItem(CHAVE_STORIES_VISTAS);
      return guardado ? JSON.parse(guardado) : [];
    } catch (err) {
      return []; // localStorage indisponível (modo privado, etc.) — degrada sem partir
    }
  }

  function marcarStoryVista(nomeProvincia) {
    try {
      const vistas = obterStoriesVistas();
      if (!vistas.includes(nomeProvincia)) {
        vistas.push(nomeProvincia);
        localStorage.setItem(CHAVE_STORIES_VISTAS, JSON.stringify(vistas));
      }
    } catch (err) {
      // Se o localStorage falhar a gravar (ex: cheio), a funcionalidade
      // simplesmente não "lembra" da próxima vez — não é crítico.
    }
  }

  function iniciaisProvincia(nome) {
    const partes = nome.split(" ").filter((p) => p.toLowerCase() !== "e");
    if (partes.length === 1) return partes[0].slice(0, 2).toUpperCase();
    return (partes[0][0] + partes[partes.length - 1][0]).toUpperCase();
  }

  function montarCirculos() {
    const fila = document.getElementById("csrStoriesFila");
    if (!fila) return;
    fila.innerHTML = "";
    const storiesVistas = obterStoriesVistas();

    STORIES_DADOS.forEach((story, indice) => {
      const lang = window.EM.getLang();
      const nome = story.nome[lang] || story.nome.pt;
      const btn = document.createElement("button");
      btn.type = "button";
      btn.className = "csr-story-circulo" + (storiesVistas.includes(story.nome.pt) ? " vista" : "");
      btn.dataset.nomeProvincia = story.nome.pt;
      btn.style.setProperty("--story-room", `var(--room${story.sala})`);
      const conteudoAnel = story.capa
        ? `<img src="${story.capa}" alt="">`
        : `<span class="csr-story-iniciais">${iniciaisProvincia(nome)}</span>`;
      btn.innerHTML = `
        <span class="csr-story-anel">${conteudoAnel}</span>
        <span class="csr-story-nome">${nome}</span>
      `;
      btn.addEventListener("click", (ev) => {
        if (fila.dataset.arrastou === "1") { ev.preventDefault(); return; }
        abrirStory(indice);
      });
      fila.appendChild(btn);
    });

    ativarArrastoFila(fila);
  }

  function ativarArrastoFila(fila) {
    if (fila.dataset.arrastoAtivo === "1") return;
    fila.dataset.arrastoAtivo = "1";

    let aArrastar = false, xInicio = 0, scrollInicio = 0, moveu = false;

    const iniciar = (x) => {
      aArrastar = true; moveu = false;
      xInicio = x; scrollInicio = fila.scrollLeft;
      fila.dataset.arrastou = "0";
      fila.classList.add("csr-stories-arrastando");
    };
    const mover = (x) => {
      if (!aArrastar) return;
      const delta = x - xInicio;
      if (Math.abs(delta) > 4) moveu = true;
      fila.scrollLeft = scrollInicio - delta;
    };
    const terminar = () => {
      if (!aArrastar) return;
      aArrastar = false;
      fila.classList.remove("csr-stories-arrastando");
      if (moveu) fila.dataset.arrastou = "1";
    };

    fila.addEventListener("mousedown", (ev) => { iniciar(ev.pageX); ev.preventDefault(); });
    window.addEventListener("mousemove", (ev) => mover(ev.pageX));
    window.addEventListener("mouseup", terminar);
    fila.addEventListener("mouseleave", terminar);

    fila.addEventListener("touchstart", (ev) => iniciar(ev.touches[0].pageX), { passive: true });
    fila.addEventListener("touchmove", (ev) => mover(ev.touches[0].pageX), { passive: true });
    fila.addEventListener("touchend", terminar);

    fila.addEventListener("wheel", (ev) => {
      if (ev.deltaY === 0) return;
      fila.scrollLeft += ev.deltaY;
      ev.preventDefault();
    }, { passive: false });
  }

  function montarBarras() {
    const zona = document.getElementById("csrStoryBarras");
    const total = STORIES_DADOS[storyActual].itens.length;
    zona.innerHTML = "";
    for (let i = 0; i < total; i++) {
      const barra = document.createElement("div");
      barra.className = "csr-story-barra";
      barra.innerHTML = `<div class="csr-story-barra-fill" data-indice="${i}"></div>`;
      zona.appendChild(barra);
    }
  }

  function pararTemporizador() {
    if (temporizador) { clearTimeout(temporizador); temporizador = null; }
    document.querySelectorAll(".csr-story-barra-fill").forEach((f) => {
      f.style.transition = "none";
      f.style.width = f.dataset.estado === "feito" ? "100%" : "0%";
    });
  }

  function tocarItemActual() {
    const media = document.getElementById("csrStoryMedia");
    const legenda = document.getElementById("csrStoryLegenda");
    const lang = window.EM.getLang();
    const item = STORIES_DADOS[storyActual].itens[itemActual];

    document.querySelectorAll(".csr-story-barra-fill").forEach((f) => {
      const i = Number(f.dataset.indice);
      f.style.transition = "none";
      if (i < itemActual) { f.dataset.estado = "feito"; f.style.width = "100%"; }
      else if (i > itemActual) { f.dataset.estado = "vazio"; f.style.width = "0%"; }
      else { f.dataset.estado = "actual"; f.style.width = "0%"; }
    });

    media.innerHTML = "";
    let duracao = DURACAO_FOTO_MS;

    if (item.tipo === "video") {
      const iframe = document.createElement("iframe");
      iframe.src = `https://www.youtube.com/embed/${item.ficheiro}?autoplay=1&mute=1&controls=0&modestbranding=1&playsinline=1&enablejsapi=1`;
      iframe.allow = "autoplay; encrypted-media";
      iframe.className = "csr-story-frame";
      media.appendChild(iframe);
      duracao = 12000;
    } else {
      const img = document.createElement("img");
      img.src = item.ficheiro;
      img.alt = "";
      media.appendChild(img);
    }

    legenda.textContent = item.titulo[lang] || item.titulo.pt;

    requestAnimationFrame(() => {
      const fillActual = document.querySelector(`.csr-story-barra-fill[data-indice="${itemActual}"]`);
      if (fillActual) {
        fillActual.style.transition = `width ${duracao}ms linear`;
        fillActual.style.width = "100%";
      }
    });

    temporizador = setTimeout(avancar, duracao);
  }

  function avancar() {
    const total = STORIES_DADOS[storyActual].itens.length;
    if (itemActual < total - 1) {
      itemActual++;
      tocarItemActual();
    } else if (storyActual < STORIES_DADOS.length - 1) {
      abrirStory(storyActual + 1);
    } else {
      fecharStory();
    }
  }

  function recuar() {
    if (itemActual > 0) {
      itemActual--;
      tocarItemActual();
    } else if (storyActual > 0) {
      abrirStory(storyActual - 1, true);
    }
  }

  function abrirStory(indice, aoFundo) {
    pararTemporizador();
    storyActual = indice;
    itemActual = aoFundo ? STORIES_DADOS[indice].itens.length - 1 : 0;
    document.getElementById("csrStoryOverlay").classList.add("aberta");
    document.body.style.overflow = "hidden";
    montarBarras();
    tocarItemActual();

    // Marca como vista já ao abrir (não só ao chegar ao fim) — é
    // assim que o Instagram também funciona, "vista" significa
    // "abriu", não "viu tudo até ao fim".
    const nomeProvincia = STORIES_DADOS[indice].nome.pt;
    marcarStoryVista(nomeProvincia);
    const circulo = document.querySelector(`.csr-story-circulo[data-nome-provincia="${nomeProvincia}"]`);
    if (circulo) circulo.classList.add("vista");
  }

  function fecharStory() {
    pararTemporizador();
    document.getElementById("csrStoryOverlay").classList.remove("aberta");
    document.getElementById("csrStoryMedia").innerHTML = "";
    document.body.style.overflow = "";
  }

  function prepararViewer() {
    const overlay = document.getElementById("csrStoryOverlay");
    if (!overlay) return;

    document.getElementById("csrStoryFechar")?.addEventListener("click", fecharStory);
    document.getElementById("csrStoryAnterior")?.addEventListener("click", recuar);
    document.getElementById("csrStorySeguinte")?.addEventListener("click", avancar);

    overlay.addEventListener("click", (ev) => {
      if (ev.target.closest(".csr-story-controlo") || ev.target.closest(".csr-story-topo")) return;
      const largura = overlay.clientWidth;
      if (ev.clientX < largura * 0.35) recuar();
      else avancar();
    });

    document.addEventListener("keydown", (ev) => {
      if (!overlay.classList.contains("aberta")) return;
      if (ev.key === "ArrowLeft") recuar();
      if (ev.key === "ArrowRight") avancar();
      if (ev.key === "Escape") fecharStory();
    });
  }

  /* ---------- Contadores animados (secção "Ciência sem paredes") ---------- */

  function animarContador(elemento) {
    const alvo = parseInt(elemento.dataset.alvo, 10) || 0;
    const sufixo = elemento.dataset.sufixo || "";
    const DURACAO_MS = 1400;
    const inicio = performance.now();

    function passo(agora) {
      const progresso = Math.min((agora - inicio) / DURACAO_MS, 1);
      const suavizado = 1 - Math.pow(1 - progresso, 3);
      elemento.textContent = Math.round(suavizado * alvo) + sufixo;
      if (progresso < 1) requestAnimationFrame(passo);
    }
    requestAnimationFrame(passo);
  }

  function prepararContadores() {
    const zona = document.getElementById("csrContadores");
    if (!zona || !window.IntersectionObserver) return;
    const numeros = zona.querySelectorAll(".csr-contador-num");

    const observador = new IntersectionObserver((entradas) => {
      entradas.forEach((entrada) => {
        if (!entrada.isIntersecting) return;
        numeros.forEach(animarContador);
        observador.disconnect();
      });
    }, { threshold: 0.4 });

    observador.observe(zona);
  }

  /* ---------- Mapa interactivo (SVG das províncias) ---------- */

  async function montarMapa() {
    const container = document.getElementById("csrMapaContainer");
    if (!container) return;

    try {
      const res = await fetch("img/mapa-angola.svg");
      const svgTexto = await res.text();
      container.innerHTML = svgTexto;
    } catch (err) {
      console.error("Não foi possível carregar o mapa:", err);
      container.innerHTML = `<div class="csr-map-loading">Não foi possível carregar o mapa.</div>`;
      return;
    }

    const provincias = container.querySelectorAll(".csr-provincia");

    provincias.forEach((provincia) => {
      const nomeProvincia = provincia.dataset.provincia;
      const indiceStory = STORIES_DADOS.findIndex(
        (s) => (s.nome.pt || s.nome) === nomeProvincia
      );
      const semConteudo = indiceStory === -1 || !STORIES_DADOS[indiceStory].itens.length;

      if (semConteudo) {
        provincia.classList.add("csr-provincia-vazia");
      }

      function activar() {
        if (indiceStory === -1) return;
        abrirStory(indiceStory);
      }

      provincia.addEventListener("click", activar);
      provincia.addEventListener("keydown", (ev) => {
        if (ev.key === "Enter" || ev.key === " ") {
          ev.preventDefault();
          activar();
        }
      });
    });
  }

  /* ---------- Rabiscos científicos decorativos (protótipo) ---------- */
  async function montarRabiscos() {
    const container = document.getElementById("csrRabiscos");
    if (!container) return;
    try {
      const res = await fetch("img/rabiscos-cientificos.svg");
      container.innerHTML = await res.text();
    } catch (err) {
      console.error("Não foi possível carregar os rabiscos:", err);
    }
  }

  document.addEventListener("DOMContentLoaded", async () => {
    animarTodos();
    prepararViewer();
    prepararContadores();
    montarRabiscos();

    // Espera que as publicações reais cheguem da API antes de tentar
    // desenhar a grelha, os círculos das Stories e o mapa — todos
    // dependem de STORIES_DADOS/CSR_GRID_DADOS já estarem preenchidos.
    await carregarDadosCSR();

    montarGrelha();
    montarCirculos();
    montarMapa();
  });
  document.addEventListener("em:langchanged", () => {
    animarTodos();
    montarCirculos();

    // Mantém a página onde a pessoa estava, em vez de a atirar de
    // volta para a página 1 só por ter trocado de idioma.
    const botaoActivo = document.querySelector("#csrGridPaginacao .page-btn.active");
    renderGrelha(botaoActivo ? parseInt(botaoActivo.textContent, 10) : 1);
  });
})();
