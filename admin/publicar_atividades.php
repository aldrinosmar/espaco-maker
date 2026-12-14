<?php
/**
 * publicar_atividades.php
 * ---------------------------------------------------------------
 * Formulário para acrescentar um cartão novo à grelha de
 * "Actividades Transversais" da página principal.
 * Mais simples do que publicar.php: sem tipo (é sempre foto), sem
 * "sala" (as actividades são transversais às 4 salas, por
 * definição) e sem editor Quill (a etiqueta é sempre uma frase
 * curta) — mas com um campo "ordem" a mais, que decide a posição
 * na grelha.
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/funcoes.php";
exigir_login();

$erros = [];
$sucesso = false;

define("TAMANHO_MAX_FOTO_ATIV", 5 * 1024 * 1024); // 5 MB

$atividades_actuais = carregar_atividades();
$proxima_ordem_sugerida = count($atividades_actuais) + 1;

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

    $caminho_ficheiro = "";
    if (empty($erros)) {
        $erro_ficheiro = validar_upload(
            $_FILES["foto"] ?? [],
            ["image/jpeg", "image/png", "image/webp"],
            TAMANHO_MAX_FOTO_ATIV
        );
        if ($erro_ficheiro !== "") {
            $erros[] = $erro_ficheiro;
        } else {
            $caminho_ficheiro = guardar_ficheiro_upload($_FILES["foto"]);
            if ($caminho_ficheiro === null) {
                $erros[] = "Não foi possível guardar o ficheiro no servidor. Confirma se a pasta uploads/ existe e tem permissões de escrita.";
            }
        }
    }

    if (empty($erros)) {
        $atividades = carregar_atividades();

        $nova = [
            "id" => gerar_id_atividade($atividades),
            "ordem" => (int) $ordem,
            "tag" => ["pt" => $tag_pt, "en" => $tag_en],
            "foto" => $caminho_ficheiro,
        ];

        $atividades[] = $nova;

        if (guardar_atividades($atividades)) {
            $sucesso = true;
            $atividades_actuais = $atividades;
            $proxima_ordem_sugerida = count($atividades_actuais) + 1;
        } else {
            $erros[] = "Não foi possível gravar a actividade. Confirma as permissões da pasta data/.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-AO">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Nova actividade — Painel DOING</title>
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
  .campo-ajuda{font-size:12px; color:var(--muted); margin-top:6px;}
  .msg-erro{background:var(--room3-dim); color:var(--room3); border:1px solid var(--room3); padding:12px 16px; border-radius:8px; font-size:13px; margin-bottom:20px;}
  .msg-sucesso{background:var(--room2-dim); color:var(--room2); border:1px solid var(--room2); padding:12px 16px; border-radius:8px; font-size:13px; margin-bottom:20px;}
  .topbar{display:flex; justify-content:space-between; align-items:center; margin-bottom:32px;}
</style>
</head>
<body data-theme="dark">
  <div class="admin-wrap">
    <div class="topbar">
      <div class="eyebrow">Painel · DOING · Actividades transversais</div>
      <div style="display:flex; gap:10px;">
        <a href="painel.php" class="btn btn-secondary" style="padding:8px 14px; font-size:12px;">← Voltar ao painel</a>
        <a href="logout.php" class="btn btn-secondary" style="padding:8px 14px; font-size:12px;">Terminar sessão</a>
      </div>
    </div>
    <h1 style="margin-bottom:8px;">Nova actividade</h1>
    <p style="color:var(--muted); margin-bottom:28px;">Um cartão na grelha de "Actividades transversais" da página principal — a foto e a etiqueta que aparecem por cima dela.</p>

    <?php if ($sucesso): ?>
      <div class="msg-sucesso">Actividade gravada com sucesso.</div>
    <?php endif; ?>

    <?php if (!empty($erros)): ?>
      <div class="msg-erro">
        <?php foreach ($erros as $erro): ?>
          <div><?= htmlspecialchars($erro) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

      <div class="campo campo-dupla">
        <div>
          <label for="tag_pt">Etiqueta (Português)</label>
          <input type="text" name="tag_pt" id="tag_pt" placeholder="Ex: Robótica" required>
        </div>
        <div>
          <label for="tag_en">Etiqueta (English)</label>
          <input type="text" name="tag_en" id="tag_en" placeholder="Ex: Robotics" required>
        </div>
      </div>

      <div class="campo">
        <label for="foto">Fotografia (JPG, PNG ou WEBP — até 5 MB)</label>
        <input type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/webp" required>
      </div>

      <div class="campo">
        <label for="ordem">Ordem na grelha</label>
        <input type="number" name="ordem" id="ordem" min="1" value="<?= (int) $proxima_ordem_sugerida ?>">
        <div class="campo-ajuda">Decide em que posição este cartão aparece na grelha. Dois cartões com a mesma ordem aparecem por qualquer ordem entre si.</div>
      </div>

      <button type="submit" class="btn btn-primary">Publicar</button>
    </form>
  </div>
</body>
</html>
