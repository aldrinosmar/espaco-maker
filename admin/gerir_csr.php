<?php
/**
 * gerir_csr.php
 * ---------------------------------------------------------------
 * Lista as publicações do Ciência Sobre Rodas, com acesso rápido
 * para editar ou apagar cada uma. Irmã do gerir.php do Espaço Maker.
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/funcoes.php";
exigir_login();

$publicacoes = carregar_csr_publicacoes();
usort($publicacoes, fn($a, $b) => strcmp($b["data"] ?? "", $a["data"] ?? ""));

$nomes_tipos = ["foto" => "Foto", "video" => "Vídeo"];
?>
<!DOCTYPE html>
<html lang="pt-AO">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gerir CSR — Painel DOING</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css">
<style>
  .admin-wrap{max-width:900px; margin:0 auto; padding:48px 24px 80px;}
  .topbar{display:flex; justify-content:space-between; align-items:center; margin-bottom:32px; flex-wrap:wrap; gap:12px;}
  .lista{border:1px solid var(--line); border-radius:12px; overflow:hidden;}
  .linha{
    display:flex; align-items:center; justify-content:space-between; gap:16px;
    padding:16px 20px; border-bottom:1px solid var(--line); background:var(--bg-panel);
    flex-wrap:wrap;
  }
  .linha:last-child{border-bottom:none;}
  .linha-esq{display:flex; align-items:center; gap:14px; min-width:0;}
  .tag-tipo{
    font-family:var(--font-m); font-size:10px; text-transform:uppercase; letter-spacing:0.05em;
    padding:4px 9px; border-radius:5px; border:1px solid var(--line); color:var(--muted); flex-shrink:0;
  }
  .linha-titulo{font-weight:600; font-size:14px;}
  .linha-sub{font-size:12px; color:var(--muted); font-family:var(--font-m);}
  .linha-acoes{display:flex; gap:8px; flex-shrink:0;}
  .btn-mini{
    font-family:var(--font-m); font-size:12px; padding:7px 13px; border-radius:6px;
    text-decoration:none; border:1px solid var(--line); color:var(--cream); cursor:pointer; background:transparent;
  }
  .btn-apagar{color:var(--room3); border-color:var(--room3);}
  .vazio{padding:40px 20px; text-align:center; color:var(--muted); font-size:14px;}
  .msg-sucesso{background:var(--room2-dim); color:var(--room2); border:1px solid var(--room2); padding:12px 16px; border-radius:8px; font-size:13px; margin-bottom:20px;}
</style>
</head>
<body data-theme="dark">
  <div class="admin-wrap">
    <div class="topbar">
      <div>
        <div class="eyebrow">Painel · DOING · Ciência Sobre Rodas</div>
        <h1>Gerir publicações</h1>
      </div>
      <div style="display:flex; gap:10px;">
        <a href="publicar_csr.php" class="btn btn-primary">Nova publicação</a>
        <a href="painel.php" class="btn btn-secondary">← Voltar ao painel</a>
      </div>
    </div>

    <?php if (isset($_GET["apagado"])): ?>
      <div class="msg-sucesso">Publicação apagada.</div>
    <?php endif; ?>
    <?php if (isset($_GET["actualizado"])): ?>
      <div class="msg-sucesso">Publicação actualizada.</div>
    <?php endif; ?>

    <div class="lista">
      <?php if (empty($publicacoes)): ?>
        <div class="vazio">Ainda não há nenhuma publicação do CSR. <a href="publicar_csr.php" style="color:var(--accent);">Criar a primeira</a>.</div>
      <?php else: ?>
        <?php foreach ($publicacoes as $p): ?>
          <div class="linha">
            <div class="linha-esq">
              <span class="tag-tipo"><?= htmlspecialchars($nomes_tipos[$p["tipo"]] ?? $p["tipo"]) ?></span>
              <div style="min-width:0;">
                <div class="linha-titulo"><?= htmlspecialchars($p["titulo"]["pt"] ?? "") ?></div>
                <div class="linha-sub"><?= htmlspecialchars($p["provincia"] ?? "") ?> · <?= htmlspecialchars($p["data"] ?? "") ?> · <?= htmlspecialchars($p["autor"] ?? "") ?></div>
              </div>
            </div>
            <div class="linha-acoes">
              <a href="editar_csr.php?id=<?= urlencode($p['id']) ?>" class="btn-mini">Editar</a>
              <form method="POST" action="apagar_csr.php" onsubmit="return confirm('Apagar esta publicação? Não é possível desfazer.');" style="display:inline;">
                <input type="hidden" name="id" value="<?= htmlspecialchars($p['id']) ?>">
                <button type="submit" class="btn-mini btn-apagar">Apagar</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
