<?php
/**
 * apagar_atividades.php
 * ---------------------------------------------------------------
 * Recebe um ID por POST e remove esse cartão, tanto do
 * atividades.json como o ficheiro associado em uploads/.
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/funcoes.php";
exigir_login();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: gerir_atividades.php");
    exit;
}

$id = $_POST["id"] ?? "";
$atividades = carregar_atividades();
$encontrada = encontrar_atividade($atividades, $id);

if ($encontrada !== null) {
    apagar_ficheiro_publicacao($encontrada["atividade"]["foto"] ?? "");
    array_splice($atividades, $encontrada["indice"], 1);
    guardar_atividades($atividades);
}

header("Location: gerir_atividades.php?apagado=1");
exit;
