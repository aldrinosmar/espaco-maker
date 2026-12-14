<?php
/**
 * api/csr_publicacoes.php
 * ---------------------------------------------------------------
 * Endpoint público (sem login) que devolve as publicações do
 * Ciência Sobre Rodas. Irmão do api/publicacoes.php.
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/../admin/funcoes.php";

header("Content-Type: application/json; charset=utf-8");

$publicacoes = carregar_csr_publicacoes();

// Mais recentes primeiro.
usort($publicacoes, fn($a, $b) => strcmp($b["data"] ?? "", $a["data"] ?? ""));

echo json_encode(["publicacoes" => $publicacoes], JSON_UNESCAPED_UNICODE);
