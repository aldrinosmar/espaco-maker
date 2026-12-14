<?php
/**
 * apagar_eventos.php
 * ---------------------------------------------------------------
 * Recebe um ID por POST e remove esse evento, tanto do
 * eventos.json como o ficheiro de foto associado em uploads/.
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/funcoes.php";
exigir_login();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: gerir_eventos.php");
    exit;
}

$id = $_POST["id"] ?? "";
$eventos = carregar_eventos();
$encontrado = encontrar_evento($eventos, $id);

if ($encontrado !== null) {
    apagar_ficheiro_publicacao($encontrado["evento"]["foto"] ?? "");
    array_splice($eventos, $encontrado["indice"], 1);
    guardar_eventos($eventos);
}

header("Location: gerir_eventos.php?apagado=1");
exit;
