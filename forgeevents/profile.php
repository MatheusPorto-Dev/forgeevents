<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) redirect('login.php');

$pageTitle = 'O meu perfil';
$user_id   = $_SESSION['user_id'];
$success   = '';
$error     = '';

$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// mensagem de sucesso vinda do checkout
if (isset($_GET['order_success'])) {
    $success = 'Compra realizada com sucesso! Os teus bilhetes estão abaixo.';
}

// atualizar dados do perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name  = clean($_POST['name'] ?? '');
    $phone = clean($_POST['phone'] ?? '');
    $email = clean($_POST['email'] ?? '');

    if (empty($name) || empty($email)) {
        $error = 'O nome e o email são obrigatórios!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email inválido!';
    } else {
        $chk = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id != ?");
        mysqli_stmt_bind_param($chk, 'si', $email, $user_id);
        mysqli_stmt_execute($chk);
        mysqli_stmt_store_result($chk);
        if (mysqli_stmt_num_rows($chk) > 0) {
            $error = 'Este email já está em uso!';
        } else {
            $upd = mysqli_prepare($conn, "UPDATE users SET name=?, email=?, phone=? WHERE id=?");
            mysqli_stmt_bind_param($upd, 'sssi', $name, $email, $phone, $user_id);
            if (mysqli_stmt_execute($upd)) {
                $_SESSION['name'] = $name; $_SESSION['email'] = $email;
                $success = 'Perfil atualizado com sucesso!';
                $stmt2 = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ?");
                mysqli_stmt_bind_param($stmt2, 'i', $user_id);
                mysqli_stmt_execute($stmt2);
                $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));
            } else { $error = 'Erro ao atualizar!'; }
        }
    }
}

// alterar password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (!password_verify($current, $user['password'])) {
        $error = 'A password atual está incorreta!';
    } elseif (strlen($new) < 6) {
        $error = 'A nova password tem de ter pelo menos 6 caracteres!';
    } elseif ($new !== $confirm) {
        $error = 'As passwords não coincidem!';
    } else {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        $upd    = mysqli_prepare($conn, "UPDATE users SET password=? WHERE id=?");
        mysqli_stmt_bind_param($upd, 'si', $hashed, $user_id);
        mysqli_stmt_execute($upd);
        $success = 'Password alterada com sucesso!';
    }
}

// historico de compras
$sql  = "SELECT p.*, e.title, e.event_date, e.event_time, e.location, e.category, e.id as event_id
         FROM purchases p JOIN events e ON p.event_id = e.id
         WHERE p.user_id = ? ORDER BY p.purchased_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$purchases  = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
$totalSpent = array_sum(array_column($purchases, 'total_price'));
$initial    = strtoupper(substr($user['name'], 0, 1));

require_once 'includes/header.php';
?>

<div class="container py-5">

    <!-- titulo da pagina -->
    <h1 class="forge-section-title mb-4">
        <i class="fas fa-user-circle me-3 text-warning"></i>O Meu Perfil
    </h1>

    <?php if ($error):   echo showAlert($error, 'danger');  endif; ?>
    <?php if ($success): echo showAlert($success, 'success'); endif; ?>

    <!-- LINHA 1: avatar/stats + editar dados (lado a lado) -->
    <div class="row g-4 mb-4">

        <!-- card do avatar e estatisticas -->
        <div class="col-lg-4">
            <div class="forge-info-box text-center h-100 d-flex flex-column justify-content-center" style="border-top:4px solid var(--forge-orange);">
                <!-- avatar com inicial -->
                <div style="width:80px;height:80px;background:linear-gradient(135deg,var(--forge-orange),var(--forge-yellow));border-radius:50%;display:flex;align-items:center;justify-content:center;font-family:'Bebas Neue',sans-serif;font-size:2.2rem;color:white;margin:0 auto 1rem;">
                    <?= $initial ?>
                </div>
                <h4 style="font-family:'Bebas Neue',sans-serif;font-size:1.5rem;letter-spacing:1px;color:white;margin-bottom:0.2rem;">
                    <?= clean($user['name']) ?>
                </h4>
                <p style="color:#aaa;font-size:0.88rem;margin-bottom:0.8rem;"><?= clean($user['email']) ?></p>
                <span class="forge-badge d-inline-block mx-auto mb-1">
                    <?= $user['role']==='admin' ? '<i class="fas fa-crown me-1"></i>Administrador' : '<i class="fas fa-user me-1"></i>Utilizador' ?>
                </span>
                <hr style="border-color:#333;margin:1rem 0;">
                <!-- estatisticas rapidas -->
                <div class="row text-center">
                    <div class="col-6">
                        <div style="font-family:'Bebas Neue',sans-serif;font-size:2rem;color:var(--forge-orange);"><?= count($purchases) ?></div>
                        <div style="color:#aaa;font-size:0.78rem;text-transform:uppercase;letter-spacing:0.5px;">Compras</div>
                    </div>
                    <div class="col-6">
                        <div style="font-family:'Bebas Neue',sans-serif;font-size:2rem;color:var(--forge-yellow);"><?= number_format($totalSpent,0) ?>€</div>
                        <div style="color:#aaa;font-size:0.78rem;text-transform:uppercase;letter-spacing:0.5px;">Gasto</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- editar dados -->
        <div class="col-lg-8">
            <div class="forge-info-box h-100" style="border-top:4px solid var(--forge-yellow);">
                <h5 style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:var(--forge-yellow);font-size:1.2rem;margin-bottom:1.2rem;">
                    <i class="fas fa-edit me-2"></i>Editar Dados Pessoais
                </h5>
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nome</label>
                            <input type="text" name="name" class="forge-form-control form-control"
                                   value="<?= clean($user['name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="forge-form-control form-control"
                                   value="<?= clean($user['email']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Telemóvel</label>
                            <input type="tel" name="phone" class="forge-form-control form-control"
                                   value="<?= clean($user['phone'] ?? '') ?>" placeholder="9XX XXX XXX">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <button type="submit" name="update_profile" class="forge-btn btn w-100">
                                <i class="fas fa-save me-2"></i>Guardar alterações
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- LINHA 2: alterar password -->
    <div class="row g-4 mb-4">
        <div class="col-lg-4">
            <div class="forge-info-box" style="border-top:4px solid var(--forge-red);">
                <h5 style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:var(--forge-red);font-size:1.2rem;margin-bottom:1.2rem;">
                    <i class="fas fa-lock me-2"></i>Alterar Password
                </h5>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Password atual</label>
                        <input type="password" name="current_password" class="forge-form-control form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nova password</label>
                        <input type="password" name="new_password" class="forge-form-control form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirmar nova password</label>
                        <input type="password" name="confirm_password" class="forge-form-control form-control" required>
                    </div>
                    <button type="submit" name="change_password" class="btn w-100"
                            style="background:rgba(230,57,70,0.1);border:1px solid var(--forge-red);color:var(--forge-red);font-weight:700;">
                        <i class="fas fa-key me-2"></i>Alterar password
                    </button>
                </form>
            </div>
        </div>

        <!-- dica / links rapidos -->
        <div class="col-lg-8">
            <div class="forge-info-box h-100" style="border-top:4px solid var(--forge-green);">
                <h5 style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:var(--forge-green);font-size:1.2rem;margin-bottom:1.2rem;">
                    <i class="fas fa-bolt me-2"></i>Acesso Rápido
                </h5>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <a href="events.php" style="display:block;background:rgba(255,107,0,0.08);border:1px solid rgba(255,107,0,0.2);border-radius:10px;padding:1.2rem;text-decoration:none;transition:all 0.2s;" onmouseover="this.style.borderColor='var(--forge-orange)'" onmouseout="this.style.borderColor='rgba(255,107,0,0.2)'">
                            <i class="fas fa-calendar-alt fa-2x" style="color:var(--forge-orange);margin-bottom:0.5rem;display:block;"></i>
                            <div style="color:white;font-weight:700;">Ver Workshops</div>
                            <div style="color:#aaa;font-size:0.82rem;">Explora o catálogo</div>
                        </a>
                    </div>
                    <div class="col-sm-6">
                        <a href="cart.php" style="display:block;background:rgba(255,208,0,0.08);border:1px solid rgba(255,208,0,0.2);border-radius:10px;padding:1.2rem;text-decoration:none;transition:all 0.2s;" onmouseover="this.style.borderColor='var(--forge-yellow)'" onmouseout="this.style.borderColor='rgba(255,208,0,0.2)'">
                            <i class="fas fa-shopping-cart fa-2x" style="color:var(--forge-yellow);margin-bottom:0.5rem;display:block;"></i>
                            <div style="color:white;font-weight:700;">O meu Carrinho</div>
                            <div style="color:#aaa;font-size:0.82rem;">Ver itens por comprar</div>
                        </a>
                    </div>
                    <?php if (isAdmin()): ?>
                    <div class="col-sm-6">
                        <a href="admin/dashboard.php" style="display:block;background:rgba(45,198,83,0.08);border:1px solid rgba(45,198,83,0.2);border-radius:10px;padding:1.2rem;text-decoration:none;" >
                            <i class="fas fa-cog fa-2x" style="color:var(--forge-green);margin-bottom:0.5rem;display:block;"></i>
                            <div style="color:white;font-weight:700;">Administração</div>
                            <div style="color:#aaa;font-size:0.82rem;">Painel de admin</div>
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- LINHA 3: historico de compras em largura total -->
    <div class="forge-info-box" style="border-top:4px solid var(--forge-orange);">
        <h5 style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:var(--forge-orange);font-size:1.3rem;margin-bottom:1.5rem;">
            <i class="fas fa-history me-2"></i>Histórico de Compras
        </h5>

        <?php if (empty($purchases)): ?>
            <div class="forge-empty" style="padding:2.5rem;">
                <i class="fas fa-ticket-alt" style="font-size:3rem;color:#333;display:block;margin-bottom:1rem;"></i>
                <p style="color:#666;">Ainda não fizeste nenhuma compra.</p>
                <a href="events.php" class="forge-btn btn">
                    <i class="fas fa-calendar me-2"></i>Ver workshops disponíveis
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table forge-table mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Workshop</th>
                            <th>Data do Evento</th>
                            <th>Qtd</th>
                            <th>Total</th>
                            <th>Estado</th>
                            <th>Comprado em</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($purchases as $i => $p): ?>
                            <tr>
                                <td style="color:#666;font-size:0.85rem;"><?= $i+1 ?></td>
                                <td>
                                    <a href="event-detail.php?id=<?= $p['event_id'] ?>"
                                       style="color:var(--forge-orange);font-weight:700;text-decoration:none;font-size:0.92rem;">
                                        <?= clean($p['title']) ?>
                                    </a>
                                    <div style="color:#888;font-size:0.78rem;margin-top:2px;">
                                        <i class="fas fa-map-marker-alt me-1"></i><?= clean($p['location']) ?>
                                    </div>
                                </td>
                                <td style="font-size:0.88rem;color:#cccccc;"><?= formatDate($p['event_date']) ?></td>
                                <td style="color:#cccccc;"><?= $p['quantity'] ?>x</td>
                                <td style="color:var(--forge-yellow);font-weight:800;"><?= formatPrice($p['total_price']) ?></td>
                                <td>
                                    <span class="status-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span>
                                </td>
                                <td style="color:#888;font-size:0.82rem;"><?= date('d/m/Y', strtotime($p['purchased_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once 'includes/footer.php'; ?>
