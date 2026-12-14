<?php
/**
 * apagar.php
 * ---------------------------------------------------------------
 * Recebe um ID por POST (nunca por GET/link directo — apagar é uma
 * acção "perigosa", por isso exige-se sempre um formulário submetido,
 * não um simples clique num link) e remove essa publicação, tanto do
 * publicacoes.json como o ficheiro associado em uploads/.
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/funcoes.php";
exigir_login();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: gerir.php");
    exit;
}

$id = $_POST["id"] ?? "";
$publicacoes = carregar_publicacoes();
$encontrada = encontrar_publicacao($publicacoes, $id);

if ($encontrada !== null) {
    // Apaga primeiro o ficheiro (foto/PDF) do disco...
    apagar_ficheiro_publicacao($encontrada["publicacao"]["ficheiro"] ?? "");

    // ...só depois remove a entrada do array e grava o JSON de volta.
    // Fazer nesta ordem evita ficar com um ficheiro "órfão" no disco
    // caso algo corra mal a meio.
    array_splice($publicacoes, $encontrada["indice"], 1);
    guardar_publicacoes($publicacoes);
}

header("Location: gerir.php?apagado=1");
exit;
