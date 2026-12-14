/* ==========================================================================
   inicio.js — mostra as publicações mais recentes na página principal
   (Galeria e Protocolos), com o mesmo comportamento das páginas de
   arquivo completo, mas sem paginação (só uma amostra).
   ========================================================================== */

(function () {
  const AMOSTRA_GALERIA = 8;
  const AMOSTRA_PROTOCOLOS = 4;

  function renderGaleria(itens) {
    const grid = document.getElementById("galGrid");
    if (!grid) return;
    const lang = window.EM.getLang();

    if (itens.length === 0) return; // mantém os marcadores de exemplo já no HTML

    grid.innerHTML = "";
    const amostra = itens.slice(0, AMOSTRA_GALERIA);
    amostra.forEach((item, indice) => {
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
          <span style="text-align:left;">${window.EM.truncar(item.titulo[lang] || item.titulo.pt, 34)}</span>
        </div>
      `;
      el.addEventListener("click", () => window.EM.abrirGaleria(item, window.EM.getLang(), { lista: amostra, indice }));
      grid.appendChild(el);
    });
  }

  function renderProtocolos(itens) {
    const list = document.getElementById("protoList");
    if (!list) return;
    const lang = window.EM.getLang();

    if (itens.length === 0) return; // mantém os marcadores de exemplo já no HTML

    list.innerHTML = "";
    itens.slice(0, AMOSTRA_PROTOCOLOS).forEach((item) => {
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
  }

  /* --------------------------------------------------------------------
     GRELHA DE CARTÕES — ACTIVIDADES TRANSVERSAIS
     Já não são dados fixos no código: vêm do atividades.json através
     da api/atividades.php, geridos no painel de administração
     (secção "Actividades transversais"). Sem autoplay nem carrossel —
     mostra-se tudo de uma vez, como o "Learning Resources" do
     Exploratorium.
     -------------------------------------------------------------------- */

  async function buscarAtividades() {
    try {
      const res = await fetch("api/atividades.php");
      const dados = await res.json();
      return dados.atividades || [];
    } catch (err) {
      console.error("Não foi possível carregar as actividades:", err);
      return [];
    }
  }

  let ATIVIDADES_DADOS = [];

  async function montarGrelhaAtividades() {
    const grid = document.getElementById("ativGrid");
    if (!grid) return;

    if (ATIVIDADES_DADOS.length === 0) {
      ATIVIDADES_DADOS = await buscarAtividades();
    }

    const lang = window.EM.getLang();
    grid.innerHTML = "";

    ATIVIDADES_DADOS.forEach((item) => {
      const card = document.createElement("div");
      card.className = "ativ-card";
      card.innerHTML = `
        <div class="ativ-card-foto"><img src="${item.foto}" alt="" loading="lazy"></div>
        <div class="ativ-card-legenda">${item.tag[lang] || item.tag.pt}</div>
      `;
      grid.appendChild(card);
    });
  }

  /* --------------------------------------------------------------------
     EVENTOS — "O que vai acontecer?"
     Mostra só os próximos 3 eventos (data igual ou depois de hoje).
     Se não houver nenhum evento futuro, mostra os 3 mais recentes
     passados em vez de ficar vazio — para a secção nunca aparecer
     em branco só porque a agenda está temporariamente sem nada
     marcado à frente.
     -------------------------------------------------------------------- */

  let EVENTOS_DADOS = [];

  function construirCartaoEvento(item, lang) {
    const card = document.createElement("button");
    card.type = "button";
    card.className = "evento-card";
    const nomePrograma = (window.EM.NOMES_PROGRAMA[item.programa] || {})[lang] || item.programa;
    const titulo = item.titulo[lang] || item.titulo.pt;
    const desc = item.descricao[lang] || item.descricao.pt;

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
    return card;
  }

  async function montarEventosPrincipal() {
    const lista = document.getElementById("eventosLista");
    if (!lista) return;

    if (EVENTOS_DADOS.length === 0) {
      EVENTOS_DADOS = await window.EM.buscarEventos();
    }

    const lang = window.EM.getLang();
    const hoje = new Date().toISOString().slice(0, 10);
    const futuros = EVENTOS_DADOS.filter((e) => e.data >= hoje);
    const paraMostrar = (futuros.length > 0 ? futuros : [...EVENTOS_DADOS].reverse()).slice(0, 3);

    lista.innerHTML = "";

    if (paraMostrar.length === 0) {
      lista.innerHTML = `<p class="eventos-vazio">${lang === "pt" ? "Sem eventos marcados de momento." : "No events scheduled at the moment."}</p>`;
      return;
    }

    paraMostrar.forEach((item) => lista.appendChild(construirCartaoEvento(item, lang)));
  }


  function definirFundoHero(publicacoes) {
    const heroBg = document.getElementById("heroBg");
    if (!heroBg) return;

    // As publicações já vêm ordenadas da mais recente para a mais
    // antiga (é a API que trata disso) — por isso a primeira foto
    // que encontrarmos na lista é sempre a mais recente.
    const fotoRecente = publicacoes.find((p) => p.tipo === "foto");
    if (!fotoRecente) return; // sem fotos ainda: fica o fundo escuro simples

    heroBg.style.backgroundImage = `url('${fotoRecente.ficheiro}')`;
  }

  let PUBLICACOES = [];

  async function carregarDados() {
    PUBLICACOES = await window.EM.buscarPublicacoes();
    definirFundoHero(PUBLICACOES);
    renderGaleria(PUBLICACOES.filter((p) => p.tipo === "foto" || p.tipo === "video"));
    renderProtocolos(PUBLICACOES.filter((p) => p.tipo === "protocolo"));
  }

  /* ---------- Rabiscos científicos decorativos (secção Sobre) ---------- */
  async function montarRabiscosSobre() {
    const container = document.getElementById("sobreRabiscos");
    if (!container) return;
    try {
      const res = await fetch("img/rabiscos-cientificos.svg");
      container.innerHTML = await res.text();
    } catch (err) {
      console.error("Não foi possível carregar os rabiscos:", err);
    }
  }

  /* ---------- Título do hero: efeito de dactilografia ----------
     Corre depois da tradução já ter posto o texto certo no h1 (ouve
     o evento em:langchanged, que dispara também no carregamento
     inicial). Em vez de só revelar letras, simula escrita a sério:
     ritmo irregular, e de vez em quando "engana-se" numa letra,
     pausa, apaga, e escreve a certa — antes de continuar. */
  function animarEscritaHero() {
    const h1 = document.querySelector(".hero h1");
    if (!h1) return;

    // Lê a estrutura actual do h1 (já traduzida) para uma lista de
    // {char, em}, sem perder o destaque a cor do <em> — assim
    // sabemos, para cada letra, se pertence à palavra em destaque.
    const tokens = [];
    function extrair(no, dentroEm) {
      if (no.nodeType === Node.TEXT_NODE) {
        [...no.textContent].forEach((c) => tokens.push({ char: c, em: dentroEm }));
      } else if (no.nodeType === Node.ELEMENT_NODE) {
        const emAgora = dentroEm || no.tagName === "EM";
        [...no.childNodes].forEach((filho) => extrair(filho, emAgora));
      }
    }
    [...h1.childNodes].forEach((no) => extrair(no, false));

    // Mede a largura que a frase final vai ocupar (com a fonte/tamanho
    // actuais) e fixa essa largura no h1 desde já. Assim o h1 fica
    // centrado na página como um bloco parado, e o texto lá dentro
    // cresce sempre da esquerda para a direita — sem recuar nem
    // "arrastar" a cada letra, porque a caixa já não muda de tamanho
    // enquanto escreve.
    function medirLarguraTexto(elemento, texto) {
      const cs = getComputedStyle(elemento);
      const canvas = medirLarguraTexto._canvas || (medirLarguraTexto._canvas = document.createElement("canvas"));
      const ctx = canvas.getContext("2d");
      ctx.font = `${cs.fontWeight} ${cs.fontSize} ${cs.fontFamily}`;
      const espacoLetras = parseFloat(cs.letterSpacing) || 0;
      return ctx.measureText(texto).width + espacoLetras * Math.max(texto.length - 1, 0);
    }

    const textoCompleto = tokens.map((t) => t.char).join("");

    function fixarLargura() {
      const largura = medirLarguraTexto(h1, textoCompleto);
      h1.style.width = Math.ceil(largura) + 4 + "px"; // +4px de folga para o cursor
    }
    fixarLargura();

    // O tamanho da letra muda com a largura do ecrã (clamp no CSS) —
    // se a janela for redimensionada, refaz-se a medição.
    window.addEventListener("resize", fixarLargura);

    function escapar(c) {
      return c.replace(/[&<>]/g, (m) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;" }[m]));
    }

    // Desenha o texto até "ateIndice" letras correctas, com uma
    // letra extra opcional no fim (o "engano" temporário) e o cursor.
    function renderizar(ateIndice, letraExtra) {
      let html = "";
      let dentroEm = false;
      for (let i = 0; i < ateIndice; i++) {
        const t = tokens[i];
        if (t.em && !dentroEm) { html += "<em>"; dentroEm = true; }
        if (!t.em && dentroEm) { html += "</em>"; dentroEm = false; }
        html += escapar(t.char);
      }
      if (letraExtra) html += escapar(letraExtra);
      if (dentroEm) html += "</em>";
      h1.innerHTML = html + '<span class="cursor-hero"></span>';
    }

    const CARACTERES_ERRO = "abcdefghijklmnopqrstuvwxyz";
    const VELOCIDADE_BASE_MS = 75; // ritmo base entre letras
    const VARIACAO_MS = 55;        // irregularidade humana no ritmo
    const PROB_ERRO = 0.035;       // hipótese de "engano" por letra (~1 vez por frase)

    let indice = 0;

    function proximoPasso() {
      if (indice >= tokens.length) {
        renderizar(tokens.length, null);
        return; // termina com o cursor a piscar (tratado em CSS)
      }

      const letraActual = tokens[indice].char;

      if (indice > 0 && letraActual !== " " && Math.random() < PROB_ERRO) {
        const errado = CARACTERES_ERRO[Math.floor(Math.random() * CARACTERES_ERRO.length)];
        renderizar(indice, errado); // escreve a letra errada...
        setTimeout(() => {
          renderizar(indice, null); // ...pausa, repara, apaga...
          setTimeout(proximoPasso, 180); // ...e só depois continua (escreve a certa a seguir)
        }, 300);
        return;
      }

      indice++;
      renderizar(indice, null);
      setTimeout(proximoPasso, VELOCIDADE_BASE_MS + Math.random() * VARIACAO_MS);
    }

    proximoPasso();
  }

  document.addEventListener("DOMContentLoaded", () => {
    carregarDados();
    montarRabiscosSobre();
    montarGrelhaAtividades();
    montarEventosPrincipal();
  });
  document.addEventListener("em:langchanged", animarEscritaHero);
  document.addEventListener("em:langchanged", () => {
    renderGaleria(PUBLICACOES.filter((p) => p.tipo === "foto" || p.tipo === "video"));
    renderProtocolos(PUBLICACOES.filter((p) => p.tipo === "protocolo"));
    montarGrelhaAtividades();
    montarEventosPrincipal();
  });
})();
