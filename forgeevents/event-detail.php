<?php
// pagina de detalhe do evento
// inicio tudo antes do header para poder fazer redirects sem erros
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) redirect('events.php');

// busco o evento pelo id
$stmt = mysqli_prepare($conn, "SELECT * FROM events WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$event = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$event) redirect('events.php');

$pageTitle = clean($event['title']);
$available = $event['capacity'] - $event['tickets_sold'];
$percent   = ($event['capacity'] > 0) ? ($event['tickets_sold'] / $event['capacity']) * 100 : 0;

$categoryIcons = [
    'Soldadura'    => 'fa-fire',
    'Mecânica'     => 'fa-car',
    'Carpintaria'  => 'fa-tree',
    'Eletricidade' => 'fa-bolt',
    'Serralharia'  => 'fa-tools',
    'Pintura'      => 'fa-paint-roller',
    'Hidráulica'   => 'fa-tint',
    'Tecnologia'   => 'fa-microchip',
];
$icon = $categoryIcons[$event['category']] ?? 'fa-wrench';

$success = '';
$error   = '';

// processo a adicao ao carrinho antes do header
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!isLoggedIn()) redirect('login.php');

    $qty     = max(1, (int)($_POST['quantity'] ?? 1));
    $user_id = $_SESSION['user_id'];

    if ($qty > $available) {
        $error = 'Não há bilhetes suficientes disponíveis!';
    } else {
        $check = mysqli_prepare($conn, "SELECT id, quantity FROM cart WHERE user_id = ? AND event_id = ?");
        mysqli_stmt_bind_param($check, 'ii', $user_id, $id);
        mysqli_stmt_execute($check);
        $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($check));

        if ($existing) {
            $newQty = $existing['quantity'] + $qty;
            $upd    = mysqli_prepare($conn, "UPDATE cart SET quantity = ? WHERE id = ?");
            mysqli_stmt_bind_param($upd, 'ii', $newQty, $existing['id']);
            mysqli_stmt_execute($upd);
        } else {
            $ins = mysqli_prepare($conn, "INSERT INTO cart (user_id, event_id, quantity) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($ins, 'iii', $user_id, $id, $qty);
            mysqli_stmt_execute($ins);
        }
        $success = 'Bilhete adicionado ao carrinho! <a href="cart.php" style="color:var(--forge-yellow)">Ver carrinho</a>';
    }
}

require_once 'includes/header.php';
?>

<!-- breadcrumb + titulo do evento -->
<div class="forge-event-header">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb" style="background:transparent;padding:0;margin:0;">
                <li class="breadcrumb-item"><a href="index.php" style="color:var(--forge-orange)">Início</a></li>
                <li class="breadcrumb-item"><a href="events.php" style="color:var(--forge-orange)">Workshops</a></li>
                <li class="breadcrumb-item active" style="color:#aaa;"><?= clean($event['title']) ?></li>
            </ol>
        </nav>
        <span class="forge-badge mb-3 d-inline-block">
            <i class="fas <?= $icon ?> me-1"></i><?= clean($event['category']) ?>
        </span>
        <h1 style="font-family:'Bebas Neue',sans-serif;font-size:2.8rem;letter-spacing:2px;color:white;margin-bottom:0.5rem;">
            <?= clean($event['title']) ?>
        </h1>
        <p style="color:#cccccc;margin:0;">
            <i class="fas fa-calendar text-warning me-2"></i><?= formatDate($event['event_date']) ?>
            &nbsp;&bull;&nbsp;
            <i class="fas fa-clock text-warning me-2"></i><?= formatTime($event['event_time']) ?>
            &nbsp;&bull;&nbsp;
            <i class="fas fa-map-marker-alt text-warning me-2"></i><?= clean($event['location']) ?>
        </p>
    </div>
</div>

<!-- conteudo principal -->
<div class="container py-5">

    <?php if ($error):   echo showAlert($error, 'danger');  endif; ?>
    <?php if ($success): echo showAlert($success, 'success'); endif; ?>

    <div class="row g-4">

        <!-- COLUNA ESQUERDA - imagem + descricao + disponibilidade -->
        <div class="col-lg-8">

            <!-- imagem do evento ou icone placeholder -->
            <div style="width:100%;height:280px;background:linear-gradient(135deg,#2D1500,#1A1A1A);border-radius:10px;display:flex;align-items:center;justify-content:center;margin-bottom:1.5rem;border:1px solid #444;overflow:hidden;">
                <?php if ($event['image']): ?>
                    <img src="uploads/<?= clean($event['image']) ?>" alt="<?= clean($event['title']) ?>"
                         style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>
                    <i class="fas <?= $icon ?>" style="font-size:6rem;color:var(--forge-orange);opacity:0.7;"></i>
                <?php endif; ?>
            </div>

            <!-- descricao -->
            <div class="forge-info-box mb-4">
                <h4 style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:var(--forge-orange);font-size:1.5rem;margin-bottom:1rem;">
                    <i class="fas fa-info-circle me-2"></i>Sobre este Workshop
                </h4>
                <p style="color:#dddddd;line-height:1.9;margin:0;">
                    <?= nl2br(clean($event['description'])) ?>
                </p>
            </div>

            <!-- disponibilidade de vagas -->
            <div class="forge-info-box">
                <h5 style="font-family:'Bebas Neue',sans-serif;color:white;letter-spacing:1px;margin-bottom:1rem;">
                    Disponibilidade de Vagas
                </h5>
                <div class="d-flex justify-content-between mb-2" style="color:#cccccc;font-size:0.9rem;">
                    <span><?= $event['tickets_sold'] ?> bilhetes vendidos</span>
                    <span><?= $available ?> vagas disponíveis</span>
                </div>
                <div class="forge-progress" style="height:10px;">
                    <div class="forge-progress-bar" style="width:<?= min($percent,100) ?>%;"></div>
                </div>
                <p style="color:#aaa;font-size:0.85rem;margin-top:0.5rem;margin-bottom:0;">
                    Capacidade total: <?= $event['capacity'] ?> participantes
                </p>
            </div>

        </div>

        <!-- COLUNA DIREITA - info + caixa de compra -->
        <div class="col-lg-4">

            <!-- box de informacoes rapidas -->
            <div class="forge-info-box mb-4">
                <h5 style="font-family:'Bebas Neue',sans-serif;color:white;letter-spacing:1px;margin-bottom:1rem;">
                    Informações
                </h5>

                <div class="forge-info-item">
                    <i class="fas fa-calendar"></i>
                    <div>
                        <div style="font-size:0.78rem;color:#aaa;">Data</div>
                        <div style="font-weight:600;color:white;"><?= formatDate($event['event_date']) ?></div>
                    </div>
                </div>

                <div class="forge-info-item">
                    <i class="fas fa-clock"></i>
                    <div>
                        <div style="font-size:0.78rem;color:#aaa;">Hora</div>
                        <div style="font-weight:600;color:white;"><?= formatTime($event['event_time']) ?></div>
                    </div>
                </div>

                <div class="forge-info-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <div>
                        <div style="font-size:0.78rem;color:#aaa;">Local</div>
                        <div style="font-weight:600;color:white;"><?= clean($event['location']) ?></div>
                    </div>
                </div>

                <div class="forge-info-item">
                    <i class="fas fa-users"></i>
                    <div>
                        <div style="font-size:0.78rem;color:#aaa;">Vagas disponíveis</div>
                        <div style="font-weight:700;color:<?= $available > 0 ? 'var(--forge-green)' : 'var(--forge-red)' ?>;">
                            <?= $available > 0 ? $available . ' vagas' : 'Esgotado' ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- caixa de compra -->
            <div class="cart-total-box">
                <div class="text-center mb-4">
                    <div style="font-size:2.8rem;font-weight:800;color:var(--forge-yellow);line-height:1;">
                        <?= formatPrice($event['price']) ?>
                    </div>
                    <div style="color:#aaa;font-size:0.85rem;margin-top:4px;">por bilhete</div>
                </div>

                <?php if ($available > 0): ?>
                    <?php if (isLoggedIn()): ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label" style="color:#cccccc;">Quantidade</label>
                                <!-- botoes +/- para escolher a quantidade -->
                                <div class="d-flex align-items-center justify-content-center gap-3 mt-2">
                                    <button type="button" onclick="changeDetailQty(-1)"
                                            style="width:38px;height:38px;border-radius:8px;border:2px solid var(--forge-orange);background:rgba(255,107,0,0.1);color:var(--forge-orange);font-size:1.3rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all 0.2s;"
                                            onmouseover="this.style.background='rgba(255,107,0,0.25)'"
                                            onmouseout="this.style.background='rgba(255,107,0,0.1)'">
                                        −
                                    </button>
                                    <span id="detail-qty-display"
                                          style="font-family:'Bebas Neue',sans-serif;font-size:2rem;color:var(--forge-yellow);min-width:40px;text-align:center;line-height:1;">
                                        1
                                    </span>
                                    <button type="button" onclick="changeDetailQty(1)"
                                            style="width:38px;height:38px;border-radius:8px;border:2px solid var(--forge-orange);background:rgba(255,107,0,0.1);color:var(--forge-orange);font-size:1.3rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all 0.2s;"
                                            onmouseover="this.style.background='rgba(255,107,0,0.25)'"
                                            onmouseout="this.style.background='rgba(255,107,0,0.1)'">
                                        +
                                    </button>
                                </div>
                                <input type="hidden" name="quantity" id="detail-qty-input" value="1">
                                <div class="text-center mt-1" style="color:#888;font-size:0.8rem;">
                                    máx. <?= min($available, 10) ?> por compra
                                </div>
                            </div>
                            <button type="submit" name="add_to_cart" class="forge-btn btn w-100 mb-2 mt-3">
                                <i class="fas fa-shopping-cart me-2"></i>Adicionar ao carrinho
                            </button>
                            <a href="cart.php" class="btn w-100"
                               style="border:1px solid #555;color:#cccccc;">
                                <i class="fas fa-eye me-2"></i>Ver carrinho
                            </a>
                        </form>
                        <script>
                        var detailQty = 1;
                        var detailMax = <?= min($available, 10) ?>;
                        function changeDetailQty(delta) {
                            detailQty = Math.max(1, Math.min(detailMax, detailQty + delta));
                            document.getElementById('detail-qty-display').textContent = detailQty;
                            document.getElementById('detail-qty-input').value = detailQty;
                        }
                        </script>
                    <?php else: ?>
                        <a href="login.php" class="forge-btn btn w-100 mb-2">
                            <i class="fas fa-sign-in-alt me-2"></i>Entrar para comprar
                        </a>
                        <p class="text-center mb-0" style="color:#aaa;font-size:0.85rem;">
                            Não tens conta?
                            <a href="login.php?tab=register" style="color:var(--forge-orange);">Regista-te grátis</a>
                        </p>
                    <?php endif; ?>
                <?php else: ?>
                    <button class="btn w-100" disabled
                            style="background:#2a2a2a;color:#555;cursor:not-allowed;border:1px solid #333;">
                        <i class="fas fa-ban me-2"></i>Esgotado
                    </button>
                <?php endif; ?>
            </div>

            <!-- link voltar -->
            <div class="text-center mt-3">
                <a href="events.php" style="color:#aaa;font-size:0.9rem;text-decoration:none;">
                    <i class="fas fa-arrow-left me-1"></i>Voltar aos workshops
                </a>
            </div>

        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
