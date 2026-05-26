<?php
// admin - listagem de todas as compras do sistema
$pageTitle = 'Gerir Compras';
$isAdmin   = true;
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) redirect('../login.php');

$success = '';

// atualizo o estado e redireciono para a pagina recarregar com dados frescos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $purchase_id = (int)$_POST['purchase_id'];
    $newStatus   = in_array($_POST['status'], ['pendente','confirmado','cancelado']) ? $_POST['status'] : 'pendente';

    $upd = mysqli_prepare($conn, "UPDATE purchases SET status = ? WHERE id = ?");
    mysqli_stmt_bind_param($upd, 'si', $newStatus, $purchase_id);
    mysqli_stmt_execute($upd);
    redirect('purchases.php?updated=1');
}

if (isset($_GET['updated'])) $success = 'Estado atualizado com sucesso!';

// filtro por estado e pesquisa
$statusFilter = clean($_GET['status'] ?? '');
$search       = clean($_GET['search'] ?? '');

$sql    = "SELECT p.*, u.name as user_name, u.email as user_email, e.title as event_title, e.event_date
           FROM purchases p
           JOIN users u ON p.user_id = u.id
           JOIN events e ON p.event_id = e.id
           WHERE 1=1";
$params = [];
$types  = '';

if ($statusFilter) {
    $sql    .= " AND p.status = ?";
    $params[] = $statusFilter;
    $types   .= 's';
}

if ($search) {
    $like     = "%$search%";
    $sql     .= " AND (u.name LIKE ? OR e.title LIKE ?)";
    $params[] = $like;
    $params[] = $like;
    $types   .= 'ss';
}

$sql .= " ORDER BY p.purchased_at DESC";

if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, $sql);
}
$purchases = mysqli_fetch_all($result, MYSQLI_ASSOC);

// totais para o resumo
$totals = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT
        COUNT(*) as total,
        SUM(CASE WHEN status='confirmado' THEN total_price ELSE 0 END) as revenue,
        SUM(CASE WHEN status='pendente'   THEN 1 ELSE 0 END) as pendentes,
        SUM(CASE WHEN status='cancelado'  THEN 1 ELSE 0 END) as cancelados
     FROM purchases"));

require_once '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <div class="col-lg-10">
            <h1 class="forge-section-title mb-4">
                <i class="fas fa-shopping-bag me-3 text-warning"></i>Gerir Compras
            </h1>

            <?php if ($success): echo showAlert($success, 'success'); endif; ?>

            <!-- resumo rapido -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="forge-stat-card">
                        <div class="forge-stat-number"><?= $totals['total'] ?></div>
                        <div class="forge-stat-label">Total</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="forge-stat-card green">
                        <div class="forge-stat-number"><?= number_format($totals['revenue'],0) ?>€</div>
                        <div class="forge-stat-label">Receita</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="forge-stat-card yellow">
                        <div class="forge-stat-number"><?= $totals['pendentes'] ?></div>
                        <div class="forge-stat-label">Pendentes</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="forge-stat-card red">
                        <div class="forge-stat-number"><?= $totals['cancelados'] ?></div>
                        <div class="forge-stat-label">Canceladas</div>
                    </div>
                </div>
            </div>

            <!-- filtros -->
            <form method="GET" class="mb-4 d-flex gap-2 flex-wrap">
                <input type="text" name="search" class="forge-form-control form-control"
                       placeholder="Pesquisar utilizador ou workshop..."
                       value="<?= clean($search) ?>" style="max-width:280px;">
                <select name="status" class="forge-form-control form-control form-select"
                        style="background:var(--forge-gray);color:var(--forge-light);max-width:180px;">
                    <option value="">Todos os estados</option>
                    <option value="confirmado" <?= $statusFilter==='confirmado'?'selected':'' ?>>Confirmado</option>
                    <option value="pendente"   <?= $statusFilter==='pendente'  ?'selected':'' ?>>Pendente</option>
                    <option value="cancelado"  <?= $statusFilter==='cancelado' ?'selected':'' ?>>Cancelado</option>
                </select>
                <button type="submit" class="forge-btn btn">
                    <i class="fas fa-filter me-1"></i>Filtrar
                </button>
                <?php if ($search || $statusFilter): ?>
                    <a href="purchases.php" class="btn" style="border:1px solid #444;color:#999;">
                        <i class="fas fa-times"></i> Limpar
                    </a>
                <?php endif; ?>
            </form>

            <p style="color:#888;font-size:0.88rem;margin-bottom:1rem;">
                <?= count($purchases) ?> compra(s) encontrada(s)
            </p>

            <!-- tabela -->
            <div class="table-responsive">
                <table class="table forge-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Utilizador</th>
                            <th>Workshop</th>
                            <th>Data Evento</th>
                            <th>Qtd</th>
                            <th>Total</th>
                            <th>Data Compra</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($purchases)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4" style="color:#666;">
                                    Nenhuma compra encontrada.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($purchases as $i => $p): ?>
                                <tr>
                                    <td style="color:#666;"><?= $i + 1 ?></td>
                                    <td>
                                        <div style="font-weight:700;color:white;"><?= clean($p['user_name']) ?></div>
                                        <div style="color:#888;font-size:0.78rem;"><?= clean($p['user_email']) ?></div>
                                    </td>
                                    <td style="color:#ccc;font-size:0.9rem;">
                                        <?= mb_substr(clean($p['event_title']), 0, 30) ?>
                                    </td>
                                    <td style="color:#aaa;font-size:0.85rem;">
                                        <?= date('d/m/Y', strtotime($p['event_date'])) ?>
                                    </td>
                                    <td style="color:#ccc;"><?= $p['quantity'] ?>x</td>
                                    <td style="color:var(--forge-yellow);font-weight:700;">
                                        <?= formatPrice($p['total_price']) ?>
                                    </td>
                                    <td style="color:#888;font-size:0.83rem;">
                                        <?= date('d/m/Y H:i', strtotime($p['purchased_at'])) ?>
                                    </td>
                                    <td>
                                        <?php if ($p['status'] === 'pendente'): ?>
                                            <!-- pendente: mostro botoes de confirmar e cancelar -->
                                            <div class="d-flex gap-1 flex-wrap">
                                                <form method="POST">
                                                    <input type="hidden" name="purchase_id" value="<?= $p['id'] ?>">
                                                    <input type="hidden" name="status" value="confirmado">
                                                    <button type="submit" name="update_status"
                                                            class="btn btn-sm"
                                                            style="background:rgba(45,198,83,0.15);color:var(--forge-green);border:1px solid var(--forge-green);font-weight:700;white-space:nowrap;"
                                                            title="Confirmar esta compra">
                                                        <i class="fas fa-check me-1"></i>Confirmar
                                                    </button>
                                                </form>
                                                <form method="POST">
                                                    <input type="hidden" name="purchase_id" value="<?= $p['id'] ?>">
                                                    <input type="hidden" name="status" value="cancelado">
                                                    <button type="submit" name="update_status"
                                                            class="btn btn-sm"
                                                            style="background:rgba(230,57,70,0.15);color:var(--forge-red);border:1px solid var(--forge-red);font-weight:700;white-space:nowrap;"
                                                            title="Cancelar esta compra">
                                                        <i class="fas fa-times me-1"></i>Cancelar
                                                    </button>
                                                </form>
                                            </div>
                                        <?php elseif ($p['status'] === 'confirmado'): ?>
                                            <!-- confirmado: mostro o estado e botao para reverter -->
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <span style="color:var(--forge-green);font-weight:700;">
                                                    <i class="fas fa-check-circle me-1"></i>Confirmado
                                                </span>
                                                <form method="POST">
                                                    <input type="hidden" name="purchase_id" value="<?= $p['id'] ?>">
                                                    <input type="hidden" name="status" value="pendente">
                                                    <button type="submit" name="update_status"
                                                            class="btn btn-sm"
                                                            style="background:rgba(255,208,0,0.1);color:var(--forge-yellow);border:1px solid var(--forge-yellow);font-size:0.75rem;"
                                                            title="Reverter para pendente">
                                                        <i class="fas fa-undo me-1"></i>Reverter
                                                    </button>
                                                </form>
                                            </div>
                                        <?php else: ?>
                                            <!-- cancelado: mostro o estado e botao para reativar -->
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <span style="color:var(--forge-red);font-weight:700;">
                                                    <i class="fas fa-ban me-1"></i>Cancelado
                                                </span>
                                                <form method="POST">
                                                    <input type="hidden" name="purchase_id" value="<?= $p['id'] ?>">
                                                    <input type="hidden" name="status" value="pendente">
                                                    <button type="submit" name="update_status"
                                                            class="btn btn-sm"
                                                            style="background:rgba(255,208,0,0.1);color:var(--forge-yellow);border:1px solid var(--forge-yellow);font-size:0.75rem;"
                                                            title="Reativar para pendente">
                                                        <i class="fas fa-redo me-1"></i>Reativar
                                                    </button>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
