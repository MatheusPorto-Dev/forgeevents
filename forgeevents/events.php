<?php
// pagina de listagem de eventos com pesquisa e filtros
$pageTitle = 'Workshops';
require_once 'includes/header.php';

// icones por categoria
$categoryIcons = [
    'Soldadura'    => 'fa-fire',
    'Mecânica'     => 'fa-car',
    'Carpintaria'  => 'fa-tree',
    'Eletricidade' => 'fa-bolt',
    'Serralharia'  => 'fa-tools',
    'Pintura'      => 'fa-paint-roller',
    'Hidráulica'   => 'fa-tint',
    'Tecnologia'   => 'fa-microchip',
];

// processo a pesquisa por texto e/ou data
$where    = "WHERE 1=1";
$params   = [];
$types    = '';
$search   = clean($_GET['search'] ?? '');
$dateFilter = clean($_GET['date'] ?? '');
$catFilter  = clean($_GET['category'] ?? '');

if (!empty($search)) {
    $where   .= " AND (title LIKE ? OR description LIKE ?)";
    $like     = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $types   .= 'ss';
}

if (!empty($dateFilter)) {
    $where   .= " AND event_date = ?";
    $params[] = $dateFilter;
    $types   .= 's';
}

if (!empty($catFilter)) {
    $where   .= " AND category = ?";
    $params[] = $catFilter;
    $types   .= 's';
}

$sql = "SELECT * FROM events $where ORDER BY event_date ASC";

if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, $sql);
}

$events = mysqli_fetch_all($result, MYSQLI_ASSOC);

// busco as categorias unicas para os botoes de filtro
$catResult  = mysqli_query($conn, "SELECT DISTINCT category FROM events ORDER BY category");
$categories = mysqli_fetch_all($catResult, MYSQLI_ASSOC);
?>

<!-- cabecalho da pagina -->
<div class="forge-event-header">
    <div class="container">
        <h1 class="forge-section-title" style="font-size:3rem;">
            <i class="fas fa-tools text-warning me-3"></i>Workshops Disponíveis
        </h1>
        <p class="text-muted">Encontra o workshop perfeito para ti. Aprende com quem sabe.</p>
    </div>
</div>

<div class="container py-5">

    <!-- barra de pesquisa -->
    <div class="forge-search-bar">
        <form method="GET" action="events.php">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label">Pesquisar por título</label>
                    <input type="text" name="search" class="forge-form-control form-control"
                           placeholder="Ex: soldadura, mecânica..."
                           value="<?= clean($search) ?>" id="searchInput">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Filtrar por data</label>
                    <input type="date" name="date" class="forge-form-control form-control"
                           value="<?= clean($dateFilter) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Categoria</label>
                    <select name="category" class="forge-form-control form-control form-select"
                            style="background-color:var(--forge-gray);color:var(--forge-light);">
                        <option value="">Todas</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= clean($cat['category']) ?>"
                                <?= $catFilter === $cat['category'] ? 'selected' : '' ?>>
                                <?= clean($cat['category']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="forge-btn btn w-100">
                        <i class="fas fa-search"></i> Pesquisar
                    </button>
                    <?php if ($search || $dateFilter || $catFilter): ?>
                        <a href="events.php" class="btn" style="border:1px solid #444;color:#999;white-space:nowrap;">
                            <i class="fas fa-times"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- resultado da pesquisa -->
    <?php if ($search || $dateFilter || $catFilter): ?>
        <p class="text-muted mb-4">
            <i class="fas fa-info-circle text-warning"></i>
            <?= count($events) ?> resultado(s) encontrado(s)
            <?= $search ? " para \"<strong style='color:var(--forge-orange)'>$search</strong>\"" : '' ?>
        </p>
    <?php endif; ?>

    <!-- lista de eventos -->
    <?php if (empty($events)): ?>
        <div class="forge-empty">
            <i class="fas fa-search"></i>
            <h4 style="color:#555;">Nenhum workshop encontrado</h4>
            <p>Tenta pesquisar por outra palavra ou remove os filtros.</p>
            <a href="events.php" class="forge-btn btn mt-2">Ver todos</a>
        </div>
    <?php else: ?>
        <div class="row g-4" id="eventsGrid">
            <?php foreach ($events as $event):
                $icon      = $categoryIcons[$event['category']] ?? 'fa-wrench';
                $available = $event['capacity'] - $event['tickets_sold'];
                $percent   = ($event['tickets_sold'] / $event['capacity']) * 100;
            ?>
                <div class="col-lg-4 col-md-6 event-card-wrapper"
                     data-title="<?= strtolower(clean($event['title'])) ?>"
                     data-category="<?= strtolower(clean($event['category'])) ?>"
                     data-location="<?= strtolower(clean($event['location'])) ?>">
                    <div class="forge-card">
                        <div class="forge-card-img">
                            <?php if ($event['image']): ?>
                                <img src="uploads/<?= clean($event['image']) ?>" alt="<?= clean($event['title']) ?>">
                            <?php else: ?>
                                <i class="fas <?= $icon ?>"></i>
                            <?php endif; ?>
                            <span class="forge-card-category"><?= clean($event['category']) ?></span>
                            <?php if ($available <= 0): ?>
                                <div style="position:absolute;inset:0;background:rgba(0,0,0,0.6);display:flex;align-items:center;justify-content:center;">
                                    <span style="background:var(--forge-red);color:white;padding:6px 18px;border-radius:4px;font-weight:800;font-size:1.1rem;">ESGOTADO</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="forge-card-body">
                            <h3 class="forge-card-title"><?= clean($event['title']) ?></h3>
                            <p class="forge-card-meta">
                                <i class="fas fa-calendar"></i> <?= formatDate($event['event_date']) ?>
                                &nbsp;&bull;&nbsp;
                                <i class="fas fa-clock"></i> <?= formatTime($event['event_time']) ?>
                            </p>
                            <p class="forge-card-meta">
                                <i class="fas fa-map-marker-alt"></i> <?= clean($event['location']) ?>
                            </p>
                            <p class="text-muted small mb-2" style="line-height:1.5;">
                                <?= mb_substr(clean($event['description']), 0, 100) ?>...
                            </p>
                            <div class="forge-progress">
                                <div class="forge-progress-bar" style="width: <?= min($percent, 100) ?>%"></div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="forge-card-price"><?= formatPrice($event['price']) ?></div>
                                    <div class="forge-card-spots">
                                        <?php if ($available > 0): ?>
                                            <i class="fas fa-ticket-alt" style="color:var(--forge-green)"></i> <?= $available ?> vagas
                                        <?php else: ?>
                                            <i class="fas fa-ban text-danger"></i> Esgotado
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <a href="event-detail.php?id=<?= $event['id'] ?>" class="forge-btn btn btn-sm">
                                    Detalhes <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- mensagem se a pesquisa JS nao encontrar nada -->
        <div id="noResults" class="forge-empty" style="display:none;">
            <i class="fas fa-search"></i>
            <p>Nenhum workshop corresponde à pesquisa.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
