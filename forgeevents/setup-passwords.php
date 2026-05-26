<?php
// ficheiro temporario para corrigir as passwords
// APAGA ESTE FICHEIRO depois de usar!
require_once 'includes/db.php';

$adminHash = password_hash('admin123',    PASSWORD_DEFAULT);
$userHash  = password_hash('password123', PASSWORD_DEFAULT);

// atualizo as passwords de todos os utilizadores de exemplo
$updates = [
    ['admin@forgeevents.pt', $adminHash],
    ['ana@email.pt',         $userHash],
    ['rui@email.pt',         $userHash],
    ['maria@email.pt',       $userHash],
];

foreach ($updates as $u) {
    $stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE email = ?");
    mysqli_stmt_bind_param($stmt, 'ss', $u[1], $u[0]);
    mysqli_stmt_execute($stmt);
}

echo "<h2 style='font-family:sans-serif;color:green;'>✅ Passwords atualizadas com sucesso!</h2>";
echo "<p style='font-family:sans-serif;'>Credenciais:<br>";
echo "<strong>Admin:</strong> admin@forgeevents.pt / admin123<br>";
echo "<strong>Utilizadores:</strong> (email) / password123</p>";
echo "<p style='font-family:sans-serif;color:red;'><strong>⚠️ Apaga este ficheiro agora!</strong> (setup-passwords.php)</p>";
echo "<a href='index.php' style='font-family:sans-serif;'>Ir para o site</a>";
?>
