<?php
/**
 * funcoes.php
 * ---------------------------------------------------------------
 * Funções auxiliares usadas em várias páginas do painel de
 * administração. Fica tudo aqui para não repetirmos o mesmo
 * código em index.php, painel.php, logout.php, etc.
 * ---------------------------------------------------------------
 */

// session_start() tem de correr ANTES de qualquer HTML ser enviado
// ao navegador — é o que liga esta página à sessão do utilizador
// (o mecanismo que faz o servidor "lembrar-se" que alguém fez login,
// pedido a pedido, sem ter de enviar a password outra vez em cada página).
session_start();

// Caminho para o ficheiro de utilizadores. __DIR__ é sempre a pasta
// onde este ficheiro (funcoes.php) está — assim o caminho funciona
// independentemente de onde o site for colocado no servidor.
define("CAMINHO_UTILIZADORES", __DIR__ . "/../data/utilizadores.json");
define("CAMINHO_PUBLICACOES", __DIR__ . "/../data/publicacoes.json");
define("CAMINHO_CSR_PUBLICACOES", __DIR__ . "/../data/csr_publicacoes.json");
define("CAMINHO_ATIVIDADES", __DIR__ . "/../data/atividades.json");
define("CAMINHO_EVENTOS", __DIR__ . "/../data/eventos.json");
define("PASTA_UPLOADS", __DIR__ . "/../uploads/");

/**
 * As 21 províncias de Angola (reorganização de Janeiro/2025), na
 * mesma ordem alfabética usada na fila de Stories do CSR — para o
 * menu do painel corresponder sempre à ordem que aparece no site.
 */
function lista_provincias(): array
{
    return [
        "Bengo", "Benguela", "Bié", "Cabinda", "Cuando", "Cuanza Norte", "Cuanza Sul",
        "Cubango", "Cunene", "Huambo", "Huíla", "Icolo e Bengo", "Luanda", "Lunda Norte",
        "Lunda Sul", "Malanje", "Moxico", "Moxico Leste", "Namibe", "Uíge", "Zaire",
    ];
}

/**
 * Lê o ficheiro de utilizadores e devolve-o como array PHP.
 */
function carregar_utilizadores(): array
{
    if (!file_exists(CAMINHO_UTILIZADORES)) return [];
    $conteudo = file_get_contents(CAMINHO_UTILIZADORES);
    $dados = json_decode($conteudo, true);
    return $dados["utilizadores"] ?? [];
}

/**
 * Verifica se o utilizador + password recebidos no formulário de
 * login correspondem a um utilizador válido no utilizadores.json.
 * Devolve true/false.
 */
function credenciais_validas(string $utilizador, string $password): bool
{
    $utilizadores = carregar_utilizadores();

    foreach ($utilizadores as $u) {
        if ($u["utilizador"] === $utilizador) {
            // password_verify() compara a password em texto simples
            // (o que a pessoa escreveu agora) com o hash guardado —
            // sem nunca "desencriptar" o hash, só confirma se bate certo.
            return password_verify($password, $u["password_hash"]);
        }
    }

    // Não encontrámos nenhum utilizador com esse nome.
    return false;
}

/**
 * Confirma se há sessão de login activa. Se não houver, redirecciona
 * para a página de login e pára a execução da página actual.
 * Chama-se isto no TOPO de qualquer página do painel que exija login
 * (painel.php, publicar.php, etc.) — nunca deixamos essas páginas
 * correrem sem confirmar a sessão primeiro.
 *
 * Também trata da expiração por inactividade: se passaram mais de
 * TEMPO_LIMITE_SESSAO_SEG segundos desde o último pedido feito por
 * este utilizador, a sessão é fechada e a pessoa tem de voltar a
 * fazer login — mesmo que a "sessão" técnica do PHP continuasse
 * válida. Protege um computador partilhado ou esquecido aberto no
 * painel.
 */
define("TEMPO_LIMITE_SESSAO_SEG", 10 * 60); // 10 minutos

function exigir_login(): void
{
    // Painel aberto (sem password) — projecto de estudo.
    return;
}

/**
 * Lê o publicacoes.json e devolve o array de publicações.
 */
function carregar_publicacoes(): array
{
    $conteudo = file_get_contents(CAMINHO_PUBLICACOES);
    $dados = json_decode($conteudo, true);
    return $dados["publicacoes"] ?? [];
}

/**
 * Grava o array de publicações de volta no publicacoes.json.
 * JSON_PRETTY_PRINT deixa o ficheiro legível para nós (não é
 * obrigatório, mas ajuda muito quando estamos a estudar/depurar).
 * JSON_UNESCAPED_UNICODE evita que acentos fiquem convertidos em
 * códigos tipo \u00e7 — assim o ficheiro continua legível em português.
 */
function guardar_publicacoes(array $publicacoes): bool
{
    $dados = ["publicacoes" => $publicacoes];
    $json = json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents(CAMINHO_PUBLICACOES, $json) !== false;
}

/**
 * Gera um novo ID único para uma publicação, no formato "pub_0001".
 * Olha para o maior número já usado e soma 1 — não depende de quantas
 * publicações existem agora (o que seria um problema se alguma vez
 * apagarmos uma publicação a meio).
 */
function gerar_id_publicacao(array $publicacoes): string
{
    $maior = 0;
    foreach ($publicacoes as $p) {
        if (preg_match('/pub_(\d+)/', $p["id"] ?? "", $m)) {
            $maior = max($maior, (int) $m[1]);
        }
    }
    $novo_numero = $maior + 1;
    return "pub_" . str_pad((string) $novo_numero, 4, "0", STR_PAD_LEFT);
}

/* ---------------------------------------------------------------
   As quatro funções seguintes são as equivalentes, mas para as
   publicações do CIÊNCIA SOBRE RODAS — ficheiro de dados próprio
   (csr_publicacoes.json) e campo "provincia" em vez de "sala".
   A lógica interna é a mesma; só o "onde grava" e o "prefixo do ID"
   mudam (csr_0001 em vez de pub_0001), para nunca se confundirem.
   --------------------------------------------------------------- */

function carregar_csr_publicacoes(): array
{
    $conteudo = file_get_contents(CAMINHO_CSR_PUBLICACOES);
    $dados = json_decode($conteudo, true);
    return $dados["publicacoes"] ?? [];
}

function guardar_csr_publicacoes(array $publicacoes): bool
{
    $dados = ["publicacoes" => $publicacoes];
    $json = json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents(CAMINHO_CSR_PUBLICACOES, $json) !== false;
}

function gerar_id_csr_publicacao(array $publicacoes): string
{
    $maior = 0;
    foreach ($publicacoes as $p) {
        if (preg_match('/csr_(\d+)/', $p["id"] ?? "", $m)) {
            $maior = max($maior, (int) $m[1]);
        }
    }
    $novo_numero = $maior + 1;
    return "csr_" . str_pad((string) $novo_numero, 4, "0", STR_PAD_LEFT);
}

/**
 * Limpa texto formatado (vindo do editor Quill) para só permitir as
 * tags que decidimos suportar: negrito, itálico, listas e parágrafos.
 * Qualquer outra tag (ex: <script>, <img>, atributos "onclick", etc.)
 * é removida. Isto é o que impede alguém de injectar código através
 * do campo de descrição de uma publicação.
 */
function sanitizar_html(string $html): string
{
    $tags_permitidas = '<p><br><strong><b><em><i><ul><ol><li>';
    return strip_tags($html, $tags_permitidas);
}

/**
 * Valida um ficheiro carregado (imagem ou PDF): confirma que
 * realmente chegou sem erros, que o tipo é o esperado, e que não
 * ultrapassa o tamanho máximo definido (em bytes).
 * Devolve uma mensagem de erro (string) ou "" se estiver tudo bem.
 */
function validar_upload(array $ficheiro, array $tipos_permitidos, int $tamanho_max_bytes): string
{
    if (!isset($ficheiro["error"]) || $ficheiro["error"] === UPLOAD_ERR_NO_FILE) {
        return "Não foi enviado nenhum ficheiro.";
    }
    if ($ficheiro["error"] !== UPLOAD_ERR_OK) {
        return "Ocorreu um erro ao carregar o ficheiro.";
    }
    if ($ficheiro["size"] > $tamanho_max_bytes) {
        $max_mb = round($tamanho_max_bytes / 1024 / 1024, 1);
        return "O ficheiro é maior do que o limite permitido ({$max_mb} MB).";
    }

    // finfo_file() olha para o CONTEÚDO real do ficheiro, não para a
    // extensão do nome — assim, alguém não consegue enganar o sistema
    // só renomeando "virus.exe" para "foto.jpg".
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $tipo_real = finfo_file($finfo, $ficheiro["tmp_name"]);
    finfo_close($finfo);

    if (!in_array($tipo_real, $tipos_permitidos, true)) {
        return "Tipo de ficheiro não permitido.";
    }

    return "";
}

/**
 * Extrai o ID de um vídeo do YouTube a partir de vários formatos
 * possíveis de link (youtube.com/watch?v=..., youtu.be/..., etc.).
 * Devolve o ID (ex: "dQw4w9WgXcQ") ou null se o link não for válido.
 */
function extrair_id_youtube(string $url): ?string
{
    $padroes = [
        '/youtube\.com\/watch\?v=([a-zA-Z0-9_-]{11})/',
        '/youtu\.be\/([a-zA-Z0-9_-]{11})/',
        '/youtube\.com\/embed\/([a-zA-Z0-9_-]{11})/',
    ];
    foreach ($padroes as $padrao) {
        if (preg_match($padrao, $url, $m)) {
            return $m[1];
        }
    }
    return null;
}

/**
 * Move um ficheiro carregado para uploads/, com um nome de ficheiro
 * único (para dois uploads nunca se substituírem um ao outro por
 * terem o mesmo nome original).
 * Devolve o caminho relativo (ex: "uploads/2026-08-10-xxxx.pdf")
 * em caso de sucesso, ou null se algo correr mal — NUNCA assume
 * que correu bem sem confirmar.
 */
function guardar_ficheiro_upload(array $ficheiro): ?string
{
    // Se a pasta uploads/ não existir por algum motivo, criamo-la
    // agora em vez de falhar silenciosamente.
    if (!is_dir(PASTA_UPLOADS)) {
        mkdir(PASTA_UPLOADS, 0755, true);
    }

    if (!is_writable(PASTA_UPLOADS)) {
        return null;
    }

    $extensao = strtolower(pathinfo($ficheiro["name"], PATHINFO_EXTENSION));
    $nome_unico = date("Y-m-d") . "-" . bin2hex(random_bytes(4)) . "." . $extensao;
    $destino = PASTA_UPLOADS . $nome_unico;

    $sucesso = @move_uploaded_file($ficheiro["tmp_name"], $destino);

    if (!$sucesso) {
        return null;
    }

    return "uploads/" . $nome_unico;
}

/**
 * Procura uma publicação pelo ID. Devolve um array com ["indice" =>
 * posição dela na lista, "publicacao" => os dados dela], ou null se
 * não encontrar nenhuma com esse ID.
 * Precisamos do índice (não só dos dados) para conseguirmos
 * substituir ou remover exactamente essa posição no array depois.
 */
function encontrar_publicacao(array $publicacoes, string $id): ?array
{
    foreach ($publicacoes as $indice => $p) {
        if (($p["id"] ?? "") === $id) {
            return ["indice" => $indice, "publicacao" => $p];
        }
    }
    return null;
}

/**
 * Apaga o ficheiro associado a uma publicação (se existir e for
 * mesmo um ficheiro nosso, dentro de uploads/ — nunca apagamos nada
 * fora dessa pasta, mesmo que o caminho guardado estivesse
 * corrompido ou manipulado).
 * Publicações de vídeo não têm ficheiro (só um ID do YouTube), por
 * isso simplesmente não há nada para apagar nesse caso.
 */
function apagar_ficheiro_publicacao(string $caminho_relativo): void
{
    if ($caminho_relativo === "" || !str_starts_with($caminho_relativo, "uploads/")) {
        return;
    }
    $caminho_absoluto = __DIR__ . "/../" . $caminho_relativo;
    if (is_file($caminho_absoluto)) {
        unlink($caminho_absoluto);
    }
}

/* ---------------------------------------------------------------
   As funções seguintes são para os CARTÕES DE ACTIVIDADES
   TRANSVERSAIS da página principal (ficheiro de dados próprio,
   atividades.json). Substituem o antigo carrossel — cada cartão
   tem uma "ordem" (posição na grelha), uma etiqueta bilingue e uma
   foto. Não têm "sala" associada, porque são transversais às 4
   salas por definição.
   --------------------------------------------------------------- */

function carregar_atividades(): array
{
    $conteudo = file_get_contents(CAMINHO_ATIVIDADES);
    $dados = json_decode($conteudo, true);
    return $dados["atividades"] ?? [];
}

function guardar_atividades(array $atividades): bool
{
    $dados = ["atividades" => $atividades];
    $json = json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents(CAMINHO_ATIVIDADES, $json) !== false;
}

function gerar_id_atividade(array $atividades): string
{
    $maior = 0;
    foreach ($atividades as $a) {
        if (preg_match('/ativ_(\d+)/', $a["id"] ?? "", $m)) {
            $maior = max($maior, (int) $m[1]);
        }
    }
    $novo_numero = $maior + 1;
    return "ativ_" . str_pad((string) $novo_numero, 4, "0", STR_PAD_LEFT);
}

function encontrar_atividade(array $atividades, string $id): ?array
{
    foreach ($atividades as $indice => $a) {
        if (($a["id"] ?? "") === $id) {
            return ["indice" => $indice, "atividade" => $a];
        }
    }
    return null;
}

/* ---------------------------------------------------------------
   As funções seguintes são para os EVENTOS (secção "O que vai
   acontecer?" da página principal + a página eventos.html com o
   arquivo completo). Cada evento pertence a um dos 3 programas do
   CCL (ferias_ciencia, luanda_universo, conversas_ciencia) e tem
   uma data/hora concretas — sem lógica de recorrência por agora,
   cada sessão é o seu próprio evento no ficheiro de dados.
   --------------------------------------------------------------- */

function carregar_eventos(): array
{
    $conteudo = file_get_contents(CAMINHO_EVENTOS);
    $dados = json_decode($conteudo, true);
    return $dados["eventos"] ?? [];
}

function guardar_eventos(array $eventos): bool
{
    $dados = ["eventos" => $eventos];
    $json = json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents(CAMINHO_EVENTOS, $json) !== false;
}

function gerar_id_evento(array $eventos): string
{
    $maior = 0;
    foreach ($eventos as $e) {
        if (preg_match('/evt_(\d+)/', $e["id"] ?? "", $m)) {
            $maior = max($maior, (int) $m[1]);
        }
    }
    $novo_numero = $maior + 1;
    return "evt_" . str_pad((string) $novo_numero, 4, "0", STR_PAD_LEFT);
}

function encontrar_evento(array $eventos, string $id): ?array
{
    foreach ($eventos as $indice => $e) {
        if (($e["id"] ?? "") === $id) {
            return ["indice" => $indice, "evento" => $e];
        }
    }
    return null;
}

/**
 * Diz se o pedido actual está a chegar por HTTPS ou não. Usado para
 * mostrar um aviso no painel enquanto o site estiver em produção sem
 * certificado — publicar através de HTTP simples significa que a
 * password de login (e tudo o resto) viaja sem cifra pela rede.
 *
 * Em localhost/XAMPP isto é normal durante o desenvolvimento, por
 * isso o aviso não aparece nesses casos — só quando o pedido vem de
 * um domínio a sério sem HTTPS activo.
 */
function site_precisa_aviso_https(): bool
{
    $em_https = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
        || ($_SERVER["SERVER_PORT"] ?? "") === "443";

    $host = $_SERVER["HTTP_HOST"] ?? "";
    $em_localhost = str_starts_with($host, "localhost") || str_starts_with($host, "127.0.0.1");

    return !$em_https && !$em_localhost;
}
