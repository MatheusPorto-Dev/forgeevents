<?php
// admin - listagem de todos os eventos com opcoes de editar e apagar
$pageTitle = 'Gerir Workshops';
$isAdmin   = true;
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) redirect('../login.php');

$success = '';
$error   = '';

// apagar evento
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    // primeiro apago do carrinho e compras relacionadas para nao partir as FK
    mysqli_query($conn, "DELETE FROM cart WHERE event_id = $del_id");
    $del = mysqli_prepare($conn, "DELETE FROM events WHERE id = ?");
    mysqli_stmt_bind_param($del, 'i', $del_id);
    if (mysqli_stmt_execute($del)) {
        redirect('events.php?deleted=1');
    } else {
        $error = 'Erro ao apagar o workshop!';
    }
}

if (isset($_GET['deleted'])) $success = 'Workshop apagado com sucesso!';

// pesquisa na listagem do admin
$search = clean($_GET['search'] ?? '');
$sql    = "SELECT * FROM events";
if ($search) {
    $like = "%$search%";
    $stmt = mysqli_prepare($conn, "SELECT * FROM events WHERE title LIKE ? OR category LIKE ? OR location LIKE ? ORDER BY event_date DESC");
    mysqli_stmt_bind_param($stmt, 'sss', $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, "SELECT * FROM events ORDER BY event_date DESC");
}
$events = mysqli_fetch_all($result, MYSQLI_ASSOC);

require_once '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <div class="col-lg-10">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                <h1 class="forge-section-title mb-0">
                    <i class="fas fa-calendar-alt me-3 text-warning"></i>Gerir Workshops
                </h1>
                <a href="event-add.php" class="forge-btn btn">
                    <i class="fas fa-plus me-2"></i>Novo Workshop
                </a>
            </div>

            <?php if ($error):   echo showAlert($error, 'danger');  endif; ?>
            <?php if ($success): echo showAlert($success, 'success'); endif; ?>

            <!-- barra de pesquisa rapida -->
            <form method="GET" class="mb-4 d-flex gap-2">
                <input type="text" name="search" class="forge-form-control form-control"
                       placeholder="Pesquisar workshop..." value="<?= clean($search) ?>" style="max-width:350px;">
                <button type="submit" class="forge-btn btn">
                    <i class="fas fa-search"></i>
                </button>
                <?php if ($search): ?>
                    <a href="events.php" class="btn" style="border:1px solid #444;color:#999;">
                        <i class="fas fa-times"></i>
                    </a>
                <?php endif; ?>
            </form>

            <!-- tabela de eventos -->
            <div class="table-responsive">
                <table class="table forge-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Workshop</th>
                            <th>Data</th>
                            <th>Local</th>
                            <th>Preço</th>
                            <th>Vagas</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($events)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Nenhum workshop encontrado.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($events as $e):
                                $available = $e['capacity'] - $e['tickets_sold'];
                            ?>
                                <tr>
                                    <td style="color:#666;"><?= $e['id'] ?></td>
                                    <td>
                                        <div style="font-weight:700;color:white;"><?= clean($e['title']) ?></div>
                                        <div>
                                            <span class="forge-badge" style="font-size:0.72rem;"><?= clean($e['category']) ?></span>
                                        </div>
                                    </td>
                                    <td><?= formatDate($e['event_date']) ?><br>
                                        <span class="text-muted" style="font-size:0.83rem;"><?= formatTime($e['event_time']) ?></span>
                                    </td>
                                    <td class="text-muted" style="font-size:0.9rem;"><?= clean($e['location']) ?></td>
                                    <td style="color:var(--forge-yellow);font-weight:700;"><?= formatPrice($e['price']) ?></td>
                                    <td>
                                        <div style="font-weight:700;color:<?= $available > 0 ? 'var(--forge-green)' : 'var(--forge-red)' ?>">
                                            <?= $available ?>/<?= $e['capacity'] ?>
                                        </div>
                                        <div class="forge-progress mt-1" style="height:4px;width:80px;">
                                            <div class="forge-progress-bar"
                                                 style="width:<?= min(($e['tickets_sold']/$e['capacity'])*100, 100) ?>%"></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a href="../event-detail.php?id=<?= $e['id'] ?>"
                                               class="btn btn-sm" style="background:rgba(255,107,0,0.1);color:var(--forge-orange);border:1px solid var(--forge-orange);"
                                               title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="event-edit.php?id=<?= $e['id'] ?>"
                                               class="btn btn-sm" style="background:rgba(255,208,0,0.1);color:var(--forge-yellow);border:1px solid var(--forge-yellow);"
                                               title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="events.php?delete=<?= $e['id'] ?>"
                                               class="btn btn-sm btn-delete-confirm"
                                               style="background:rgba(230,57,70,0.1);color:var(--forge-red);border:1px solid var(--forge-red);"
                                               title="Apagar">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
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
