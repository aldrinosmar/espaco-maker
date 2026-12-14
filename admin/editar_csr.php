<?php
/**
 * editar_csr.php
 * ---------------------------------------------------------------
 * Irmão do editar.php, para publicações do Ciência Sobre Rodas.
 * Diferenças: campo "provincia" em vez de "sala", só dois tipos
 * possíveis (foto/vídeo — sem protocolo), sem duração.
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/funcoes.php";
exigir_login();

define("TAMANHO_MAX_FOTO_CSR", 5 * 1024 * 1024);

$id = $_GET["id"] ?? $_POST["id"] ?? "";
$publicacoes = carregar_csr_publicacoes();
$encontrada = encontrar_publicacao($publicacoes, $id);

if ($encontrada === null) {
    header("Location: gerir_csr.php");
    exit;
}

$publicacao = $encontrada["publicacao"];
$indice = $encontrada["indice"];
$tipo = $publicacao["tipo"];

$erros = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $provincia = $_POST["provincia"] ?? "";
    $titulo_pt = trim($_POST["titulo_pt"] ?? "");
    $titulo_en = trim($_POST["titulo_en"] ?? "");
    $descricao_pt = trim($_POST["descricao_pt"] ?? "");
    $descricao_en = trim($_POST["descricao_en"] ?? "");
    $youtube_url = trim($_POST["youtube_url"] ?? "");

    if (!in_array($provincia, lista_provincias(), true)) {
        $erros[] = "Escolhe uma província válida.";
    }
    if ($titulo_pt === "" || $titulo_en === "") {
        $erros[] = "O título é obrigatório nas duas línguas.";
    }
    if ($descricao_pt === "" || $descricao_en === "") {
        $erros[] = "A descrição é obrigatória nas duas línguas.";
    }

    // Por omissão, mantém o ficheiro que já lá estava.
    $caminho_ficheiro = $publicacao["ficheiro"];

    if (empty($erros) && $tipo === "foto" && !empty($_FILES["ficheiro_foto"]["name"])) {
        $erro_ficheiro = validar_upload(
            $_FILES["ficheiro_foto"],
            ["image/jpeg", "image/png", "image/webp"],
            TAMANHO_MAX_FOTO_CSR
        );
        if ($erro_ficheiro !== "") {
            $erros[] = $erro_ficheiro;
        } else {
            $novo_caminho = guardar_ficheiro_upload($_FILES["ficheiro_foto"]);
            if ($novo_caminho === null) {
                $erros[] = "Não foi possível guardar o novo ficheiro no servidor.";
            } else {
                apagar_ficheiro_publicacao($caminho_ficheiro);
                $caminho_ficheiro = $novo_caminho;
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
        $publicacoes[$indice]["provincia"] = $provincia;
        $publicacoes[$indice]["titulo"] = ["pt" => $titulo_pt, "en" => $titulo_en];
        $publicacoes[$indice]["descricao"] = [
            "pt" => sanitizar_html($descricao_pt),
            "en" => sanitizar_html($descricao_en),
        ];
        $publicacoes[$indice]["ficheiro"] = $caminho_ficheiro;

        if (guardar_csr_publicacoes($publicacoes)) {
            header("Location: gerir_csr.php?actualizado=1");
            exit;
        } else {
            $erros[] = "Não foi possível gravar as alterações.";
        }
    }

    $publicacao["provincia"] = $provincia;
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
<title>Editar publicação CSR — Painel DOING</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css">
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
<style>
  .admin-wrap{max-width:720px; margin:0 auto; padding:48px 24px 80px;}
  .campo{margin-bottom:22px;}
  .campo label{font-family:var(--font-m); font-size:11px; text-transform:uppercase; letter-spacing:0.06em; color:var(--muted); display:block; margin-bottom:6px;}
  .campo input[type="text"], .campo select{
    width:100%; background:var(--bg); border:1px solid var(--line); border-radius:7px;
    padding:11px 12px; color:var(--cream); font-family:var(--font-b); font-size:14px;
  }
  .campo-dupla{display:grid; grid-template-columns:1fr 1fr; gap:16px; align-items:start;}
  @media(max-width:600px){.campo-dupla{grid-template-columns:1fr;}}
  .quill-editor{background:var(--bg); border-radius:0 0 7px 7px; margin-bottom:4px;}
  .ql-toolbar.ql-snow{border-color:var(--line) !important; border-radius:7px 7px 0 0;}
  .ql-container.ql-snow{border-color:var(--line) !important; min-height:220px;}
  .ql-editor{min-height:220px;}
  .msg-erro{background:var(--room3-dim); color:var(--room3); border:1px solid var(--room3); padding:12px 16px; border-radius:8px; font-size:13px; margin-bottom:20px;}
  .topbar{display:flex; justify-content:space-between; align-items:center; margin-bottom:28px;}
  .ficheiro-actual{font-size:13px; color:var(--muted); margin-top:8px;}
  .tag-tipo-fixo{font-family:var(--font-m); font-size:11px; text-transform:uppercase; color:var(--muted); border:1px solid var(--line); padding:6px 12px; border-radius:6px; display:inline-block;}
</style>
</head>
<body data-theme="dark">
  <div class="admin-wrap">
    <div class="topbar">
      <div class="eyebrow">Painel · DOING · Ciência Sobre Rodas</div>
      <a href="gerir_csr.php" class="btn btn-secondary" style="padding:8px 14px; font-size:12px;">← Voltar à lista</a>
    </div>
    <h1 style="margin-bottom:10px;">Editar publicação</h1>
    <p class="tag-tipo-fixo" style="margin-bottom:28px;">
      Tipo: <?= htmlspecialchars(["foto" => "Foto", "video" => "Vídeo"][$tipo] ?? $tipo) ?> (não editável)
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
        <label for="provincia">Província</label>
        <select name="provincia" id="provincia">
          <?php foreach (lista_provincias() as $nome): ?>
            <option value="<?= htmlspecialchars($nome) ?>" <?= $publicacao["provincia"] === $nome ? "selected" : "" ?>><?= htmlspecialchars($nome) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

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

    editorPt.root.innerHTML = <?= json_encode($publicacao["descricao"]["pt"] ?? "") ?>;
    editorEn.root.innerHTML = <?= json_encode($publicacao["descricao"]["en"] ?? "") ?>;

    document.getElementById("formEditar").addEventListener("submit", () => {
      document.getElementById("descricao_pt").value = editorPt.root.innerHTML;
      document.getElementById("descricao_en").value = editorEn.root.innerHTML;
    });
  </script>
</body>
</html>
