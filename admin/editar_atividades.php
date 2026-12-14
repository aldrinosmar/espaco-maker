<?php
/**
 * editar_atividades.php
 * ---------------------------------------------------------------
 * Formulário para editar um cartão de actividade já existente.
 * A foto é opcional aqui: se não carregares nada de novo,
 * mantém-se a que já lá estava.
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/funcoes.php";
exigir_login();

define("TAMANHO_MAX_FOTO_ATIV", 5 * 1024 * 1024);

$id = $_GET["id"] ?? $_POST["id"] ?? "";
$atividades = carregar_atividades();
$encontrada = encontrar_atividade($atividades, $id);

if ($encontrada === null) {
    header("Location: gerir_atividades.php");
    exit;
}

$atividade = $encontrada["atividade"];
$indice = $encontrada["indice"];

$erros = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tag_pt = trim($_POST["tag_pt"] ?? "");
    $tag_en = trim($_POST["tag_en"] ?? "");
    $ordem = $_POST["ordem"] ?? "";

    if ($tag_pt === "" || $tag_en === "") {
        $erros[] = "A etiqueta da actividade é obrigatória nas duas línguas.";
    }
    if (!ctype_digit((string) $ordem) || (int) $ordem <= 0) {
        $erros[] = "A ordem tem de ser um número maior que zero.";
    }

    // Por omissão, mantém a foto que já lá estava — só muda se for
    // mesmo carregada uma nova.
    $caminho_ficheiro = $atividade["foto"];

    if (empty($erros) && !empty($_FILES["foto"]["name"])) {
        $erro_ficheiro = validar_upload(
            $_FILES["foto"],
            ["image/jpeg", "image/png", "image/webp"],
            TAMANHO_MAX_FOTO_ATIV
        );
        if ($erro_ficheiro !== "") {
            $erros[] = $erro_ficheiro;
        } else {
            $novo_caminho = guardar_ficheiro_upload($_FILES["foto"]);
            if ($novo_caminho === null) {
                $erros[] = "Não foi possível guardar o novo ficheiro no servidor.";
            } else {
                apagar_ficheiro_publicacao($caminho_ficheiro); // remove o antigo
                $caminho_ficheiro = $novo_caminho;
            }
        }
    }

    if (empty($erros)) {
        $atividades[$indice]["ordem"] = (int) $ordem;
        $atividades[$indice]["tag"] = ["pt" => $tag_pt, "en" => $tag_en];
        $atividades[$indice]["foto"] = $caminho_ficheiro;

        if (guardar_atividades($atividades)) {
            header("Location: gerir_atividades.php?actualizado=1");
            exit;
        } else {
            $erros[] = "Não foi possível gravar as alterações.";
        }
    }

    // Se chegou aqui, houve erros — actualiza $atividade com o que a
    // pessoa escreveu, para o formulário não "esquecer" o preenchido.
    $atividade["ordem"] = $ordem;
    $atividade["tag"] = ["pt" => $tag_pt, "en" => $tag_en];
}
?>
<!DOCTYPE html>
<html lang="pt-AO">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Editar actividade — Painel DOING</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css">
<style>
  .admin-wrap{max-width:640px; margin:0 auto; padding:48px 24px 80px;}
  .campo{margin-bottom:22px;}
  .campo label{font-family:var(--font-m); font-size:11px; text-transform:uppercase; letter-spacing:0.06em; color:var(--muted); display:block; margin-bottom:6px;}
  .campo input[type="text"], .campo input[type="number"]{
    width:100%; background:var(--bg); border:1px solid var(--line); border-radius:7px;
    padding:11px 12px; color:var(--cream); font-family:var(--font-b); font-size:14px;
  }
  .campo-dupla{display:grid; grid-template-columns:1fr 1fr; gap:16px; align-items:start;}
  @media(max-width:600px){.campo-dupla{grid-template-columns:1fr;}}
  .campo-ajuda, .ficheiro-actual{font-size:12px; color:var(--muted); margin-top:6px;}
  .msg-erro{background:var(--room3-dim); color:var(--room3); border:1px solid var(--room3); padding:12px 16px; border-radius:8px; font-size:13px; margin-bottom:20px;}
  .topbar{display:flex; justify-content:space-between; align-items:center; margin-bottom:28px;}
</style>
</head>
<body data-theme="dark">
  <div class="admin-wrap">
    <div class="topbar">
      <div class="eyebrow">Painel · DOING · Actividades transversais</div>
      <a href="gerir_atividades.php" class="btn btn-secondary" style="padding:8px 14px; font-size:12px;">← Voltar à lista</a>
    </div>
    <h1 style="margin-bottom:28px;">Editar actividade</h1>

    <?php if (!empty($erros)): ?>
      <div class="msg-erro">
        <?php foreach ($erros as $erro): ?>
          <div><?= htmlspecialchars($erro) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>">

      <div class="campo campo-dupla">
        <div>
          <label for="tag_pt">Etiqueta (Português)</label>
          <input type="text" name="tag_pt" id="tag_pt" value="<?= htmlspecialchars($atividade["tag"]["pt"] ?? "") ?>" required>
        </div>
        <div>
          <label for="tag_en">Etiqueta (English)</label>
          <input type="text" name="tag_en" id="tag_en" value="<?= htmlspecialchars($atividade["tag"]["en"] ?? "") ?>" required>
        </div>
      </div>

      <div class="campo">
        <label for="foto">Substituir fotografia (opcional — JPG, PNG ou WEBP, até 5 MB)</label>
        <input type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/webp">
        <div class="ficheiro-actual">Ficheiro actual: <?= htmlspecialchars($atividade["foto"] ?? "") ?></div>
      </div>

      <div class="campo">
        <label for="ordem">Ordem na grelha</label>
        <input type="number" name="ordem" id="ordem" min="1" value="<?= htmlspecialchars((string) ($atividade["ordem"] ?? "")) ?>">
      </div>

      <button type="submit" class="btn btn-primary">Guardar alterações</button>
    </form>
  </div>
</body>
</html>
