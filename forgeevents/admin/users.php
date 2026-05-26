<?php
// admin - listagem e gestao de utilizadores
$pageTitle = 'Gerir Utilizadores';
$isAdmin   = true;
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) redirect('../login.php');

$success = '';
$error   = '';

// apagar utilizador - nao deixo apagar o proprio admin
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    if ($del_id === (int)$_SESSION['user_id']) {
        $error = 'Não podes apagar a tua própria conta!';
    } else {
        $del = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
        mysqli_stmt_bind_param($del, 'i', $del_id);
        if (mysqli_stmt_execute($del)) {
            redirect('users.php?deleted=1');
        } else {
            $error = 'Erro ao apagar o utilizador!';
        }
    }
}

if (isset($_GET['deleted'])) $success = 'Utilizador apagado com sucesso!';
if (isset($_GET['updated'])) $success = 'Utilizador atualizado com sucesso!';

// pesquisa
$search = clean($_GET['search'] ?? '');
if ($search) {
    $like = "%$search%";
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE name LIKE ? OR email LIKE ? ORDER BY created_at DESC");
    mysqli_stmt_bind_param($stmt, 'ss', $like, $like);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, "SELECT * FROM users ORDER BY created_at DESC");
}
$users = mysqli_fetch_all($result, MYSQLI_ASSOC);

require_once '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <div class="col-lg-10">
            <h1 class="forge-section-title mb-4">
                <i class="fas fa-users me-3 text-warning"></i>Gerir Utilizadores
            </h1>

            <?php if ($error):   echo showAlert($error, 'danger');  endif; ?>
            <?php if ($success): echo showAlert($success, 'success'); endif; ?>

            <!-- pesquisa rapida -->
            <form method="GET" class="mb-4 d-flex gap-2">
                <input type="text" name="search" class="forge-form-control form-control"
                       placeholder="Pesquisar por nome ou email..." value="<?= clean($search) ?>"
                       style="max-width:350px;">
                <button type="submit" class="forge-btn btn"><i class="fas fa-search"></i></button>
                <?php if ($search): ?>
                    <a href="users.php" class="btn" style="border:1px solid #444;color:#999;">
                        <i class="fas fa-times"></i>
                    </a>
                <?php endif; ?>
            </form>

            <div class="table-responsive">
                <table class="table forge-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nome</th>
                            <th>Email</th>
                            <th>Telemóvel</th>
                            <th>Tipo</th>
                            <th>Registado em</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Nenhum utilizador encontrado.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $u):
                                $isMe = ($u['id'] == $_SESSION['user_id']);
                            ?>
                                <tr>
                                    <td style="color:#666;"><?= $u['id'] ?></td>
                                    <td>
                                        <div style="font-weight:700;color:white;display:flex;align-items:center;gap:8px;">
                                            <!-- avatar com inicial -->
                                            <span style="width:32px;height:32px;background:linear-gradient(135deg,var(--forge-orange),var(--forge-yellow));border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-family:'Bebas Neue',sans-serif;font-size:1rem;color:white;flex-shrink:0;">
                                                <?= strtoupper(substr($u['name'], 0, 1)) ?>
                                            </span>
                                            <?= clean($u['name']) ?>
                                            <?php if ($isMe): ?>
                                                <span style="font-size:0.7rem;background:rgba(255,107,0,0.15);color:var(--forge-orange);padding:2px 8px;border-radius:10px;font-weight:600;">Tu</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="text-muted"><?= clean($u['email']) ?></td>
                                    <td class="text-muted"><?= clean($u['phone'] ?? '—') ?></td>
                                    <td>
                                        <?php if ($u['role'] === 'admin'): ?>
                                            <span style="color:var(--forge-yellow);font-weight:700;font-size:0.85rem;">
                                                <i class="fas fa-crown me-1"></i>Admin
                                            </span>
                                        <?php else: ?>
                                            <span style="color:#888;font-size:0.85rem;">
                                                <i class="fas fa-user me-1"></i>Utilizador
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted" style="font-size:0.85rem;">
                                        <?= date('d/m/Y', strtotime($u['created_at'])) ?>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a href="user-edit.php?id=<?= $u['id'] ?>"
                                               class="btn btn-sm"
                                               style="background:rgba(255,208,0,0.1);color:var(--forge-yellow);border:1px solid var(--forge-yellow);"
                                               title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="user-purchases.php?id=<?= $u['id'] ?>"
                                               class="btn btn-sm"
                                               style="background:rgba(255,107,0,0.1);color:var(--forge-orange);border:1px solid var(--forge-orange);"
                                               title="Ver compras">
                                                <i class="fas fa-shopping-bag"></i>
                                            </a>
                                            <?php if (!$isMe): ?>
                                                <a href="users.php?delete=<?= $u['id'] ?>"
                                                   class="btn btn-sm btn-delete-confirm"
                                                   style="background:rgba(230,57,70,0.1);color:var(--forge-red);border:1px solid var(--forge-red);"
                                                   title="Apagar">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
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
