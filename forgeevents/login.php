<?php
// pagina de login e registo - junto os dois formularios numa so pagina com tabs
// assim fica mais limpo e e o que o exercicio pede
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (isLoggedIn()) redirect(isAdmin() ? 'admin/dashboard.php' : 'index.php');

$loginError    = '';
$registerError = '';
$activeTab     = isset($_GET['tab']) && $_GET['tab'] === 'register' ? 'register' : 'login';

// --- PROCESSO O LOGIN ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_login'])) {
    $activeTab = 'login'; // se houver erro fico na tab de login
    $email     = clean($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $loginError = 'Preenche todos os campos!';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];
            redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
        } else {
            $loginError = 'Email ou password incorretos!';
        }
    }
}

// --- PROCESSO O REGISTO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_register'])) {
    $activeTab = 'register'; // se houver erro fico na tab de registo
    $name      = clean($_POST['name'] ?? '');
    $email     = clean($_POST['email'] ?? '');
    $phone     = clean($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        $registerError = 'Preenche todos os campos obrigatórios!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $registerError = 'O email introduzido não é válido!';
    } elseif (strlen($password) < 6) {
        $registerError = 'A password tem de ter pelo menos 6 caracteres!';
    } elseif ($password !== $confirm) {
        $registerError = 'As passwords não coincidem!';
    } else {
        $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($check, 's', $email);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) > 0) {
            $registerError = 'Este email já está registado! Tenta entrar ou usa outro email.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $ins    = mysqli_prepare($conn, "INSERT INTO users (name, email, password, phone) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($ins, 'ssss', $name, $email, $hashed, $phone);

            if (mysqli_stmt_execute($ins)) {
                // apos o registo inicio sessao automaticamente
                $new_id = mysqli_insert_id($conn);
                $_SESSION['user_id'] = $new_id;
                $_SESSION['name']    = $name;
                $_SESSION['email']   = $email;
                $_SESSION['role']    = 'user';
                redirect('index.php');
            } else {
                $registerError = 'Erro ao criar a conta. Tenta novamente.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar / Criar Conta | ForgeEvents</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        /* tabs personalizadas para o login/registo */
        .forge-tabs {
            display: flex;
            background: var(--forge-darker);
            border-radius: 10px;
            padding: 5px;
            margin-bottom: 2rem;
            gap: 4px;
        }

        .forge-tab-btn {
            flex: 1;
            padding: 0.7rem 1rem;
            border: none;
            border-radius: 7px;
            font-family: 'Bebas Neue', sans-serif;
            font-size: 1.1rem;
            letter-spacing: 1px;
            cursor: pointer;
            transition: all 0.25s;
            background: transparent;
            color: #777;
        }

        .forge-tab-btn.active {
            background: var(--forge-orange);
            color: white;
            box-shadow: 0 4px 15px rgba(255,107,0,0.3);
        }

        .forge-tab-btn:not(.active):hover {
            color: var(--forge-orange);
            background: rgba(255,107,0,0.08);
        }

        /* animacao de entrada dos formularios */
        .forge-tab-content {
            display: none;
            animation: fadeSlide 0.25s ease;
        }

        .forge-tab-content.active {
            display: block;
        }

        @keyframes fadeSlide {
            from { opacity: 0; transform: translateY(8px); }
            to   { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>

<!-- navbar simplificada -->
<nav class="forge-navbar navbar navbar-dark px-4 py-3">
    <a class="forge-brand" href="index.php">
        <i class="fas fa-fire"></i> ForgeEvents
    </a>
    <a href="index.php" style="color:#aaa;font-size:0.9rem;text-decoration:none;">
        <i class="fas fa-arrow-left me-1"></i>Voltar ao início
    </a>
</nav>

<div class="forge-auth-wrapper">
    <div class="forge-auth-card" style="max-width:500px;">

        <!-- logo e titulo -->
        <div class="text-center mb-4">
            <div style="font-size:2.5rem;color:var(--forge-orange);margin-bottom:0.5rem;">
                <i class="fas fa-fire"></i>
            </div>
            <h1 style="font-family:'Bebas Neue',sans-serif;font-size:1.8rem;letter-spacing:2px;color:white;margin:0;">
                ForgeEvents
            </h1>
            <p style="color:#aaa;font-size:0.85rem;margin-top:4px;">A plataforma de workshops práticos</p>
        </div>

        <!-- tabs de navegacao entre login e registo -->
        <div class="forge-tabs">
            <button class="forge-tab-btn <?= $activeTab === 'login' ? 'active' : '' ?>"
                    onclick="switchTab('login')">
                <i class="fas fa-sign-in-alt me-2"></i>Entrar
            </button>
            <button class="forge-tab-btn <?= $activeTab === 'register' ? 'active' : '' ?>"
                    onclick="switchTab('register')">
                <i class="fas fa-user-plus me-2"></i>Criar Conta
            </button>
        </div>

        <!-- FORMULARIO DE LOGIN -->
        <div class="forge-tab-content <?= $activeTab === 'login' ? 'active' : '' ?>" id="tab-login">

            <?php if ($loginError): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i><?= $loginError ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['registered'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i>Conta criada! Já podes entrar.
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="forge-form-control form-control"
                           placeholder="o_teu@email.pt"
                           value="<?= $activeTab === 'login' ? clean($_POST['email'] ?? '') : '' ?>"
                           required>
                </div>
                <div class="mb-4">
                    <label class="form-label">Password</label>
                    <div class="input-group">
                        <input type="password" name="password" id="loginPass"
                               class="forge-form-control form-control"
                               placeholder="A tua password" required>
                        <button type="button" onclick="togglePass('loginPass', this)"
                                style="background:var(--forge-gray-mid);border:1px solid var(--forge-gray-mid);color:#aaa;padding:0 12px;border-radius:0 6px 6px 0;cursor:pointer;">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" name="do_login" class="forge-btn btn w-100">
                    <i class="fas fa-sign-in-alt me-2"></i>Entrar
                </button>
            </form>

            <p class="text-center mt-3 mb-0" style="color:#aaa;font-size:0.9rem;">
                Ainda não tens conta?
                <button onclick="switchTab('register')"
                        style="background:none;border:none;color:var(--forge-orange);font-weight:700;cursor:pointer;padding:0;">
                    Cria uma agora
                </button>
            </p>
        </div>

        <!-- FORMULARIO DE REGISTO -->
        <div class="forge-tab-content <?= $activeTab === 'register' ? 'active' : '' ?>" id="tab-register">

            <?php if ($registerError): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i><?= $registerError ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php?tab=register">
                <div class="mb-3">
                    <label class="form-label">Nome completo <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="forge-form-control form-control"
                           placeholder="O teu nome"
                           value="<?= $activeTab === 'register' ? clean($_POST['name'] ?? '') : '' ?>"
                           required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="forge-form-control form-control"
                           placeholder="o_teu@email.pt"
                           value="<?= $activeTab === 'register' ? clean($_POST['email'] ?? '') : '' ?>"
                           required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Telemóvel <span style="color:#666;font-size:0.8rem;">(opcional)</span></label>
                    <input type="tel" name="phone" class="forge-form-control form-control"
                           placeholder="9XX XXX XXX"
                           value="<?= $activeTab === 'register' ? clean($_POST['phone'] ?? '') : '' ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="password" name="password" id="regPass"
                               class="forge-form-control form-control"
                               placeholder="Mínimo 6 caracteres" required>
                        <button type="button" onclick="togglePass('regPass', this)"
                                style="background:var(--forge-gray-mid);border:1px solid var(--forge-gray-mid);color:#aaa;padding:0 12px;border-radius:0 6px 6px 0;cursor:pointer;">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label">Confirmar password <span class="text-danger">*</span></label>
                    <input type="password" name="confirm_password"
                           class="forge-form-control form-control"
                           placeholder="Repete a password" required>
                </div>
                <button type="submit" name="do_register" class="forge-btn btn w-100">
                    <i class="fas fa-user-plus me-2"></i>Criar conta
                </button>
            </form>

            <p class="text-center mt-3 mb-0" style="color:#aaa;font-size:0.9rem;">
                Já tens conta?
                <button onclick="switchTab('login')"
                        style="background:none;border:none;color:var(--forge-orange);font-weight:700;cursor:pointer;padding:0;">
                    Entra aqui
                </button>
            </p>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // troco entre as tabs de login e registo
    function switchTab(tab) {
        document.querySelectorAll('.forge-tab-content').forEach(el => el.classList.remove('active'));
        document.querySelectorAll('.forge-tab-btn').forEach(el => el.classList.remove('active'));

        document.getElementById('tab-' + tab).classList.add('active');
        // marco o botao correto como ativo
        document.querySelectorAll('.forge-tab-btn').forEach(btn => {
            if (btn.getAttribute('onclick').includes("'" + tab + "'")) {
                btn.classList.add('active');
            }
        });
    }

    // mostro/escondo a password
    function togglePass(inputId, btn) {
        const input = document.getElementById(inputId);
        const icon  = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }

    // fecho os alertas automaticamente
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(a => {
            if (a) { try { bootstrap.Alert.getOrCreateInstance(a).close(); } catch(e){} }
        });
    }, 4000);
</script>
</body>
</html>
