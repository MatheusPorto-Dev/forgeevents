<?php
// carrinho de compras - aqui o utilizador ve o que tem e pode remover ou ir para o checkout
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) redirect('login.php');

$pageTitle = 'Carrinho';
$user_id   = $_SESSION['user_id'];
$success   = '';
$error     = '';

// remover item do carrinho
if (isset($_GET['remove'])) {
    $cart_id = (int)$_GET['remove'];
    $del = mysqli_prepare($conn, "DELETE FROM cart WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($del, 'ii', $cart_id, $user_id);
    mysqli_stmt_execute($del);
    redirect('cart.php?removed=1');
}

if (isset($_GET['removed'])) $success = 'Bilhete removido do carrinho.';

// busco os itens do carrinho
$sql  = "SELECT c.id as cart_id, c.quantity, e.id as event_id, e.title, e.event_date,
                e.event_time, e.location, e.price, e.category, e.capacity, e.tickets_sold
         FROM cart c JOIN events e ON c.event_id = e.id
         WHERE c.user_id = ? ORDER BY c.added_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$items = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$grandTotal = 0;
foreach ($items as $item) $grandTotal += $item['price'] * $item['quantity'];

$categoryIcons = [
    'Soldadura'=>'fa-fire','Mecânica'=>'fa-car','Carpintaria'=>'fa-tree',
    'Eletricidade'=>'fa-bolt','Serralharia'=>'fa-tools','Pintura'=>'fa-paint-roller',
    'Hidráulica'=>'fa-tint','Tecnologia'=>'fa-microchip',
];

require_once 'includes/header.php';
?>

<div class="container py-5">
    <h1 class="forge-section-title"><i class="fas fa-shopping-cart me-3 text-warning"></i>O Meu Carrinho</h1>

    <?php if ($error):   echo showAlert($error, 'danger');  endif; ?>
    <?php if ($success): echo showAlert($success, 'success'); endif; ?>

    <?php if (empty($items)): ?>
        <div class="forge-empty" style="padding:5rem 2rem;">
            <i class="fas fa-shopping-cart"></i>
            <h4 style="color:#777;">O carrinho está vazio</h4>
            <p style="color:#aaa;">Ainda não adicionaste nenhum bilhete.</p>
            <a href="events.php" class="forge-btn btn mt-3"><i class="fas fa-calendar me-2"></i>Ver workshops</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <!-- lista de itens -->
            <div class="col-lg-8">
                <?php foreach ($items as $item):
                    $icon     = $categoryIcons[$item['category']] ?? 'fa-wrench';
                    $subtotal = $item['price'] * $item['quantity'];
                    $maxQty   = $item['capacity'] - $item['tickets_sold'];
                ?>
                <div class="cart-item" id="row-<?= $item['cart_id'] ?>"
                     data-price="<?= $item['price'] ?>"
                     data-cart-id="<?= $item['cart_id'] ?>"
                     data-max="<?= $maxQty ?>">
                    <!-- icone categoria -->
                    <div class="cart-item-icon">
                        <i class="fas <?= $icon ?>"></i>
                    </div>
                    <!-- info do evento -->
                    <div class="flex-grow-1 me-3">
                        <div style="font-family:'Bebas Neue',sans-serif;font-size:1.15rem;letter-spacing:0.5px;color:white;">
                            <?= clean($item['title']) ?>
                        </div>
                        <div style="color:#cccccc;font-size:0.85rem;margin-top:3px;">
                            <i class="fas fa-calendar text-warning me-1"></i><?= formatDate($item['event_date']) ?>
                            &nbsp;&bull;&nbsp;
                            <i class="fas fa-map-marker-alt text-warning me-1"></i><?= clean($item['location']) ?>
                        </div>
                    </div>
                    <!-- controlo de quantidade com botoes +/- -->
                    <div class="d-flex align-items-center gap-2 me-3">
                        <button class="qty-btn qty-minus"
                                onclick="changeQty(<?= $item['cart_id'] ?>, -1)"
                                style="width:32px;height:32px;border-radius:6px;border:1px solid var(--forge-orange);background:rgba(255,107,0,0.1);color:var(--forge-orange);font-size:1.1rem;cursor:pointer;display:flex;align-items:center;justify-content:center;font-weight:700;">
                            −
                        </button>
                        <span id="qty-<?= $item['cart_id'] ?>"
                              style="font-size:1.2rem;font-weight:800;color:var(--forge-yellow);min-width:28px;text-align:center;">
                            <?= $item['quantity'] ?>
                        </span>
                        <button class="qty-btn qty-plus"
                                onclick="changeQty(<?= $item['cart_id'] ?>, 1)"
                                style="width:32px;height:32px;border-radius:6px;border:1px solid var(--forge-orange);background:rgba(255,107,0,0.1);color:var(--forge-orange);font-size:1.1rem;cursor:pointer;display:flex;align-items:center;justify-content:center;font-weight:700;">
                            +
                        </button>
                    </div>
                    <!-- subtotal -->
                    <div class="text-end me-3" style="min-width:90px;">
                        <div style="color:#aaa;font-size:0.75rem;">Subtotal</div>
                        <div id="sub-<?= $item['cart_id'] ?>"
                             style="font-size:1.15rem;font-weight:800;color:var(--forge-orange);">
                            <?= formatPrice($subtotal) ?>
                        </div>
                    </div>
                    <!-- botao remover -->
                    <button onclick="confirmRemove(<?= $item['cart_id'] ?>, '<?= addslashes(clean($item['title'])) ?>')"
                            style="width:36px;height:36px;border-radius:6px;border:1px solid var(--forge-red);background:rgba(230,57,70,0.1);color:var(--forge-red);cursor:pointer;display:flex;align-items:center;justify-content:center;flex-shrink:0;"
                            title="Remover">
                        <i class="fas fa-trash" style="font-size:0.85rem;"></i>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- resumo e checkout -->
            <div class="col-lg-4">
                <div class="cart-total-box">
                    <h5 style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:white;margin-bottom:1.5rem;">
                        Resumo do Pedido
                    </h5>
                    <?php foreach ($items as $item): ?>
                        <div class="d-flex justify-content-between mb-2" style="font-size:0.88rem;color:#cccccc;">
                            <span><?= mb_substr(clean($item['title']),0,22) ?>... x<span id="qty-s-<?= $item['cart_id'] ?>"><?= $item['quantity'] ?></span></span>
                            <span id="sub-s-<?= $item['cart_id'] ?>"><?= formatPrice($item['price'] * $item['quantity']) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <hr style="border-color:#444;margin:1rem 0;">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span style="font-weight:700;color:white;font-size:1.1rem;">Total</span>
                        <span id="grand-total" style="font-size:2rem;font-weight:800;color:var(--forge-yellow);">
                            <?= formatPrice($grandTotal) ?>
                        </span>
                    </div>
                    <a href="checkout.php" class="forge-btn-yellow btn w-100 mb-2 text-center"
                       style="font-weight:800;padding:0.8rem;">
                        <i class="fas fa-credit-card me-2"></i>Ir para Checkout
                    </a>
                    <a href="events.php" class="btn w-100" style="border:1px solid #444;color:#aaa;">
                        <i class="fas fa-plus me-2"></i>Adicionar mais
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal de confirmacao de remocao - substituí o confirm() feio do browser -->
<div class="modal fade" id="removeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background:var(--forge-gray);border:1px solid var(--forge-red);border-radius:12px;">
            <div class="modal-header" style="border-color:#444;">
                <h5 class="modal-title" style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:var(--forge-red);font-size:1.4rem;">
                    <i class="fas fa-trash me-2"></i>Remover do Carrinho
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="color:#cccccc;">
                Tens a certeza que queres remover <strong id="remove-title" style="color:white;"></strong> do carrinho?
            </div>
            <div class="modal-footer" style="border-color:#444;">
                <button type="button" class="btn" data-bs-dismiss="modal"
                        style="border:1px solid #555;color:#aaa;">Cancelar</button>
                <a id="remove-link" href="#" class="btn"
                   style="background:var(--forge-red);color:white;font-weight:700;">
                    <i class="fas fa-trash me-2"></i>Remover
                </a>
            </div>
        </div>
    </div>
</div>

<script>
// precos dos itens - uso para calcular o total dinamicamente
const prices = {
    <?php foreach ($items as $item): ?>
    <?= $item['cart_id'] ?>: <?= $item['price'] ?>,
    <?php endforeach; ?>
};
const maxQtys = {
    <?php foreach ($items as $item): ?>
    <?= $item['cart_id'] ?>: <?= $item['capacity'] - $item['tickets_sold'] ?>,
    <?php endforeach; ?>
};
const quantities = {
    <?php foreach ($items as $item): ?>
    <?= $item['cart_id'] ?>: <?= $item['quantity'] ?>,
    <?php endforeach; ?>
};

// altero a quantidade com os botoes +/-
function changeQty(cartId, delta) {
    let current = quantities[cartId];
    let newQty  = current + delta;
    let max     = maxQtys[cartId];

    if (newQty < 1 || newQty > max) return;

    quantities[cartId] = newQty;

    // atualizo os numeros no ecra
    document.getElementById('qty-' + cartId).textContent  = newQty;
    document.getElementById('qty-s-' + cartId).textContent = newQty;

    // calculo o subtotal deste item
    let sub = prices[cartId] * newQty;
    document.getElementById('sub-' + cartId).textContent   = formatEur(sub);
    document.getElementById('sub-s-' + cartId).textContent = formatEur(sub);

    // recalculo o total geral
    let total = 0;
    for (let id in quantities) total += prices[id] * quantities[id];
    document.getElementById('grand-total').textContent = formatEur(total);
}

// formato o valor em euros
function formatEur(value) {
    return value.toFixed(2).replace('.', ',') + ' €';
}

// modal de confirmacao de remocao
function confirmRemove(cartId, title) {
    document.getElementById('remove-title').textContent = title;
    document.getElementById('remove-link').href = 'cart.php?remove=' + cartId;
    new bootstrap.Modal(document.getElementById('removeModal')).show();
}
</script>

<?php require_once 'includes/footer.php'; ?>
