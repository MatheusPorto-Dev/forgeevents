<?php
// funcoes que uso em varias paginas - centralizo aqui para nao repetir codigo

// verifico se o utilizador esta autenticado
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// verifico se e admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// redireciono para outra pagina
function redirect($url) {
    header("Location: $url");
    exit();
}

// limpo os dados que vem do utilizador para evitar XSS
function clean($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// formato a data para portugues
function formatDate($date) {
    $months = [
        '01' => 'Janeiro', '02' => 'Fevereiro', '03' => 'Março',
        '04' => 'Abril',   '05' => 'Maio',       '06' => 'Junho',
        '07' => 'Julho',   '08' => 'Agosto',     '09' => 'Setembro',
        '10' => 'Outubro', '11' => 'Novembro',   '12' => 'Dezembro'
    ];
    $parts = explode('-', $date);
    return $parts[2] . ' de ' . $months[$parts[1]] . ' de ' . $parts[0];
}

// formato a hora so com horas e minutos
function formatTime($time) {
    return substr($time, 0, 5) . 'h';
}

// formato o preco em euros
function formatPrice($price) {
    return number_format($price, 2, ',', '.') . ' €';
}

// conto quantos itens tem no carrinho do utilizador atual
function countCartItems($conn) {
    if (!isLoggedIn()) return 0;
    $user_id = $_SESSION['user_id'];
    $result = mysqli_query($conn, "SELECT SUM(quantity) as total FROM cart WHERE user_id = $user_id");
    $row = mysqli_fetch_assoc($result);
    return $row['total'] ?? 0;
}

// verifico se ainda ha bilhetes disponiveis para um evento
function hasAvailableTickets($event) {
    return ($event['capacity'] - $event['tickets_sold']) > 0;
}

// mostro uma mensagem de alerta
function showAlert($message, $type = 'success') {
    return "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
                {$message}
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>";
}
?>
