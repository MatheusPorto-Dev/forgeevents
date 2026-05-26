<?php
// logout - destruo a sessao e mando de volta para o inicio
session_start();
session_destroy();
header('Location: index.php');
exit();
?>
