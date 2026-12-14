<?php
/**
 * gerir_atividades.php
 * ---------------------------------------------------------------
 * Lista todos os cartões de actividades, ordenados pela mesma
 * "ordem" que decide a sequência na grelha — para o painel
 * corresponder sempre ao que se vê no site.
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/funcoes.php";
exigir_login();

$atividades = carregar_atividades();
usort($atividades, fn($a, $b) => ($a["ordem"] ?? 0) <=> ($b["ordem"] ?? 0));
?>
<!DOCTYPE html>
<html lang="pt-AO">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gerir actividades — Painel DOING</title>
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
  .miniatura{width:48px; height:48px; border-radius:8px; object-fit:cover; flex-shrink:0; background:var(--bg-panel-2);}
  .tag-ordem{
    font-family:var(--font-m); font-size:10px; text-transform:uppercase; letter-spacing:0.05em;
    padding:4px 9px; border-radius:5px; border:1px solid var(--line); color:var(--muted); flex-shrink:0;
  }
  .linha-titulo{font-weight:600; font-size:14px;}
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
        <div class="eyebrow">Painel · DOING · Actividades transversais</div>
        <h1>Gerir actividades</h1>
      </div>
      <div style="display:flex; gap:10px;">
        <a href="publicar_atividades.php" class="btn btn-primary">Nova actividade</a>
        <a href="painel.php" class="btn btn-secondary">← Painel</a>
      </div>
    </div>

    <?php if (isset($_GET["apagado"])): ?>
      <div class="msg-sucesso">Actividade apagada.</div>
    <?php endif; ?>
    <?php if (isset($_GET["actualizado"])): ?>
      <div class="msg-sucesso">Actividade actualizada.</div>
    <?php endif; ?>

    <div class="lista">
      <?php if (empty($atividades)): ?>
        <div class="vazio">Ainda não há nenhuma actividade. <a href="publicar_atividades.php" style="color:var(--accent);">Criar a primeira</a>.</div>
      <?php else: ?>
        <?php foreach ($atividades as $a): ?>
          <div class="linha">
            <div class="linha-esq">
              <span class="tag-ordem">#<?= (int) ($a["ordem"] ?? 0) ?></span>
              <img class="miniatura" src="../<?= htmlspecialchars($a["foto"] ?? "") ?>" alt="">
              <div class="linha-titulo"><?= htmlspecialchars($a["tag"]["pt"] ?? "") ?></div>
            </div>
            <div class="linha-acoes">
              <a href="editar_atividades.php?id=<?= urlencode($a['id']) ?>" class="btn-mini">Editar</a>
              <form method="POST" action="apagar_atividades.php" onsubmit="return confirm('Apagar esta actividade? Não é possível desfazer.');" style="display:inline;">
                <input type="hidden" name="id" value="<?= htmlspecialchars($a['id']) ?>">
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
