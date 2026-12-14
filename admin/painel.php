<?php
/**
 * painel.php
 * ---------------------------------------------------------------
 * Página principal do painel, só acessível depois de login.
 * Por agora é só um placeholder de boas-vindas — na próxima etapa
 * entra aqui o formulário de publicação (fotos, vídeos, protocolos).
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/funcoes.php";
exigir_login(); // Se não houver sessão válida, isto já redirecciona e pára aqui.
?>
<!DOCTYPE html>
<html lang="pt-AO">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Painel — DOING</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css">
</head>
<body data-theme="dark">
  <div class="wrap" style="padding:48px 24px; max-width:720px;">
    <div class="eyebrow">Painel · DOING</div>
    <h1 style="margin-bottom:8px;">
      Olá, <?= htmlspecialchars($_SESSION["utilizador"]) ?>.
    </h1>
    <p style="color:var(--muted); margin-bottom:32px;">
      Sessão activa.
    </p>

    <?php if (site_precisa_aviso_https()): ?>
      <div style="background:var(--room3-dim); color:var(--room3); border:1px solid var(--room3); padding:14px 18px; border-radius:10px; font-size:13px; margin-bottom:32px; line-height:1.5;">
        ⚠️ <strong>Este painel está a ser acedido sem HTTPS.</strong> Antes de publicarem a sério (fora de testes locais), configurem um certificado HTTPS na hospedagem — sem isso, a password de login e tudo o resto viaja sem cifra pela rede, visível a quem estiver a "escutar" a ligação.
      </div>
    <?php endif; ?>

    <div class="eyebrow" style="margin-bottom:12px;">Espaço Maker</div>
    <div style="display:flex; gap:12px; margin-bottom:32px; flex-wrap:wrap;">
      <a href="publicar.php" class="btn btn-primary">Nova publicação</a>
      <a href="gerir.php" class="btn btn-secondary">Gerir publicações</a>
    </div>

    <div class="eyebrow" style="margin-bottom:12px;">Eventos</div>
    <div style="display:flex; gap:12px; margin-bottom:32px; flex-wrap:wrap;">
      <a href="publicar_eventos.php" class="btn btn-primary">Novo evento</a>
      <a href="gerir_eventos.php" class="btn btn-secondary">Gerir eventos</a>
    </div>

    <div class="eyebrow" style="margin-bottom:12px;">Actividades transversais</div>
    <div style="display:flex; gap:12px; margin-bottom:32px; flex-wrap:wrap;">
      <a href="publicar_atividades.php" class="btn btn-primary">Nova actividade</a>
      <a href="gerir_atividades.php" class="btn btn-secondary">Gerir actividades</a>
    </div>

    <div class="eyebrow" style="margin-bottom:12px;">Ciência Sobre Rodas</div>
    <div style="display:flex; gap:12px; margin-bottom:32px; flex-wrap:wrap;">
      <a href="publicar_csr.php" class="btn btn-primary">Nova publicação</a>
      <a href="gerir_csr.php" class="btn btn-secondary">Gerir publicações</a>
    </div>

    <div class="eyebrow" style="margin-bottom:12px;">Manutenção</div>
    <div style="display:flex; gap:12px; margin-bottom:32px; flex-wrap:wrap; align-items:center;">
      <a href="backup.php" class="btn btn-secondary">Descarregar cópia de segurança</a>
      <span style="color:var(--muted); font-size:12px;">Um .zip com tudo o que publicaram (data/ + uploads/) — guarda-o num sítio teu de vez em quando.</span>
    </div>

    <a href="logout.php" class="btn btn-secondary">Terminar sessão</a>
  </div>
</body>
</html>
