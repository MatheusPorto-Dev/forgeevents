<?php
// admin - historico de compras de um utilizador especifico
$pageTitle = 'Compras do Utilizador';
$isAdmin   = true;
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) redirect('../login.php');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) redirect('users.php');

// busco os dados do utilizador
$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$user) redirect('users.php');

// busco todas as compras deste utilizador
$sql  = "SELECT p.*, e.title, e.event_date, e.event_time, e.location, e.category
         FROM purchases p
         JOIN events e ON p.event_id = e.id
         WHERE p.user_id = ?
         ORDER BY p.purchased_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$purchases = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$totalSpent = array_sum(array_column($purchases, 'total_price'));

$success = '';
// atualizar o status de uma compra
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $purchase_id = (int)$_POST['purchase_id'];
    $newStatus   = in_array($_POST['status'], ['pendente','confirmado','cancelado']) ? $_POST['status'] : 'pendente';

    $upd = mysqli_prepare($conn, "UPDATE purchases SET status = ? WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($upd, 'sii', $newStatus, $purchase_id, $id);
    mysqli_stmt_execute($upd);

    $success = 'Estado da compra atualizado!';

    // recarrego as compras depois de atualizar
    $stmt2 = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt2, 'i', $id);
    mysqli_stmt_execute($stmt2);
    $purchases = mysqli_fetch_all(mysqli_stmt_get_result($stmt2), MYSQLI_ASSOC);
    $totalSpent = array_sum(array_column($purchases, 'total_price'));
}

require_once '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <div class="col-lg-10">
            <div class="d-flex align-items-center gap-3 mb-4">
                <a href="users.php" class="btn" style="border:1px solid #444;color:#999;">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <h1 class="forge-section-title mb-0">
                    <i class="fas fa-shopping-bag me-3 text-warning"></i>
                    Compras de <?= clean($user['name']) ?>
                </h1>
            </div>

            <?php if ($success): echo showAlert($success, 'success'); endif; ?>

            <!-- resumo do utilizador -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="forge-stat-card">
                        <div class="forge-stat-number"><?= count($purchases) ?></div>
                        <div class="forge-stat-label">Total de compras</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="forge-stat-card yellow">
                        <div class="forge-stat-number"><?= number_format($totalSpent, 0) ?>€</div>
                        <div class="forge-stat-label">Total gasto</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="forge-stat-card green">
                        <div class="forge-stat-number">
                            <?= count(array_filter($purchases, fn($p) => $p['status'] === 'confirmado')) ?>
                        </div>
                        <div class="forge-stat-label">Confirmadas</div>
                    </div>
                </div>
            </div>

            <!-- tabela de compras -->
            <div class="forge-info-box">
                <h5 style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:var(--forge-orange);margin-bottom:1.5rem;">
                    <i class="fas fa-history me-2"></i>Histórico completo
                </h5>

                <?php if (empty($purchases)): ?>
                    <div class="forge-empty" style="padding:2rem;">
                        <i class="fas fa-ticket-alt"></i>
                        <p>Este utilizador ainda não fez compras.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table forge-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Workshop</th>
                                    <th>Data do Evento</th>
                                    <th>Qtd</th>
                                    <th>Total</th>
                                    <th>Comprado em</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($purchases as $i => $p): ?>
                                    <tr>
                                        <td style="color:#666;"><?= $i + 1 ?></td>
                                        <td>
                                            <div style="font-weight:700;color:white;"><?= clean($p['title']) ?></div>
                                            <div class="text-muted" style="font-size:0.8rem;">
                                                <i class="fas fa-map-marker-alt me-1"></i><?= clean($p['location']) ?>
                                            </div>
                                        </td>
                                        <td><?= formatDate($p['event_date']) ?></td>
                                        <td><?= $p['quantity'] ?>x</td>
                                        <td style="color:var(--forge-yellow);font-weight:700;">
                                            <?= formatPrice($p['total_price']) ?>
                                        </td>
                                        <td class="text-muted" style="font-size:0.85rem;">
                                            <?= date('d/m/Y H:i', strtotime($p['purchased_at'])) ?>
                                        </td>
                                        <td>
                                            <?php if ($p['status'] === 'pendente'): ?>
                                                <div class="d-flex gap-1 flex-wrap">
                                                    <form method="POST">
                                                        <input type="hidden" name="purchase_id" value="<?= $p['id'] ?>">
                                                        <input type="hidden" name="status" value="confirmado">
                                                        <button type="submit" name="update_status" class="btn btn-sm"
                                                                style="background:rgba(45,198,83,0.15);color:var(--forge-green);border:1px solid var(--forge-green);font-weight:700;">
                                                            <i class="fas fa-check me-1"></i>Confirmar
                                                        </button>
                                                    </form>
                                                    <form method="POST">
                                                        <input type="hidden" name="purchase_id" value="<?= $p['id'] ?>">
                                                        <input type="hidden" name="status" value="cancelado">
                                                        <button type="submit" name="update_status" class="btn btn-sm"
                                                                style="background:rgba(230,57,70,0.15);color:var(--forge-red);border:1px solid var(--forge-red);font-weight:700;">
                                                            <i class="fas fa-times me-1"></i>Cancelar
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php elseif ($p['status'] === 'confirmado'): ?>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span style="color:var(--forge-green);font-weight:700;">
                                                        <i class="fas fa-check-circle me-1"></i>Confirmado
                                                    </span>
                                                    <form method="POST">
                                                        <input type="hidden" name="purchase_id" value="<?= $p['id'] ?>">
                                                        <input type="hidden" name="status" value="pendente">
                                                        <button type="submit" name="update_status" class="btn btn-sm"
                                                                style="background:rgba(255,208,0,0.1);color:var(--forge-yellow);border:1px solid var(--forge-yellow);font-size:0.75rem;">
                                                            <i class="fas fa-undo me-1"></i>Reverter
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php else: ?>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span style="color:var(--forge-red);font-weight:700;">
                                                        <i class="fas fa-ban me-1"></i>Cancelado
                                                    </span>
                                                    <form method="POST">
                                                        <input type="hidden" name="purchase_id" value="<?= $p['id'] ?>">
                                                        <input type="hidden" name="status" value="pendente">
                                                        <button type="submit" name="update_status" class="btn btn-sm"
                                                                style="background:rgba(255,208,0,0.1);color:var(--forge-yellow);border:1px solid var(--forge-yellow);font-size:0.75rem;">
                                                            <i class="fas fa-redo me-1"></i>Reativar
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
