<?php
// inicio a sessao aqui para estar disponivel em todas as paginas
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

// conto os itens do carrinho para mostrar no icone do menu
$cartCount = isLoggedIn() ? countCartItems($conn) : 0;
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' | ForgeEvents' : 'ForgeEvents' ?></title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome para os icones -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts - escolhi Bebas Neue para titulos e Nunito para o texto -->
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <!-- meu CSS personalizado -->
    <link href="<?= isset($isAdmin) && $isAdmin ? '../' : '' ?>assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- navbar principal -->
<nav class="navbar navbar-expand-lg navbar-dark forge-navbar sticky-top">
    <div class="container">
        <!-- logo -->
        <a class="navbar-brand forge-brand" href="<?= isset($isAdmin) && $isAdmin ? '../' : '' ?>index.php">
            <i class="fas fa-fire"></i> ForgeEvents
        </a>

        <!-- botao hamburger para mobile -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="<?= isset($isAdmin) && $isAdmin ? '../' : '' ?>index.php">
                        <i class="fas fa-home"></i> Início
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= isset($isAdmin) && $isAdmin ? '../' : '' ?>events.php">
                        <i class="fas fa-calendar-alt"></i> Workshops
                    </a>
                </li>
            </ul>

            <ul class="navbar-nav ms-auto align-items-center">
                <?php if (isLoggedIn()): ?>
                    <!-- icone do carrinho com contador -->
                    <li class="nav-item me-2">
                        <a class="nav-link cart-icon" href="<?= isset($isAdmin) && $isAdmin ? '../' : '' ?>cart.php">
                            <i class="fas fa-shopping-cart"></i>
                            <?php if ($cartCount > 0): ?>
                                <span class="cart-badge"><?= $cartCount ?></span>
                            <?php endif; ?>
                        </a>
                    </li>

                    <!-- dropdown do perfil -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?= clean($_SESSION['name']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end forge-dropdown">
                            <li><a class="dropdown-item" href="<?= isset($isAdmin) && $isAdmin ? '../' : '' ?>profile.php">
                                <i class="fas fa-user"></i> O meu perfil
                            </a></li>
                            <?php if (isAdmin()): ?>
                                <li><a class="dropdown-item" href="<?= isset($isAdmin) && $isAdmin ? '' : 'admin/' ?>dashboard.php">
                                    <i class="fas fa-cog"></i> Administração
                                </a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= isset($isAdmin) && $isAdmin ? '../' : '' ?>logout.php">
                                <i class="fas fa-sign-out-alt"></i> Sair
                            </a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= isset($isAdmin) && $isAdmin ? '../' : '' ?>login.php">
                            <i class="fas fa-sign-in-alt"></i> Entrar
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn forge-btn-outline ms-2" href="<?= isset($isAdmin) && $isAdmin ? '../' : '' ?>login.php?tab=register">
                            <i class="fas fa-user-plus"></i> Registar
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- area principal do conteudo -->
<main class="forge-main">
