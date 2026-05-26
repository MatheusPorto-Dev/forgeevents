<div class="col-lg-2 d-none d-lg-block">
    <div class="forge-sidebar">
        <div class="forge-sidebar-title">Painel Admin</div>

        <nav class="nav flex-column">
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>"
               href="dashboard.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>

            <div class="forge-sidebar-title mt-3">Conteúdo</div>

            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'events.php' ? 'active' : '' ?>"
               href="events.php">
                <i class="fas fa-calendar-alt"></i> Workshops
            </a>
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'event-add.php' ? 'active' : '' ?>"
               href="event-add.php">
                <i class="fas fa-plus-circle"></i> Novo Workshop
            </a>

            <div class="forge-sidebar-title mt-3">Utilizadores</div>

            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : '' ?>"
               href="users.php">
                <i class="fas fa-users"></i> Utilizadores
            </a>

            <div class="forge-sidebar-title mt-3">Vendas</div>

            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'purchases.php' ? 'active' : '' ?>"
               href="purchases.php">
                <i class="fas fa-shopping-bag"></i> Compras
            </a>

            <div class="forge-sidebar-title mt-3">Conta</div>

            <a class="nav-link" href="../profile.php">
                <i class="fas fa-user"></i> O meu perfil
            </a>
            <a class="nav-link text-danger" href="../logout.php">
                <i class="fas fa-sign-out-alt"></i> Sair
            </a>
        </nav>
    </div>
</div>
