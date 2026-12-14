<?php
/**
 * editar.php
 * ---------------------------------------------------------------
 * Formulário para editar uma publicação já existente. O tipo
 * (foto/vídeo/protocolo) não é editável de propósito — mudar o tipo
 * a meio deixaria ficheiros "órfãos" e campos sem sentido; se for
 * mesmo preciso mudar o tipo, o caminho mais limpo é apagar e criar
 * de novo.
 * O ficheiro/link é opcional aqui: se não carregares nada de novo,
 * mantém-se o que já lá estava.
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/funcoes.php";
exigir_login();

define("TAMANHO_MAX_FOTO", 5 * 1024 * 1024);
define("TAMANHO_MAX_PDF", 5 * 1024 * 1024);

$id = $_GET["id"] ?? $_POST["id"] ?? "";
$publicacoes = carregar_publicacoes();
$encontrada = encontrar_publicacao($publicacoes, $id);

if ($encontrada === null) {
    header("Location: gerir.php");
    exit;
}

$publicacao = $encontrada["publicacao"];
$indice = $encontrada["indice"];
$tipo = $publicacao["tipo"];

$erros = [];
$sucesso = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $sala = $_POST["sala"] ?? "";
    $categoria = $_POST["categoria"] ?? "";
    $titulo_pt = trim($_POST["titulo_pt"] ?? "");
    $titulo_en = trim($_POST["titulo_en"] ?? "");
    $descricao_pt = trim($_POST["descricao_pt"] ?? "");
    $descricao_en = trim($_POST["descricao_en"] ?? "");
    $duracao_min = $_POST["duracao_min"] ?? "";
    $youtube_url = trim($_POST["youtube_url"] ?? "");

    if (!in_array($sala, ["1", "2", "3", "4"], true)) {
        $erros[] = "Escolhe uma sala válida.";
    }
    if (in_array($tipo, ["foto", "video"], true) && !in_array($categoria, ["em_accao", "obra"], true)) {
        $erros[] = "Escolhe se esta publicação é \"Em Acção\" ou \"Obra\".";
    }
    if ($titulo_pt === "" || $titulo_en === "") {
        $erros[] = "O título é obrigatório nas duas línguas.";
    }
    if ($descricao_pt === "" || $descricao_en === "") {
        $erros[] = "A descrição é obrigatória nas duas línguas.";
    }

    // Por omissão, mantém o ficheiro que já lá estava — só muda se
    // for mesmo carregado um novo.
    $caminho_ficheiro = $publicacao["ficheiro"];
    $duracao_final = $publicacao["duracao_min"] ?? null;

    if (empty($erros) && $tipo === "foto" && !empty($_FILES["ficheiro_foto"]["name"])) {
        $erro_ficheiro = validar_upload(
            $_FILES["ficheiro_foto"],
            ["image/jpeg", "image/png", "image/webp"],
            TAMANHO_MAX_FOTO
        );
        if ($erro_ficheiro !== "") {
            $erros[] = $erro_ficheiro;
        } else {
            $novo_caminho = guardar_ficheiro_upload($_FILES["ficheiro_foto"]);
            if ($novo_caminho === null) {
                $erros[] = "Não foi possível guardar o novo ficheiro no servidor.";
            } else {
                apagar_ficheiro_publicacao($caminho_ficheiro); // remove o antigo
                $caminho_ficheiro = $novo_caminho;
            }
        }
    }

    if (empty($erros) && $tipo === "protocolo") {
        if (!ctype_digit($duracao_min) || (int) $duracao_min <= 0) {
            $erros[] = "Indica a duração em minutos (só número, maior que zero).";
        } else {
            $duracao_final = (int) $duracao_min;
        }

        if (empty($erros) && !empty($_FILES["ficheiro_pdf"]["name"])) {
            $erro_ficheiro = validar_upload(
                $_FILES["ficheiro_pdf"],
                ["application/pdf"],
                TAMANHO_MAX_PDF
            );
            if ($erro_ficheiro !== "") {
                $erros[] = $erro_ficheiro;
            } else {
                $novo_caminho = guardar_ficheiro_upload($_FILES["ficheiro_pdf"]);
                if ($novo_caminho === null) {
                    $erros[] = "Não foi possível guardar o novo ficheiro no servidor.";
                } else {
                    apagar_ficheiro_publicacao($caminho_ficheiro);
                    $caminho_ficheiro = $novo_caminho;
                }
            }
        }
    }

    if (empty($erros) && $tipo === "video" && $youtube_url !== "") {
        $id_youtube = extrair_id_youtube($youtube_url);
        if ($id_youtube === null) {
            $erros[] = "O link do YouTube não parece válido.";
        } else {
            $caminho_ficheiro = $id_youtube;
        }
    }

    if (empty($erros)) {
        $publicacoes[$indice]["sala"] = (int) $sala;
        $publicacoes[$indice]["titulo"] = ["pt" => $titulo_pt, "en" => $titulo_en];
        $publicacoes[$indice]["descricao"] = [
            "pt" => sanitizar_html($descricao_pt),
            "en" => sanitizar_html($descricao_en),
        ];
        $publicacoes[$indice]["ficheiro"] = $caminho_ficheiro;
        if ($tipo === "protocolo") {
            $publicacoes[$indice]["duracao_min"] = $duracao_final;
        } else {
            $publicacoes[$indice]["categoria"] = $categoria;
        }

        if (guardar_publicacoes($publicacoes)) {
            header("Location: gerir.php?actualizado=1");
            exit;
        } else {
            $erros[] = "Não foi possível gravar as alterações.";
        }
    }

    // Se chegou aqui, houve erros — actualiza $publicacao com o que a
    // pessoa escreveu, para o formulário não "esquecer" o que já
    // tinha preenchido.
    $publicacao["sala"] = $sala;
    $publicacao["categoria"] = $categoria;
    $publicacao["titulo"] = ["pt" => $titulo_pt, "en" => $titulo_en];
    $publicacao["descricao"] = ["pt" => $descricao_pt, "en" => $descricao_en];
}

$youtube_url_actual = $tipo === "video" ? "https://www.youtube.com/watch?v=" . $publicacao["ficheiro"] : "";
?>
<!DOCTYPE html>
<html lang="pt-AO">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Editar publicação — Painel DOING</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css">
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
<style>
  .admin-wrap{max-width:720px; margin:0 auto; padding:48px 24px 80px;}
  .campo{margin-bottom:22px;}
  .campo label{font-family:var(--font-m); font-size:11px; text-transform:uppercase; letter-spacing:0.06em; color:var(--muted); display:block; margin-bottom:6px;}
  .campo input[type="text"], .campo input[type="number"], .campo select{
    width:100%; background:var(--bg); border:1px solid var(--line); border-radius:7px;
    padding:11px 12px; color:var(--cream); font-family:var(--font-b); font-size:14px;
  }
  .campo-dupla{display:grid; grid-template-columns:1fr 1fr; gap:16px; align-items:start;}
  @media(max-width:600px){.campo-dupla{grid-template-columns:1fr;}}
  .tipo-opcoes{display:flex; gap:10px; flex-wrap:wrap;}
  .tipo-opcoes label{
    display:flex; align-items:center; gap:8px; border:1px solid var(--line); border-radius:8px;
    padding:10px 16px; cursor:pointer; font-size:14px; color:var(--cream); font-family:var(--font-b);
  }
  .campo-ajuda-inline{color:var(--muted); font-size:12px;}
  .quill-editor{background:var(--bg); border-radius:0 0 7px 7px; margin-bottom:4px;}
  .ql-toolbar.ql-snow{border-color:var(--line) !important; border-radius:7px 7px 0 0;}
  .ql-container.ql-snow{border-color:var(--line) !important; min-height:280px;}
  .ql-editor{min-height:280px;}
  .msg-erro{background:var(--room3-dim); color:var(--room3); border:1px solid var(--room3); padding:12px 16px; border-radius:8px; font-size:13px; margin-bottom:20px;}
  .topbar{display:flex; justify-content:space-between; align-items:center; margin-bottom:28px;}
  .ficheiro-actual{font-size:13px; color:var(--muted); margin-top:8px;}
  .tag-tipo-fixo{font-family:var(--font-m); font-size:11px; text-transform:uppercase; color:var(--muted); border:1px solid var(--line); padding:6px 12px; border-radius:6px; display:inline-block;}
</style>
</head>
<body data-theme="dark">
  <div class="admin-wrap">
    <div class="topbar">
      <div class="eyebrow">Painel · DOING</div>
      <a href="gerir.php" class="btn btn-secondary" style="padding:8px 14px; font-size:12px;">← Voltar à lista</a>
    </div>
    <h1 style="margin-bottom:10px;">Editar publicação</h1>
    <p class="tag-tipo-fixo" style="margin-bottom:28px;">
      Tipo: <?= htmlspecialchars(["foto" => "Foto", "video" => "Vídeo", "protocolo" => "Protocolo"][$tipo] ?? $tipo) ?> (não editável)
    </p>

    <?php if (!empty($erros)): ?>
      <div class="msg-erro">
        <?php foreach ($erros as $erro): ?>
          <div><?= htmlspecialchars($erro) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="formEditar">
      <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>">

      <div class="campo">
        <label for="sala">Sala</label>
        <select name="sala" id="sala">
          <?php foreach ([1 => "Sala 01 — Expressões Artesanais", 2 => "Sala 02 — Recursos Naturais", 3 => "Sala 03 — Produção de Energia", 4 => "Sala 04 — Uso de Energia"] as $num => $nome): ?>
            <option value="<?= $num ?>" <?= (int) $publicacao["sala"] === $num ? "selected" : "" ?>><?= htmlspecialchars($nome) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <?php if (in_array($tipo, ["foto", "video"], true)): ?>
      <div class="campo">
        <label>Categoria</label>
        <div class="tipo-opcoes">
          <label><input type="radio" name="categoria" value="em_accao" <?= ($publicacao["categoria"] ?? "em_accao") === "em_accao" ? "checked" : "" ?>> Em Acção <span class="campo-ajuda-inline">— a actividade a acontecer</span></label>
          <label><input type="radio" name="categoria" value="obra" <?= ($publicacao["categoria"] ?? "") === "obra" ? "checked" : "" ?>> Obra <span class="campo-ajuda-inline">— o resultado final, já pronto</span></label>
        </div>
      </div>
      <?php endif; ?>

      <div class="campo campo-dupla">
        <div>
          <label for="titulo_pt">Título (Português)</label>
          <input type="text" name="titulo_pt" id="titulo_pt" value="<?= htmlspecialchars($publicacao["titulo"]["pt"] ?? "") ?>" required>
        </div>
        <div>
          <label for="titulo_en">Título (English)</label>
          <input type="text" name="titulo_en" id="titulo_en" value="<?= htmlspecialchars($publicacao["titulo"]["en"] ?? "") ?>" required>
        </div>
      </div>

      <div class="campo campo-dupla">
        <div>
          <label>Descrição (Português)</label>
          <div id="editor_pt" class="quill-editor"></div>
          <input type="hidden" name="descricao_pt" id="descricao_pt">
        </div>
        <div>
          <label>Descrição (English)</label>
          <div id="editor_en" class="quill-editor"></div>
          <input type="hidden" name="descricao_en" id="descricao_en">
        </div>
      </div>

      <?php if ($tipo === "foto"): ?>
        <div class="campo">
          <label for="ficheiro_foto">Substituir imagem (opcional — JPG, PNG ou WEBP, até 5 MB)</label>
          <input type="file" name="ficheiro_foto" id="ficheiro_foto" accept="image/jpeg,image/png,image/webp">
          <div class="ficheiro-actual">Ficheiro actual: <?= htmlspecialchars($publicacao["ficheiro"]) ?></div>
        </div>
      <?php endif; ?>

      <?php if ($tipo === "protocolo"): ?>
        <div class="campo">
          <label for="ficheiro_pdf">Substituir PDF (opcional — até 5 MB)</label>
          <input type="file" name="ficheiro_pdf" id="ficheiro_pdf" accept="application/pdf">
          <div class="ficheiro-actual">Ficheiro actual: <?= htmlspecialchars($publicacao["ficheiro"]) ?></div>
        </div>
        <div class="campo">
          <label for="duracao_min">Duração (minutos)</label>
          <input type="number" name="duracao_min" id="duracao_min" min="1" value="<?= htmlspecialchars((string) ($publicacao["duracao_min"] ?? "")) ?>">
        </div>
      <?php endif; ?>

      <?php if ($tipo === "video"): ?>
        <div class="campo">
          <label for="youtube_url">Link do vídeo no YouTube</label>
          <input type="text" name="youtube_url" id="youtube_url" value="<?= htmlspecialchars($youtube_url_actual) ?>">
        </div>
      <?php endif; ?>

      <button type="submit" class="btn btn-primary">Guardar alterações</button>
    </form>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
  <script>
    const toolbarOptions = [["bold", "italic"], [{ list: "ordered" }, { list: "bullet" }]];
    const editorPt = new Quill("#editor_pt", { theme: "snow", modules: { toolbar: toolbarOptions } });
    const editorEn = new Quill("#editor_en", { theme: "snow", modules: { toolbar: toolbarOptions } });

    // Pré-preencher os editores com o conteúdo já existente.
    // JSON.parse(...) com json_encode() do lado do PHP garante que
    // aspas, quebras de linha, etc. dentro do texto não partem o JS.
    editorPt.root.innerHTML = <?= json_encode($publicacao["descricao"]["pt"] ?? "") ?>;
    editorEn.root.innerHTML = <?= json_encode($publicacao["descricao"]["en"] ?? "") ?>;

    document.getElementById("formEditar").addEventListener("submit", () => {
      document.getElementById("descricao_pt").value = editorPt.root.innerHTML;
      document.getElementById("descricao_en").value = editorEn.root.innerHTML;
    });
  </script>
</body>
</html>
