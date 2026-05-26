<?php
// pagina de checkout - resumo final antes de confirmar a compra
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) redirect('login.php');

$pageTitle = 'Checkout';
$user_id   = $_SESSION['user_id'];
$error     = '';

// busco os itens do carrinho
$sql  = "SELECT c.id as cart_id, c.quantity, e.id as event_id, e.title, e.event_date,
                e.event_time, e.location, e.price, e.category, e.capacity, e.tickets_sold
         FROM cart c JOIN events e ON c.event_id = e.id
         WHERE c.user_id = ? ORDER BY c.added_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$items = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// se o carrinho estiver vazio mando de volta
if (empty($items)) redirect('cart.php');

$grandTotal = 0;
foreach ($items as $item) $grandTotal += $item['price'] * $item['quantity'];

// busco os dados do utilizador para pre-preencher
$stmt2 = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt2, 'i', $user_id);
mysqli_stmt_execute($stmt2);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));

// processo a confirmacao da compra
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_order'])) {
    $ok = true;

    // verifico disponibilidade de todos os itens antes de confirmar
    foreach ($items as $item) {
        $available = $item['capacity'] - $item['tickets_sold'];
        if ($item['quantity'] > $available) {
            $error = "Não há bilhetes suficientes para \"{$item['title']}\"! Apenas $available disponíveis.";
            $ok    = false;
            break;
        }
    }

    if ($ok) {
        // processo cada compra e atualizo o stock
        foreach ($items as $item) {
            $total = $item['price'] * $item['quantity'];

            $ins = mysqli_prepare($conn, "INSERT INTO purchases (user_id, event_id, quantity, total_price, status) VALUES (?, ?, ?, ?, 'pendente')");
            mysqli_stmt_bind_param($ins, 'iiid', $user_id, $item['event_id'], $item['quantity'], $total);
            mysqli_stmt_execute($ins);

            $newSold = $item['tickets_sold'] + $item['quantity'];
            $upd     = mysqli_prepare($conn, "UPDATE events SET tickets_sold = ? WHERE id = ?");
            mysqli_stmt_bind_param($upd, 'ii', $newSold, $item['event_id']);
            mysqli_stmt_execute($upd);
        }

        // limpo o carrinho
        mysqli_query($conn, "DELETE FROM cart WHERE user_id = $user_id");

        // redireciono para o perfil com mensagem de sucesso
        redirect('profile.php?order_success=1');
    }
}

$categoryIcons = [
    'Soldadura'=>'fa-fire','Mecânica'=>'fa-car','Carpintaria'=>'fa-tree',
    'Eletricidade'=>'fa-bolt','Serralharia'=>'fa-tools','Pintura'=>'fa-paint-roller',
    'Hidráulica'=>'fa-tint','Tecnologia'=>'fa-microchip',
];

require_once 'includes/header.php';
?>

<!-- cabecalho do checkout -->
<div style="background:linear-gradient(135deg,#1a0a00,#1A1A1A);border-bottom:3px solid var(--forge-orange);padding:2.5rem 0;">
    <div class="container">
        <!-- steps de progresso -->
        <div class="d-flex align-items-center gap-3 mb-3" style="font-size:0.85rem;">
            <span style="color:var(--forge-green);font-weight:700;">
                <i class="fas fa-check-circle me-1"></i>Carrinho
            </span>
            <i class="fas fa-chevron-right" style="color:#555;font-size:0.7rem;"></i>
            <span style="color:var(--forge-orange);font-weight:700;">
                <i class="fas fa-credit-card me-1"></i>Checkout
            </span>
            <i class="fas fa-chevron-right" style="color:#555;font-size:0.7rem;"></i>
            <span style="color:#555;font-weight:700;">
                <i class="fas fa-check me-1"></i>Confirmado
            </span>
        </div>
        <h1 style="font-family:'Bebas Neue',sans-serif;font-size:2.8rem;letter-spacing:2px;color:white;margin:0;">
            <i class="fas fa-credit-card text-warning me-3"></i>Checkout
        </h1>
    </div>
</div>

<div class="container py-5">

    <?php if ($error): echo showAlert($error, 'danger'); endif; ?>

    <form method="POST">
        <div class="row g-4">

            <!-- coluna esquerda - dados e resumo -->
            <div class="col-lg-7">

                <!-- dados do comprador -->
                <div class="forge-info-box mb-4">
                    <h5 style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:var(--forge-orange);font-size:1.3rem;margin-bottom:1.2rem;">
                        <i class="fas fa-user me-2"></i>Dados do Comprador
                    </h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nome completo</label>
                            <input type="text" class="forge-form-control form-control"
                                   value="<?= clean($user['name']) ?>" readonly
                                   style="opacity:0.7;cursor:not-allowed;">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="text" class="forge-form-control form-control"
                                   value="<?= clean($user['email']) ?>" readonly
                                   style="opacity:0.7;cursor:not-allowed;">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Telemóvel</label>
                            <input type="text" class="forge-form-control form-control"
                                   value="<?= clean($user['phone'] ?? 'Não definido') ?>" readonly
                                   style="opacity:0.7;cursor:not-allowed;">
                        </div>
                    </div>
                    <p class="mt-2 mb-0" style="font-size:0.82rem;color:#888;">
                        <i class="fas fa-info-circle me-1"></i>
                        Para alterar os teus dados vai ao
                        <a href="profile.php" style="color:var(--forge-orange);">perfil</a>.
                    </p>
                </div>

                <!-- lista dos workshops que estao a ser comprados -->
                <div class="forge-info-box">
                    <h5 style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:var(--forge-orange);font-size:1.3rem;margin-bottom:1.2rem;">
                        <i class="fas fa-ticket-alt me-2"></i>Bilhetes a Comprar
                    </h5>

                    <?php foreach ($items as $item):
                        $icon     = $categoryIcons[$item['category']] ?? 'fa-wrench';
                        $subtotal = $item['price'] * $item['quantity'];
                    ?>
                    <div style="display:flex;align-items:center;gap:1rem;padding:1rem 0;border-bottom:1px solid #333;">
                        <div style="width:48px;height:48px;background:rgba(255,107,0,0.12);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="fas <?= $icon ?>" style="color:var(--forge-orange);font-size:1.2rem;"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div style="font-weight:700;color:white;font-size:0.95rem;"><?= clean($item['title']) ?></div>
                            <div style="color:#aaa;font-size:0.82rem;margin-top:2px;">
                                <i class="fas fa-calendar text-warning me-1"></i><?= formatDate($item['event_date']) ?>
                                &bull;
                                <i class="fas fa-map-marker-alt text-warning ms-1 me-1"></i><?= clean($item['location']) ?>
                            </div>
                        </div>
                        <div style="text-align:right;flex-shrink:0;">
                            <div style="color:#aaa;font-size:0.8rem;"><?= $item['quantity'] ?>x <?= formatPrice($item['price']) ?></div>
                            <div style="color:var(--forge-yellow);font-weight:800;font-size:1.05rem;"><?= formatPrice($subtotal) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- coluna direita - total e confirmacao -->
            <div class="col-lg-5">
                <div class="cart-total-box" style="position:sticky;top:90px;">
                    <h5 style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:white;margin-bottom:1.5rem;">
                        <i class="fas fa-receipt me-2 text-warning"></i>Resumo Final
                    </h5>

                    <?php foreach ($items as $item): ?>
                        <div class="d-flex justify-content-between mb-2" style="font-size:0.88rem;color:#cccccc;">
                            <span><?= mb_substr(clean($item['title']),0,24) ?>... x<?= $item['quantity'] ?></span>
                            <span><?= formatPrice($item['price'] * $item['quantity']) ?></span>
                        </div>
                    <?php endforeach; ?>

                    <hr style="border-color:#444;margin:1rem 0;">

                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span style="color:#aaa;font-size:0.9rem;">Subtotal</span>
                        <span style="color:white;font-weight:600;"><?= formatPrice($grandTotal) ?></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span style="color:#aaa;font-size:0.9rem;">Taxa de serviço</span>
                        <span style="color:var(--forge-green);font-weight:600;">Grátis</span>
                    </div>

                    <div style="background:rgba(255,208,0,0.06);border:1px solid rgba(255,208,0,0.2);border-radius:8px;padding:1rem;margin-bottom:1.5rem;text-align:center;">
                        <div style="color:#aaa;font-size:0.85rem;margin-bottom:4px;">Total a pagar</div>
                        <div style="font-size:2.5rem;font-weight:800;color:var(--forge-yellow);line-height:1;">
                            <?= formatPrice($grandTotal) ?>
                        </div>
                    </div>

                    <!-- metodo de pagamento simulado -->
                    <div style="background:rgba(255,255,255,0.03);border:1px solid #333;border-radius:8px;padding:1rem;margin-bottom:1.5rem;">
                        <div style="color:#aaa;font-size:0.82rem;margin-bottom:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;">
                            Método de pagamento
                        </div>
                        <label style="display:flex;align-items:center;gap:0.8rem;cursor:pointer;color:#cccccc;">
                            <input type="radio" name="payment" value="mb" checked
                                   style="accent-color:var(--forge-orange);width:16px;height:16px;">
                            <i class="fas fa-university" style="color:var(--forge-orange);width:20px;"></i>
                            Multibanco / MB Way
                        </label>
                        <label style="display:flex;align-items:center;gap:0.8rem;cursor:pointer;color:#cccccc;margin-top:0.6rem;">
                            <input type="radio" name="payment" value="card"
                                   style="accent-color:var(--forge-orange);width:16px;height:16px;">
                            <i class="fas fa-credit-card" style="color:var(--forge-orange);width:20px;"></i>
                            Cartão de Crédito / Débito
                        </label>
                    </div>

                    <!-- botao de confirmacao com modal -->
                    <button type="button" onclick="showConfirmModal()"
                            class="forge-btn-yellow btn w-100 mb-2"
                            style="font-weight:800;padding:0.9rem;font-size:1rem;">
                        <i class="fas fa-lock me-2"></i>Confirmar Compra
                    </button>
                    <a href="cart.php" class="btn w-100" style="border:1px solid #444;color:#aaa;">
                        <i class="fas fa-arrow-left me-2"></i>Voltar ao carrinho
                    </a>

                    <p class="text-center mt-3 mb-0" style="color:#555;font-size:0.78rem;">
                        <i class="fas fa-shield-alt me-1"></i>Compra segura e protegida
                    </p>
                </div>
            </div>
        </div>

        <!-- campo hidden para o submit real - o modal confirma e submete -->
        <input type="hidden" name="confirm_order" value="1">
    </form>
</div>

<!-- Modal de confirmacao de compra -->
<div class="modal fade" id="confirmModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background:var(--forge-gray);border:2px solid var(--forge-orange);border-radius:14px;">
            <div class="modal-header" style="border-color:#444;">
                <h5 class="modal-title" style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:var(--forge-orange);font-size:1.5rem;">
                    <i class="fas fa-shopping-bag me-2"></i>Confirmar Compra
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="color:#cccccc;">
                <p>Estás prestes a comprar <strong style="color:white;"><?= count($items) ?> workshop(s)</strong> por um total de:</p>
                <div style="text-align:center;font-size:2.2rem;font-weight:800;color:var(--forge-yellow);margin:1rem 0;">
                    <?= formatPrice($grandTotal) ?>
                </div>
                <p class="mb-0" style="font-size:0.88rem;color:#888;">
                    <i class="fas fa-info-circle me-1"></i>
                    Após confirmar, os bilhetes ficam registados no teu perfil.
                </p>
            </div>
            <div class="modal-footer" style="border-color:#444;">
                <button type="button" class="btn" data-bs-dismiss="modal"
                        style="border:1px solid #555;color:#aaa;">Cancelar</button>
                <button type="button" onclick="document.querySelector('form').submit()"
                        class="forge-btn-yellow btn" style="font-weight:800;padding:0.6rem 1.5rem;">
                    <i class="fas fa-check me-2"></i>Confirmar e Pagar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function showConfirmModal() {
    new bootstrap.Modal(document.getElementById('confirmModal')).show();
}
</script>

<?php require_once 'includes/footer.php'; ?>
