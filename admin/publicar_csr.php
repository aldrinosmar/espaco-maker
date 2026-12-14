<?php
/**
 * publicar_csr.php
 * ---------------------------------------------------------------
 * Formulário de publicação do Ciência Sobre Rodas — irmão do
 * publicar.php do Espaço Maker, mas com duas diferenças:
 * - "província" em vez de "sala"
 * - só dois tipos possíveis (foto / vídeo) — o CSR não tem protocolos
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/funcoes.php";
exigir_login();

$erros = [];
$sucesso = false;

define("TAMANHO_MAX_FOTO_CSR", 5 * 1024 * 1024); // 5 MB

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tipo = $_POST["tipo"] ?? "";
    $provincia = $_POST["provincia"] ?? "";
    $titulo_pt = trim($_POST["titulo_pt"] ?? "");
    $titulo_en = trim($_POST["titulo_en"] ?? "");
    $descricao_pt = trim($_POST["descricao_pt"] ?? "");
    $descricao_en = trim($_POST["descricao_en"] ?? "");
    $youtube_url = trim($_POST["youtube_url"] ?? "");

    if (!in_array($tipo, ["foto", "video"], true)) {
        $erros[] = "Escolhe um tipo de publicação válido.";
    }
    if (!in_array($provincia, lista_provincias(), true)) {
        $erros[] = "Escolhe uma província válida.";
    }
    if ($titulo_pt === "" || $titulo_en === "") {
        $erros[] = "O título é obrigatório nas duas línguas.";
    }
    if ($descricao_pt === "" || $descricao_en === "") {
        $erros[] = "A descrição é obrigatória nas duas línguas.";
    }

    $caminho_ficheiro = "";

    if (empty($erros) && $tipo === "foto") {
        $erro_ficheiro = validar_upload(
            $_FILES["ficheiro_foto"] ?? [],
            ["image/jpeg", "image/png", "image/webp"],
            TAMANHO_MAX_FOTO_CSR
        );
        if ($erro_ficheiro !== "") {
            $erros[] = $erro_ficheiro;
        } else {
            $caminho_ficheiro = guardar_ficheiro_upload($_FILES["ficheiro_foto"]);
            if ($caminho_ficheiro === null) {
                $erros[] = "Não foi possível guardar o ficheiro no servidor. Confirma se a pasta uploads/ existe e tem permissões de escrita.";
            }
        }
    }

    if (empty($erros) && $tipo === "video") {
        $id_youtube = extrair_id_youtube($youtube_url);
        if ($id_youtube === null) {
            $erros[] = "O link do YouTube não parece válido.";
        } else {
            $caminho_ficheiro = $id_youtube;
        }
    }

    if (empty($erros)) {
        $publicacoes = carregar_csr_publicacoes();

        $nova = [
            "id" => gerar_id_csr_publicacao($publicacoes),
            "tipo" => $tipo,
            "provincia" => $provincia,
            "titulo" => ["pt" => $titulo_pt, "en" => $titulo_en],
            "descricao" => [
                "pt" => sanitizar_html($descricao_pt),
                "en" => sanitizar_html($descricao_en),
            ],
            "ficheiro" => $caminho_ficheiro,
            "data" => date("Y-m-d"),
            "autor" => $_SESSION["utilizador"],
        ];

        $publicacoes[] = $nova;

        if (guardar_csr_publicacoes($publicacoes)) {
            $sucesso = true;
        } else {
            $erros[] = "Não foi possível gravar a publicação. Confirma as permissões da pasta data/.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-AO">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Publicar CSR — Painel DOING</title>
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
  .tipo-opcoes{display:flex; gap:10px; flex-wrap:wrap;}
  .tipo-opcoes label{
    display:flex; align-items:center; gap:8px; border:1px solid var(--line); border-radius:8px;
    padding:10px 16px; cursor:pointer; font-size:14px; color:var(--cream); font-family:var(--font-b);
    text-transform:none; letter-spacing:0;
  }
  .campo-condicional{display:none; margin-top:28px; position:relative; z-index:1;}
  .campo-condicional.activo{display:block;}
  .quill-editor{background:var(--bg); border-radius:0 0 7px 7px; margin-bottom:4px;}
  .ql-toolbar.ql-snow{border-color:var(--line) !important; border-radius:7px 7px 0 0;}
  .ql-container.ql-snow{border-color:var(--line) !important; min-height:220px;}
  .ql-editor{min-height:220px;}
  .msg-erro{background:var(--room3-dim); color:var(--room3); border:1px solid var(--room3); padding:12px 16px; border-radius:8px; font-size:13px; margin-bottom:20px;}
  .msg-sucesso{background:var(--room2-dim); color:var(--room2); border:1px solid var(--room2); padding:12px 16px; border-radius:8px; font-size:13px; margin-bottom:20px;}
  .topbar{display:flex; justify-content:space-between; align-items:center; margin-bottom:32px; flex-wrap:wrap; gap:10px;}
</style>
</head>
<body data-theme="dark">
  <div class="admin-wrap">
    <div class="topbar">
      <div class="eyebrow">Painel · DOING · Ciência Sobre Rodas</div>
      <div style="display:flex; gap:10px;">
        <a href="painel.php" class="btn btn-secondary" style="padding:8px 14px; font-size:12px;">← Voltar ao painel</a>
        <a href="logout.php" class="btn btn-secondary" style="padding:8px 14px; font-size:12px;">Terminar sessão</a>
      </div>
    </div>
    <h1 style="margin-bottom:28px;">Nova publicação — Ciência Sobre Rodas</h1>

    <?php if ($sucesso): ?>
      <div class="msg-sucesso">Publicação gravada com sucesso.</div>
    <?php endif; ?>

    <?php if (!empty($erros)): ?>
      <div class="msg-erro">
        <?php foreach ($erros as $erro): ?>
          <div><?= htmlspecialchars($erro) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="formPublicar">

      <div class="campo">
        <label>Tipo de publicação</label>
        <div class="tipo-opcoes">
          <label><input type="radio" name="tipo" value="foto" checked> Foto</label>
          <label><input type="radio" name="tipo" value="video"> Vídeo (link do YouTube)</label>
        </div>
      </div>

      <div class="campo">
        <label for="provincia">Província</label>
        <select name="provincia" id="provincia">
          <?php foreach (lista_provincias() as $nome): ?>
            <option value="<?= htmlspecialchars($nome) ?>"><?= htmlspecialchars($nome) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="campo campo-dupla">
        <div>
          <label for="titulo_pt">Título (Português)</label>
          <input type="text" name="titulo_pt" id="titulo_pt" required>
        </div>
        <div>
          <label for="titulo_en">Título (English)</label>
          <input type="text" name="titulo_en" id="titulo_en" required>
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

      <div class="campo campo-condicional" data-para="foto">
        <label for="ficheiro_foto">Ficheiro (JPG, PNG ou WEBP — até 5 MB)</label>
        <input type="file" name="ficheiro_foto" id="ficheiro_foto" accept="image/jpeg,image/png,image/webp">
      </div>

      <div class="campo campo-condicional" data-para="video">
        <label for="youtube_url">Link do vídeo no YouTube</label>
        <input type="text" name="youtube_url" id="youtube_url" placeholder="https://www.youtube.com/watch?v=...">
      </div>

      <button type="submit" class="btn btn-primary">Publicar</button>
    </form>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
  <script>
    const toolbarOptions = [["bold", "italic"], [{ list: "ordered" }, { list: "bullet" }]];
    const editorPt = new Quill("#editor_pt", { theme: "snow", modules: { toolbar: toolbarOptions } });
    const editorEn = new Quill("#editor_en", { theme: "snow", modules: { toolbar: toolbarOptions } });

    document.getElementById("formPublicar").addEventListener("submit", () => {
      document.getElementById("descricao_pt").value = editorPt.root.innerHTML;
      document.getElementById("descricao_en").value = editorEn.root.innerHTML;
    });

    const radiosTipo = document.querySelectorAll('input[name="tipo"]');
    const camposCondicionais = document.querySelectorAll(".campo-condicional");

    function actualizarCamposVisiveis() {
      const tipoActual = document.querySelector('input[name="tipo"]:checked').value;
      camposCondicionais.forEach((campo) => {
        campo.classList.toggle("activo", campo.dataset.para === tipoActual);
      });
    }

    radiosTipo.forEach((r) => r.addEventListener("change", actualizarCamposVisiveis));
    actualizarCamposVisiveis();
  </script>
</body>
</html>
