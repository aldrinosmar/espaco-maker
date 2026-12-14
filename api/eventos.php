<?php
/**
 * api/eventos.php
 * ---------------------------------------------------------------
 * Endpoint PÚBLICO (sem login) que devolve os eventos, sempre
 * ordenados por data + hora (o mais próximo primeiro). A página
 * principal filtra depois só os que ainda vão acontecer; a página
 * eventos.html (arquivo) mostra a lista toda, incluindo passados.
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/../admin/funcoes.php";

header("Content-Type: application/json; charset=utf-8");

$eventos = carregar_eventos();

usort($eventos, function ($a, $b) {
    $chave_a = ($a["data"] ?? "") . " " . ($a["hora_inicio"] ?? "");
    $chave_b = ($b["data"] ?? "") . " " . ($b["hora_inicio"] ?? "");
    return $chave_a <=> $chave_b;
});

echo json_encode(["eventos" => $eventos], JSON_UNESCAPED_UNICODE);
