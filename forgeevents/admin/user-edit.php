<?php
// admin - editar dados de um utilizador
$pageTitle = 'Editar Utilizador';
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

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = clean($_POST['name'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $phone = clean($_POST['phone'] ?? '');
    $role  = in_array($_POST['role'] ?? '', ['admin','user']) ? $_POST['role'] : 'user';

    if (empty($name) || empty($email)) {
        $error = 'Nome e email são obrigatórios!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email inválido!';
    } else {
        // verifico duplicado de email
        $chk = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id != ?");
        mysqli_stmt_bind_param($chk, 'si', $email, $id);
        mysqli_stmt_execute($chk);
        mysqli_stmt_store_result($chk);

        if (mysqli_stmt_num_rows($chk) > 0) {
            $error = 'Este email já está em uso por outro utilizador!';
        } else {
            // se enviou nova password, atualizo tambem
            $newPassword = $_POST['new_password'] ?? '';
            if (!empty($newPassword)) {
                if (strlen($newPassword) < 6) {
                    $error = 'A nova password tem de ter pelo menos 6 caracteres!';
                } else {
                    $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
                    $upd    = mysqli_prepare($conn, "UPDATE users SET name=?, email=?, phone=?, role=?, password=? WHERE id=?");
                    mysqli_stmt_bind_param($upd, 'sssssi', $name, $email, $phone, $role, $hashed, $id);
                    mysqli_stmt_execute($upd);
                }
            } else {
                $upd = mysqli_prepare($conn, "UPDATE users SET name=?, email=?, phone=?, role=? WHERE id=?");
                mysqli_stmt_bind_param($upd, 'ssssi', $name, $email, $phone, $role, $id);
                mysqli_stmt_execute($upd);
            }

            if (empty($error)) {
                // se editei o meu proprio perfil atualizo a sessao
                if ($id == $_SESSION['user_id']) {
                    $_SESSION['name']  = $name;
                    $_SESSION['email'] = $email;
                    $_SESSION['role']  = $role;
                }
                redirect('users.php?updated=1');
            }
        }
    }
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
                    <i class="fas fa-user-edit me-3 text-warning"></i>Editar Utilizador
                </h1>
            </div>

            <?php if ($error): echo showAlert($error, 'danger'); endif; ?>

            <div class="row g-4">
                <!-- avatar e info rapida -->
                <div class="col-lg-3">
                    <div class="forge-profile-header">
                        <div class="forge-avatar">
                            <?= strtoupper(substr($user['name'], 0, 1)) ?>
                        </div>
                        <h5 style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;">
                            <?= clean($user['name']) ?>
                        </h5>
                        <p class="text-muted small"><?= clean($user['email']) ?></p>
                        <span class="forge-badge">
                            <?= $user['role'] === 'admin' ? '<i class="fas fa-crown me-1"></i>Admin' : '<i class="fas fa-user me-1"></i>Utilizador' ?>
                        </span>
                        <div class="mt-3 text-muted small">
                            Registado em:<br>
                            <strong style="color:#aaa;"><?= date('d/m/Y', strtotime($user['created_at'])) ?></strong>
                        </div>
                    </div>
                </div>

                <!-- formulario de edicao -->
                <div class="col-lg-9">
                    <div class="forge-info-box">
                        <form method="POST">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Nome <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="forge-form-control form-control"
                                           value="<?= clean($user['name']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" name="email" class="forge-form-control form-control"
                                           value="<?= clean($user['email']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Telemóvel</label>
                                    <input type="tel" name="phone" class="forge-form-control form-control"
                                           value="<?= clean($user['phone'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Tipo de conta</label>
                                    <select name="role" class="forge-form-control form-control form-select"
                                            style="background-color:var(--forge-gray);color:var(--forge-light);">
                                        <option value="user"  <?= $user['role']==='user'  ? 'selected':'' ?>>Utilizador</option>
                                        <option value="admin" <?= $user['role']==='admin' ? 'selected':'' ?>>Administrador</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <hr style="border-color:#333;">
                                    <label class="form-label">
                                        Nova password
                                        <span class="text-muted" style="font-size:0.8rem;">(deixa em branco para não alterar)</span>
                                    </label>
                                    <input type="password" name="new_password" class="forge-form-control form-control"
                                           placeholder="Nova password (opcional)">
                                </div>
                                <div class="col-12 d-flex gap-3">
                                    <button type="submit" class="forge-btn btn">
                                        <i class="fas fa-save me-2"></i>Guardar alterações
                                    </button>
                                    <a href="users.php" class="btn" style="border:1px solid #444;color:#999;">Cancelar</a>
                                    <a href="user-purchases.php?id=<?= $id ?>"
                                       class="btn ms-auto"
                                       style="border:1px solid var(--forge-orange);color:var(--forge-orange);">
                                        <i class="fas fa-shopping-bag me-2"></i>Ver compras
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
