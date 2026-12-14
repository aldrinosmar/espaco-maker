<?php
/**
 * api/atividades.php
 * ---------------------------------------------------------------
 * Endpoint PÚBLICO (sem login) que devolve o conteúdo do
 * atividades.json para a grelha de cartões de "Actividades
 * Transversais" consumir via fetch(). Mesma lógica do
 * api/publicacoes.php.
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/../admin/funcoes.php";

header("Content-Type: application/json; charset=utf-8");

$atividades = carregar_atividades();

// Pela ordem definida no painel — é uma escolha editorial de
// sequência na grelha, não "mais recente primeiro".
usort($atividades, fn($a, $b) => ($a["ordem"] ?? 0) <=> ($b["ordem"] ?? 0));

echo json_encode(["atividades" => $atividades], JSON_UNESCAPED_UNICODE);
