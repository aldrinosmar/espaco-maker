<?php
/**
 * publicar_eventos.php
 * ---------------------------------------------------------------
 * Formulário para publicar um evento novo — pertence sempre a um
 * dos 3 programas do CCL, tem data e hora concretas (sem
 * recorrência: uma sessão de "Férias com Ciência" em Agosto e
 * outra em Setembro são dois eventos separados no ficheiro).
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/funcoes.php";
exigir_login();

$erros = [];
$sucesso = false;

define("TAMANHO_MAX_FOTO_EVT", 5 * 1024 * 1024); // 5 MB

$programas = [
    "ferias_ciencia" => "Férias com Ciência",
    "luanda_universo" => "De Luanda ao Universo",
    "conversas_ciencia" => "Conversas com Ciência",
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $programa = $_POST["programa"] ?? "";
    $titulo_pt = trim($_POST["titulo_pt"] ?? "");
    $titulo_en = trim($_POST["titulo_en"] ?? "");
    $descricao_pt = trim($_POST["descricao_pt"] ?? "");
    $descricao_en = trim($_POST["descricao_en"] ?? "");
    $data = $_POST["data"] ?? "";
    $hora_inicio = $_POST["hora_inicio"] ?? "";
    $hora_fim = $_POST["hora_fim"] ?? "";

    if (!array_key_exists($programa, $programas)) {
        $erros[] = "Escolhe um programa válido.";
    }
    if ($titulo_pt === "" || $titulo_en === "") {
        $erros[] = "O título é obrigatório nas duas línguas.";
    }
    if ($descricao_pt === "" || $descricao_en === "") {
        $erros[] = "A descrição é obrigatória nas duas línguas.";
    }
    if ($data === "" || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
        $erros[] = "Escolhe uma data válida.";
    }
    if ($hora_inicio === "") {
        $erros[] = "A hora de início é obrigatória.";
    }

    $caminho_ficheiro = "";
    if (empty($erros)) {
        $erro_ficheiro = validar_upload(
            $_FILES["foto"] ?? [],
            ["image/jpeg", "image/png", "image/webp"],
            TAMANHO_MAX_FOTO_EVT
        );
        if ($erro_ficheiro !== "") {
            $erros[] = $erro_ficheiro;
        } else {
            $caminho_ficheiro = guardar_ficheiro_upload($_FILES["foto"]);
            if ($caminho_ficheiro === null) {
                $erros[] = "Não foi possível guardar o ficheiro no servidor.";
            }
        }
    }

    if (empty($erros)) {
        $eventos = carregar_eventos();

        $novo = [
            "id" => gerar_id_evento($eventos),
            "programa" => $programa,
            "titulo" => ["pt" => $titulo_pt, "en" => $titulo_en],
            "descricao" => ["pt" => $descricao_pt, "en" => $descricao_en],
            "data" => $data,
            "hora_inicio" => $hora_inicio,
            "hora_fim" => $hora_fim,
            "foto" => $caminho_ficheiro,
        ];

        $eventos[] = $novo;

        if (guardar_eventos($eventos)) {
            $sucesso = true;
        } else {
            $erros[] = "Não foi possível gravar o evento. Confirma as permissões da pasta data/.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-AO">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Novo evento — Painel DOING</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css">
<style>
  .admin-wrap{max-width:680px; margin:0 auto; padding:48px 24px 80px;}
  .campo{margin-bottom:22px;}
  .campo label{font-family:var(--font-m); font-size:11px; text-transform:uppercase; letter-spacing:0.06em; color:var(--muted); display:block; margin-bottom:6px;}
  .campo input[type="text"], .campo input[type="date"], .campo input[type="time"], .campo select, .campo textarea{
    width:100%; background:var(--bg); border:1px solid var(--line); border-radius:7px;
    padding:11px 12px; color:var(--cream); font-family:var(--font-b); font-size:14px;
  }
  .campo textarea{resize:vertical; min-height:80px;}
  .campo-dupla{display:grid; grid-template-columns:1fr 1fr; gap:16px; align-items:start;}
  .campo-tripla{display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px; align-items:start;}
  @media(max-width:600px){.campo-dupla, .campo-tripla{grid-template-columns:1fr;}}
  .campo-ajuda{font-size:12px; color:var(--muted); margin-top:6px;}
  .msg-erro{background:var(--room3-dim); color:var(--room3); border:1px solid var(--room3); padding:12px 16px; border-radius:8px; font-size:13px; margin-bottom:20px;}
  .msg-sucesso{background:var(--room2-dim); color:var(--room2); border:1px solid var(--room2); padding:12px 16px; border-radius:8px; font-size:13px; margin-bottom:20px;}
  .topbar{display:flex; justify-content:space-between; align-items:center; margin-bottom:32px;}
</style>
</head>
<body data-theme="dark">
  <div class="admin-wrap">
    <div class="topbar">
      <div class="eyebrow">Painel · DOING · Eventos</div>
      <div style="display:flex; gap:10px;">
        <a href="painel.php" class="btn btn-secondary" style="padding:8px 14px; font-size:12px;">← Voltar ao painel</a>
        <a href="logout.php" class="btn btn-secondary" style="padding:8px 14px; font-size:12px;">Terminar sessão</a>
      </div>
    </div>
    <h1 style="margin-bottom:8px;">Novo evento</h1>
    <p style="color:var(--muted); margin-bottom:28px;">Uma sessão concreta, com data e hora — aparece em "O que vai acontecer?" na página principal e no arquivo completo de eventos.</p>

    <?php if ($sucesso): ?>
      <div class="msg-sucesso">Evento gravado com sucesso.</div>
    <?php endif; ?>

    <?php if (!empty($erros)): ?>
      <div class="msg-erro">
        <?php foreach ($erros as $erro): ?>
          <div><?= htmlspecialchars($erro) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

      <div class="campo">
        <label for="programa">Programa</label>
        <select name="programa" id="programa" required>
          <option value="">— Escolhe um programa —</option>
          <?php foreach ($programas as $chave => $nome): ?>
            <option value="<?= htmlspecialchars($chave) ?>"><?= htmlspecialchars($nome) ?></option>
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
          <label for="descricao_pt">Descrição (Português)</label>
          <textarea name="descricao_pt" id="descricao_pt" required></textarea>
        </div>
        <div>
          <label for="descricao_en">Descrição (English)</label>
          <textarea name="descricao_en" id="descricao_en" required></textarea>
        </div>
      </div>

      <div class="campo campo-tripla">
        <div>
          <label for="data">Data</label>
          <input type="date" name="data" id="data" required>
        </div>
        <div>
          <label for="hora_inicio">Hora de início</label>
          <input type="time" name="hora_inicio" id="hora_inicio" required>
        </div>
        <div>
          <label for="hora_fim">Hora de fim</label>
          <input type="time" name="hora_fim" id="hora_fim">
          <div class="campo-ajuda">Opcional.</div>
        </div>
      </div>

      <div class="campo">
        <label for="foto">Fotografia (JPG, PNG ou WEBP — até 5 MB)</label>
        <input type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/webp" required>
      </div>

      <button type="submit" class="btn btn-primary">Publicar</button>
    </form>
  </div>
</body>
</html>
