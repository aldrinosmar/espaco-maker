<?php
/**
 * logout.php
 * ---------------------------------------------------------------
 * Termina a sessão do utilizador e manda-o de volta para o login.
 * ---------------------------------------------------------------
 */

require_once __DIR__ . "/funcoes.php";

// session_unset() limpa todas as variáveis guardadas na sessão
// (neste caso, $_SESSION["utilizador"]).
session_unset();

// session_destroy() destrói mesmo a sessão no servidor.
session_destroy();

header("Location: index.php");
exit;
