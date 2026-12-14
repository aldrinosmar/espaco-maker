<?php
/**
 * apagar_csr.php
 * ---------------------------------------------------------------
 * Irmão do apagar.php, para publicações do Ciência Sobre Rodas.
 * Mesma regra: só aceita POST, nunca um link directo.
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/funcoes.php";
exigir_login();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: gerir_csr.php");
    exit;
}

$id = $_POST["id"] ?? "";
$publicacoes = carregar_csr_publicacoes();
$encontrada = encontrar_publicacao($publicacoes, $id);

if ($encontrada !== null) {
    apagar_ficheiro_publicacao($encontrada["publicacao"]["ficheiro"] ?? "");
    array_splice($publicacoes, $encontrada["indice"], 1);
    guardar_csr_publicacoes($publicacoes);
}

header("Location: gerir_csr.php?apagado=1");
exit;
