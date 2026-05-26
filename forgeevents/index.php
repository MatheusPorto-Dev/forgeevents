<?php
// pagina inicial - mostro os eventos mais recentes e o hero da plataforma
$pageTitle = 'Início';
require_once 'includes/header.php';

// busco os 6 eventos mais recentes para mostrar na pagina inicial
$sql = "SELECT * FROM events ORDER BY event_date ASC LIMIT 6";
$result = mysqli_query($conn, $sql);
$events = mysqli_fetch_all($result, MYSQLI_ASSOC);

// conto o total de eventos e utilizadores para mostrar nas estatisticas
$totalEvents = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM events"))['total'];
$totalUsers  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'user'"))['total'];

// icones por categoria - para usar nos cards
$categoryIcons = [
    'Soldadura'   => 'fa-fire',
    'Mecânica'    => 'fa-car',
    'Carpintaria' => 'fa-tree',
    'Eletricidade'=> 'fa-bolt',
    'Serralharia' => 'fa-tools',
    'Pintura'     => 'fa-paint-roller',
    'Hidráulica'  => 'fa-tint',
    'Tecnologia'  => 'fa-microchip',
];
?>

<!-- secao hero - primeira coisa que o utilizador ve -->
<section class="forge-hero">
    <div class="container position-relative">
        <div class="row align-items-center gy-4">
            <div class="col-lg-7">
                <p class="text-warning fw-bold mb-2 text-uppercase" style="letter-spacing:3px; font-size:0.85rem;">
                    <i class="fas fa-fire me-2"></i>A plataforma de workshops práticos
                </p>
                <h1 class="forge-hero-title">
                    APRENDE A <span>FORJAR</span><br>O TEU FUTURO
                </h1>
                <p class="forge-hero-subtitle mt-3" style="color:#dddddd;">
                    Workshops práticos de oficina, mecânica, carpintaria e muito mais.<br>
                    Aprende com profissionais. Leva o que fizeste para casa.
                </p>
                <div class="mt-4 d-flex gap-3 flex-wrap">
                    <a href="events.php" class="forge-btn btn">
                        <i class="fas fa-search me-2"></i>Ver todos os workshops
                    </a>
                    <?php if (!isLoggedIn()): ?>
                        <a href="login.php?tab=register" class="forge-btn-outline">
                            <i class="fas fa-user-plus me-2"></i>Criar conta grátis
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-5 text-center d-none d-lg-block">
                <!-- numeros em destaque -->
                <div class="row g-3">
                    <div class="col-6">
                        <div class="forge-stat-card">
                            <div class="forge-stat-number"><?= $totalEvents ?></div>
                            <div class="forge-stat-label">Workshops</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="forge-stat-card yellow">
                            <div class="forge-stat-number"><?= $totalUsers ?></div>
                            <div class="forge-stat-label">Participantes</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="forge-stat-card green">
                            <div class="forge-stat-number">8</div>
                            <div class="forge-stat-label">Categorias</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="forge-stat-card red">
                            <div class="forge-stat-number">PT</div>
                            <div class="forge-stat-label">Todo Portugal</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- secao de eventos em destaque -->
<section class="py-5">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <h2 class="forge-section-title mb-0">Próximos Workshops</h2>
            <a href="events.php" class="forge-btn-outline">Ver todos <i class="fas fa-arrow-right ms-1"></i></a>
        </div>

        <?php if (empty($events)): ?>
            <div class="forge-empty">
                <i class="fas fa-calendar-times"></i>
                <p>Ainda não há workshops disponíveis.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($events as $event):
                    $icon      = $categoryIcons[$event['category']] ?? 'fa-wrench';
                    $available = $event['capacity'] - $event['tickets_sold'];
                    $percent   = ($event['tickets_sold'] / $event['capacity']) * 100;
                ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="forge-card">
                            <!-- imagem ou icone -->
                            <div class="forge-card-img">
                                <?php if ($event['image']): ?>
                                    <img src="uploads/<?= clean($event['image']) ?>" alt="<?= clean($event['title']) ?>">
                                <?php else: ?>
                                    <i class="fas <?= $icon ?>"></i>
                                <?php endif; ?>
                                <span class="forge-card-category"><?= clean($event['category']) ?></span>
                            </div>
                            <div class="forge-card-body">
                                <h3 class="forge-card-title"><?= clean($event['title']) ?></h3>
                                <p class="forge-card-meta">
                                    <i class="fas fa-calendar me-1"></i><?= formatDate($event['event_date']) ?>
                                    &nbsp;&bull;&nbsp;
                                    <i class="fas fa-clock me-1"></i><?= formatTime($event['event_time']) ?>
                                </p>
                                <p class="forge-card-meta">
                                    <i class="fas fa-map-marker-alt me-1"></i><?= clean($event['location']) ?>
                                </p>
                                <!-- barra de disponibilidade -->
                                <div class="forge-progress mt-2">
                                    <div class="forge-progress-bar" style="width: <?= min($percent, 100) ?>%"></div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="forge-card-price"><?= formatPrice($event['price']) ?></div>
                                        <div class="forge-card-spots">
                                            <?php if ($available > 0): ?>
                                                <i class="fas fa-ticket-alt text-success"></i> <?= $available ?> vagas disponíveis
                                            <?php else: ?>
                                                <i class="fas fa-ban text-danger"></i> Esgotado
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <a href="event-detail.php?id=<?= $event['id'] ?>" class="forge-btn btn btn-sm">
                                        Ver mais
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- secao "como funciona" -->
<section class="py-5" style="background: rgba(255,107,0,0.04); border-top: 1px solid #2d2d2d; border-bottom: 1px solid #2d2d2d;">
    <div class="container">
        <h2 class="forge-section-title text-center">Como Funciona</h2>
        <div class="row g-4 mt-2 text-center">
            <div class="col-md-4">
                <div class="mb-3">
                    <span style="width:70px;height:70px;background:rgba(255,107,0,0.12);border-radius:50%;display:inline-flex;align-items:center;justify-content:center;">
                        <i class="fas fa-search fa-2x" style="color:var(--forge-orange)"></i>
                    </span>
                </div>
                <h4 style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:white;">1. Escolhe o Workshop</h4>
                <p style="color:#cccccc;font-size:0.9rem;">Navega pelo catálogo e encontra o workshop que mais te interessa.</p>
            </div>
            <div class="col-md-4">
                <div class="mb-3">
                    <span style="width:70px;height:70px;background:rgba(255,208,0,0.12);border-radius:50%;display:inline-flex;align-items:center;justify-content:center;">
                        <i class="fas fa-shopping-cart fa-2x" style="color:var(--forge-yellow)"></i>
                    </span>
                </div>
                <h4 style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:white;">2. Compra o Bilhete</h4>
                <p style="color:#cccccc;font-size:0.9rem;">Adiciona ao carrinho e confirma a compra com poucos cliques.</p>
            </div>
            <div class="col-md-4">
                <div class="mb-3">
                    <span style="width:70px;height:70px;background:rgba(45,198,83,0.12);border-radius:50%;display:inline-flex;align-items:center;justify-content:center;">
                        <i class="fas fa-tools fa-2x" style="color:var(--forge-green)"></i>
                    </span>
                </div>
                <h4 style="font-family:'Bebas Neue',sans-serif;letter-spacing:1px;color:white;">3. Aparece e Aprende</h4>
                <p style="color:#cccccc;font-size:0.9rem;">Vai ao workshop, aprende com profissionais e leva para casa o que criaste.</p>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
