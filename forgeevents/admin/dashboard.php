<?php
// painel de administracao - dashboard com visao geral do sistema
$pageTitle = 'Dashboard';
$isAdmin   = true;
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

// so o admin pode entrar aqui
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// busco as estatisticas gerais para o dashboard
$totalUsers     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM users WHERE role='user'"))['t'];
$totalEvents    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM events"))['t'];
$totalPurchases = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM purchases"))['t'];
$totalRevenue   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_price) as t FROM purchases WHERE status='confirmado'"))['t'] ?? 0;

// ultimas 5 compras para mostrar no dashboard
$recentPurchases = mysqli_fetch_all(
    mysqli_query($conn, "SELECT p.*, u.name as user_name, e.title as event_title
                         FROM purchases p
                         JOIN users u ON p.user_id = u.id
                         JOIN events e ON p.event_id = e.id
                         ORDER BY p.purchased_at DESC LIMIT 5"),
    MYSQLI_ASSOC
);

// proximos 5 eventos
$upcomingEvents = mysqli_fetch_all(
    mysqli_query($conn, "SELECT * FROM events WHERE event_date >= CURDATE() ORDER BY event_date ASC LIMIT 5"),
    MYSQLI_ASSOC
);

require_once '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <!-- sidebar do admin -->
        <?php include 'sidebar.php'; ?>

        <!-- conteudo principal -->
        <div class="col-lg-10">
            <h1 class="forge-section-title mb-4">
                <i class="fas fa-tachometer-alt me-3 text-warning"></i>Dashboard
            </h1>

            <!-- cards de estatisticas -->
            <div class="row g-4 mb-5">
                <div class="col-md-3 col-6">
                    <div class="forge-stat-card">
                        <div class="forge-stat-number"><?= $totalEvents ?></div>
                        <div class="forge-stat-label"><i class="fas fa-calendar me-1"></i>Workshops</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="forge-stat-card yellow">
                        <div class="forge-stat-number"><?= $totalUsers ?></div>
                        <div class="forge-stat-label"><i class="fas fa-users me-1"></i>Utilizadores</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="forge-stat-card green">
                        <div class="forge-stat-number"><?= $totalPurchases ?></div>
                        <div class="forge-stat-label"><i class="fas fa-ticket-alt me-1"></i>Compras</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="forge-stat-card red">
                        <div class="forge-stat-number"><?= number_format($totalRevenue, 0) ?>€</div>
                        <div class="forge-stat-label"><i class="fas fa-euro-sign me-1"></i>Receita</div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- ultimas compras -->
                <div class="col-lg-7">
                    <div class="forge-info-box">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:var(--forge-orange);margin:0;">
                                <i class="fas fa-shopping-bag me-2"></i>Últimas Compras
                            </h5>
                            <a href="purchases.php" class="forge-btn-outline" style="font-size:0.8rem;padding:4px 12px;">Ver todas</a>
                        </div>
                        <?php if (empty($recentPurchases)): ?>
                            <p class="text-muted text-center py-3">Sem compras ainda.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table forge-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>Utilizador</th>
                                            <th>Workshop</th>
                                            <th>Total</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentPurchases as $p): ?>
                                            <tr>
                                                <td style="font-weight:600;"><?= clean($p['user_name']) ?></td>
                                                <td class="text-muted" style="font-size:0.9rem;">
                                                    <?= mb_substr(clean($p['event_title']), 0, 30) ?>...
                                                </td>
                                                <td style="color:var(--forge-yellow);font-weight:700;">
                                                    <?= formatPrice($p['total_price']) ?>
                                                </td>
                                                <td><span class="status-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- proximos eventos -->
                <div class="col-lg-5">
                    <div class="forge-info-box">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:var(--forge-orange);margin:0;">
                                <i class="fas fa-calendar-check me-2"></i>Próximos Eventos
                            </h5>
                            <a href="events.php" class="forge-btn-outline" style="font-size:0.8rem;padding:4px 12px;">Ver todos</a>
                        </div>
                        <?php if (empty($upcomingEvents)): ?>
                            <p class="text-muted text-center py-3">Sem eventos futuros.</p>
                        <?php else: ?>
                            <?php foreach ($upcomingEvents as $e):
                                $available = $e['capacity'] - $e['tickets_sold'];
                            ?>
                                <div class="d-flex align-items-center gap-3 mb-3 pb-3" style="border-bottom:1px solid #333;">
                                    <div style="width:45px;height:45px;background:rgba(255,107,0,0.12);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                        <i class="fas fa-calendar" style="color:var(--forge-orange);"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div style="font-weight:700;color:white;font-size:0.9rem;">
                                            <?= mb_substr(clean($e['title']), 0, 30) ?>
                                        </div>
                                        <div class="text-muted" style="font-size:0.8rem;">
                                            <?= formatDate($e['event_date']) ?>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div style="color:var(--forge-<?= $available > 0 ? 'green' : 'red' ?>);font-weight:700;font-size:0.85rem;">
                                            <?= $available ?> vagas
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
