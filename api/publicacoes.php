<?php
/**
 * api/publicacoes.php
 * ---------------------------------------------------------------
 * Endpoint PÚBLICO (sem login) que devolve o conteúdo do
 * publicacoes.json para o site consumir via fetch().
 *
 * Porquê isto existir, e não o galeria.html ler o publicacoes.json
 * directamente: a pasta data/ está bloqueada a pedidos directos do
 * navegador (para proteger o utilizadores.json). Este ficheiro corre
 * do lado do servidor, por isso NÃO é afectado por esse bloqueio —
 * lê o publicacoes.json internamente e devolve só isso, nunca o
 * utilizadores.json.
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/../admin/funcoes.php";

// Content-Type correcto, para o navegador saber que isto é JSON.
header("Content-Type: application/json; charset=utf-8");

$publicacoes = carregar_publicacoes();

// Mais recentes primeiro — tanto a Galeria como os Protocolos
// mostram sempre as publicações mais novas em primeiro lugar.
usort($publicacoes, fn($a, $b) => strcmp($b["data"] ?? "", $a["data"] ?? ""));

echo json_encode(["publicacoes" => $publicacoes], JSON_UNESCAPED_UNICODE);
