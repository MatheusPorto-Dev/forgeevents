<?php
// ligacao a base de dados - uso isto em todas as paginas
// se mudar o servidor ou a password, so preciso de alterar aqui

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // utilizador padrao do XAMPP
define('DB_PASS', '');           // XAMPP nao tem password por padrao
define('DB_NAME', 'forgeevents');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// verifico se a ligacao foi bem sucedida
if (!$conn) {
    die("Erro ao ligar à base de dados: " . mysqli_connect_error());
}

// defino o charset para suportar caracteres especiais portugueses
mysqli_set_charset($conn, 'utf8mb4');
?>
