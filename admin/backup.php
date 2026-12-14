<?php
/**
 * backup.php
 * ---------------------------------------------------------------
 * Compacta as pastas data/ (todos os .json) e uploads/ (fotos,
 * vídeos, PDFs) num único ficheiro .zip e envia-o para download
 * imediato — sem guardar cópia nenhuma no servidor, o zip existe
 * só de passagem, na memória/pasta temporária, e é apagado a
 * seguir ao download.
 *
 * Isto é a cópia de segurança "manual" combinada há uns tempos:
 * simples de mais para automatizar sozinha, mas suficiente para
 * quem gere o site guardar uma cópia própria de vez em quando.
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/funcoes.php";
exigir_login();

if (!class_exists("ZipArchive")) {
    http_response_code(500);
    die("A extensão ZipArchive não está disponível neste servidor PHP — fala com quem gere a hospedagem para a activar (é muito comum já vir activada por omissão).");
}

$pastaRaiz = realpath(__DIR__ . "/..");
$nomeZip = "espaco-maker-backup-" . date("Y-m-d-His") . ".zip";
$caminhoTemp = sys_get_temp_dir() . "/" . $nomeZip;

$zip = new ZipArchive();
if ($zip->open($caminhoTemp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    http_response_code(500);
    die("Não foi possível criar o ficheiro de cópia de segurança.");
}

/**
 * Acrescenta uma pasta inteira ao zip, recursivamente, guardando os
 * caminhos relativos (ex: "data/publicacoes.json", não o caminho
 * completo do servidor) — para o zip, quando descomprimido, ficar
 * organizado tal como o projecto original.
 */
function adicionar_pasta_ao_zip(ZipArchive $zip, string $pastaAbsoluta, string $prefixoRelativo): void
{
    if (!is_dir($pastaAbsoluta)) {
        return;
    }

    $iterador = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($pastaAbsoluta, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterador as $ficheiro) {
        if ($ficheiro->isDir()) {
            continue;
        }
        $caminhoCompleto = $ficheiro->getPathname();
        // .htaccess de protecção também entra — faz parte da
        // configuração, vale a pena estar na cópia de segurança.
        $caminhoRelativo = $prefixoRelativo . "/" . substr($caminhoCompleto, strlen($pastaAbsoluta) + 1);
        $zip->addFile($caminhoCompleto, $caminhoRelativo);
    }
}

adicionar_pasta_ao_zip($zip, $pastaRaiz . "/data", "data");
adicionar_pasta_ao_zip($zip, $pastaRaiz . "/uploads", "uploads");

$zip->close();

// Envia o ficheiro para download e depois apaga a cópia temporária
// do servidor — não fica lá nenhum .zip esquecido a ocupar espaço.
header("Content-Type: application/zip");
header("Content-Disposition: attachment; filename=\"" . $nomeZip . "\"");
header("Content-Length: " . filesize($caminhoTemp));
readfile($caminhoTemp);
unlink($caminhoTemp);
exit;
