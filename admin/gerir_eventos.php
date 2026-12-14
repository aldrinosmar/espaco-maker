<?php
/**
 * gerir_eventos.php
 * ---------------------------------------------------------------
 * Lista todos os eventos, ordenados por data + hora (o mais
 * próximo primeiro) — passados incluídos, para poderem ser
 * apagados depois de acontecerem, se quiserem limpar a lista.
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/funcoes.php";
exigir_login();

$programas = [
    "ferias_ciencia" => "Férias com Ciência",
    "luanda_universo" => "De Luanda ao Universo",
    "conversas_ciencia" => "Conversas com Ciência",
];

$eventos = carregar_eventos();
usort($eventos, function ($a, $b) {
    $chave_a = ($a["data"] ?? "") . " " . ($a["hora_inicio"] ?? "");
    $chave_b = ($b["data"] ?? "") . " " . ($b["hora_inicio"] ?? "");
    return $chave_a <=> $chave_b;
});

$hoje = date("Y-m-d");
?>
<!DOCTYPE html>
<html lang="pt-AO">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gerir eventos — Painel DOING</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css">
<style>
  .admin-wrap{max-width:960px; margin:0 auto; padding:48px 24px 80px;}
  .topbar{display:flex; justify-content:space-between; align-items:center; margin-bottom:32px; flex-wrap:wrap; gap:12px;}
  .lista{border:1px solid var(--line); border-radius:12px; overflow:hidden;}
  .linha{
    display:flex; align-items:center; justify-content:space-between; gap:16px;
    padding:16px 20px; border-bottom:1px solid var(--line); background:var(--bg-panel);
    flex-wrap:wrap;
  }
  .linha:last-child{border-bottom:none;}
  .linha.passado{opacity:0.5;}
  .linha-esq{display:flex; align-items:center; gap:14px; min-width:0;}
  .miniatura{width:48px; height:48px; border-radius:8px; object-fit:cover; flex-shrink:0; background:var(--bg-panel-2);}
  .tag-programa{
    font-family:var(--font-m); font-size:10px; text-transform:uppercase; letter-spacing:0.05em;
    padding:4px 9px; border-radius:5px; border:1px solid var(--accent); color:var(--accent); flex-shrink:0; white-space:nowrap;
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
        <div class="eyebrow">Painel · DOING · Eventos</div>
        <h1>Gerir eventos</h1>
      </div>
      <div style="display:flex; gap:10px;">
        <a href="publicar_eventos.php" class="btn btn-primary">Novo evento</a>
        <a href="painel.php" class="btn btn-secondary">← Painel</a>
      </div>
    </div>

    <?php if (isset($_GET["apagado"])): ?>
      <div class="msg-sucesso">Evento apagado.</div>
    <?php endif; ?>
    <?php if (isset($_GET["actualizado"])): ?>
      <div class="msg-sucesso">Evento actualizado.</div>
    <?php endif; ?>

    <div class="lista">
      <?php if (empty($eventos)): ?>
        <div class="vazio">Ainda não há nenhum evento. <a href="publicar_eventos.php" style="color:var(--accent);">Criar o primeiro</a>.</div>
      <?php else: ?>
        <?php foreach ($eventos as $e): ?>
          <?php $passado = ($e["data"] ?? "") < $hoje; ?>
          <div class="linha <?= $passado ? "passado" : "" ?>">
            <div class="linha-esq">
              <img class="miniatura" src="../<?= htmlspecialchars($e["foto"] ?? "") ?>" alt="">
              <div style="min-width:0;">
                <span class="tag-programa"><?= htmlspecialchars($programas[$e["programa"]] ?? $e["programa"]) ?></span>
                <div class="linha-titulo" style="margin-top:6px;"><?= htmlspecialchars($e["titulo"]["pt"] ?? "") ?></div>
                <div class="linha-sub"><?= htmlspecialchars($e["data"] ?? "") ?> · <?= htmlspecialchars($e["hora_inicio"] ?? "") ?><?= $passado ? " — já passou" : "" ?></div>
              </div>
            </div>
            <div class="linha-acoes">
              <a href="editar_eventos.php?id=<?= urlencode($e['id']) ?>" class="btn-mini">Editar</a>
              <form method="POST" action="apagar_eventos.php" onsubmit="return confirm('Apagar este evento? Não é possível desfazer.');" style="display:inline;">
                <input type="hidden" name="id" value="<?= htmlspecialchars($e['id']) ?>">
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
