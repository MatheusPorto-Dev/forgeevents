<?php
// admin - criar um novo workshop
$pageTitle = 'Novo Workshop';
$isAdmin   = true;
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) redirect('../login.php');

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = clean($_POST['title'] ?? '');
    $description = clean($_POST['description'] ?? '');
    $event_date  = clean($_POST['event_date'] ?? '');
    $event_time  = clean($_POST['event_time'] ?? '');
    $location    = clean($_POST['location'] ?? '');
    $price       = floatval($_POST['price'] ?? 0);
    $capacity    = intval($_POST['capacity'] ?? 10);
    $category    = clean($_POST['category'] ?? '');

    if (empty($title) || empty($event_date) || empty($event_time) || empty($location)) {
        $error = 'Preenche todos os campos obrigatórios!';
    } else {
        // processo o upload da imagem se existir
        $image = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $ext     = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed)) {
                $error = 'Formato de imagem não suportado! Usa JPG, PNG ou WEBP.';
            } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
                $error = 'A imagem não pode ter mais de 2MB!';
            } else {
                // dou um nome unico ao ficheiro para nao haver conflitos
                $image    = uniqid('event_') . '.' . $ext;
                $destPath = '../uploads/' . $image;
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $destPath)) {
                    $error = 'Erro ao fazer upload da imagem!';
                    $image = null;
                }
            }
        }

        if (empty($error)) {
            $stmt = mysqli_prepare($conn,
                "INSERT INTO events (title, description, event_date, event_time, location, price, capacity, category, image)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'sssssdiss',
                $title, $description, $event_date, $event_time,
                $location, $price, $capacity, $category, $image);

            if (mysqli_stmt_execute($stmt)) {
                redirect('events.php?created=1');
            } else {
                $error = 'Erro ao criar o workshop!';
            }
        }
    }
}

$categories = ['Soldadura','Mecânica','Carpintaria','Eletricidade','Serralharia','Pintura','Hidráulica','Tecnologia','Outro'];

require_once '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <div class="col-lg-10">
            <div class="d-flex align-items-center gap-3 mb-4">
                <a href="events.php" class="btn" style="border:1px solid #444;color:#999;">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <h1 class="forge-section-title mb-0">
                    <i class="fas fa-plus-circle me-3 text-warning"></i>Novo Workshop
                </h1>
            </div>

            <?php if ($error): echo showAlert($error, 'danger'); endif; ?>

            <div class="forge-info-box">
                <form id="eventForm" method="POST" enctype="multipart/form-data">
                    <div class="row g-4">
                        <!-- titulo -->
                        <div class="col-12">
                            <label class="form-label">Título do Workshop <span class="text-danger">*</span></label>
                            <input type="text" id="title" name="title" class="forge-form-control form-control"
                                   placeholder="Ex: Workshop de Soldadura Básica"
                                   value="<?= clean($_POST['title'] ?? '') ?>" required>
                        </div>

                        <!-- descricao -->
                        <div class="col-12">
                            <label class="form-label">Descrição</label>
                            <textarea name="description" class="forge-form-control form-control" rows="4"
                                      placeholder="Descreve o que os participantes vão aprender, o que está incluído, etc."><?= clean($_POST['description'] ?? '') ?></textarea>
                        </div>

                        <!-- data e hora -->
                        <div class="col-md-3">
                            <label class="form-label">Data <span class="text-danger">*</span></label>
                            <input type="date" id="event_date" name="event_date" class="forge-form-control form-control"
                                   value="<?= clean($_POST['event_date'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Hora <span class="text-danger">*</span></label>
                            <input type="time" name="event_time" class="forge-form-control form-control"
                                   value="<?= clean($_POST['event_time'] ?? '09:00') ?>" required>
                        </div>

                        <!-- preco e capacidade com botoes +/- -->
                        <div class="col-md-3">
                            <label class="form-label">Preço (€) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <button type="button" onclick="changeVal('price', -5)"
                                        style="background:rgba(255,107,0,0.1);border:1px solid var(--forge-orange);color:var(--forge-orange);padding:0 12px;border-radius:6px 0 0 6px;cursor:pointer;font-weight:700;">−</button>
                                <input type="number" id="price" name="price" class="forge-form-control form-control text-center"
                                       step="0.01" min="0" placeholder="0.00"
                                       value="<?= clean($_POST['price'] ?? '0') ?>" required style="border-radius:0;">
                                <button type="button" onclick="changeVal('price', 5)"
                                        style="background:rgba(255,107,0,0.1);border:1px solid var(--forge-orange);color:var(--forge-orange);padding:0 12px;border-radius:0 6px 6px 0;cursor:pointer;font-weight:700;">+</button>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Capacidade <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <button type="button" onclick="changeVal('capacity', -1)"
                                        style="background:rgba(255,107,0,0.1);border:1px solid var(--forge-orange);color:var(--forge-orange);padding:0 12px;border-radius:6px 0 0 6px;cursor:pointer;font-weight:700;">−</button>
                                <input type="number" id="capacity" name="capacity" class="forge-form-control form-control text-center"
                                       min="1" placeholder="20"
                                       value="<?= clean($_POST['capacity'] ?? '20') ?>" required style="border-radius:0;">
                                <button type="button" onclick="changeVal('capacity', 1)"
                                        style="background:rgba(255,107,0,0.1);border:1px solid var(--forge-orange);color:var(--forge-orange);padding:0 12px;border-radius:0 6px 6px 0;cursor:pointer;font-weight:700;">+</button>
                            </div>
                        </div>

                        <!-- local -->
                        <div class="col-md-8">
                            <label class="form-label">Local <span class="text-danger">*</span></label>
                            <input type="text" name="location" class="forge-form-control form-control"
                                   placeholder="Ex: Centro de Formação Industrial, Lisboa"
                                   value="<?= clean($_POST['location'] ?? '') ?>" required>
                        </div>

                        <!-- categoria -->
                        <div class="col-md-4">
                            <label class="form-label">Categoria</label>
                            <select name="category" class="forge-form-control form-control form-select"
                                    style="background-color:var(--forge-gray);color:var(--forge-light);">
                                <option value="">-- Seleciona --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat ?>"
                                        <?= (isset($_POST['category']) && $_POST['category'] === $cat) ? 'selected' : '' ?>>
                                        <?= $cat ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- imagem -->
                        <div class="col-12">
                            <label class="form-label">Imagem (opcional)</label>
                            <input type="file" id="image" name="image" class="forge-form-control form-control"
                                   accept="image/jpeg,image/png,image/webp">
                            <div class="text-muted small mt-1">Formatos aceites: JPG, PNG, WEBP. Máximo 2MB.</div>
                            <img id="imagePreview" src="#" alt="Preview" style="display:none;max-height:150px;margin-top:1rem;border-radius:8px;border:1px solid #444;">
                        </div>

                        <!-- botoes -->
                        <div class="col-12 d-flex gap-3">
                            <button type="submit" class="forge-btn btn">
                                <i class="fas fa-save me-2"></i>Criar Workshop
                            </button>
                            <a href="events.php" class="btn" style="border:1px solid #444;color:#999;">
                                Cancelar
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>


<script>
function changeVal(fieldId, delta) {
    var input = document.getElementById(fieldId);
    var val   = parseFloat(input.value) || 0;
    var min   = parseFloat(input.min) || 0;
    var newVal = Math.max(min, val + delta);
    input.value = fieldId === 'price' ? newVal.toFixed(2) : Math.round(newVal);
}
</script>
<?php require_once '../includes/footer.php'; ?>
