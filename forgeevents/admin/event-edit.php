<?php
// admin - editar um workshop existente
$pageTitle = 'Editar Workshop';
$isAdmin   = true;
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) redirect('../login.php');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) redirect('events.php');

// busco o evento atual
$stmt = mysqli_prepare($conn, "SELECT * FROM events WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$event = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$event) redirect('events.php');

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

    if (empty($title) || empty($event_date) || empty($location)) {
        $error = 'Preenche todos os campos obrigatórios!';
    } else {
        // processo nova imagem se enviada
        $image = $event['image']; // mantenho a atual por defeito
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $ext     = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

            if (in_array($ext, $allowed) && $_FILES['image']['size'] <= 2 * 1024 * 1024) {
                $newImage = uniqid('event_') . '.' . $ext;
                if (move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $newImage)) {
                    // apago a imagem antiga se existir
                    if ($event['image'] && file_exists('../uploads/' . $event['image'])) {
                        unlink('../uploads/' . $event['image']);
                    }
                    $image = $newImage;
                }
            }
        }

        $upd = mysqli_prepare($conn,
            "UPDATE events SET title=?, description=?, event_date=?, event_time=?, location=?, price=?, capacity=?, category=?, image=?
             WHERE id=?");
        mysqli_stmt_bind_param($upd, 'sssssdissi',
            $title, $description, $event_date, $event_time,
            $location, $price, $capacity, $category, $image, $id);

        if (mysqli_stmt_execute($upd)) {
            $success = 'Workshop atualizado com sucesso!';
            // recarrego os dados atualizados
            $stmt2 = mysqli_prepare($conn, "SELECT * FROM events WHERE id = ?");
            mysqli_stmt_bind_param($stmt2, 'i', $id);
            mysqli_stmt_execute($stmt2);
            $event = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));
        } else {
            $error = 'Erro ao atualizar o workshop!';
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
                    <i class="fas fa-edit me-3 text-warning"></i>Editar Workshop
                </h1>
            </div>

            <?php if ($error):   echo showAlert($error, 'danger');  endif; ?>
            <?php if ($success): echo showAlert($success, 'success'); endif; ?>

            <div class="forge-info-box">
                <form id="eventForm" method="POST" enctype="multipart/form-data">
                    <div class="row g-4">
                        <div class="col-12">
                            <label class="form-label">Título <span class="text-danger">*</span></label>
                            <input type="text" id="title" name="title" class="forge-form-control form-control"
                                   value="<?= clean($event['title']) ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Descrição</label>
                            <textarea name="description" class="forge-form-control form-control" rows="4"><?= clean($event['description']) ?></textarea>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Data <span class="text-danger">*</span></label>
                            <input type="date" id="event_date" name="event_date" class="forge-form-control form-control"
                                   value="<?= $event['event_date'] ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Hora</label>
                            <input type="time" name="event_time" class="forge-form-control form-control"
                                   value="<?= $event['event_time'] ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Preço (€) <span class="text-danger">*</span></label>
                            <input type="number" id="price" name="price" class="forge-form-control form-control"
                                   step="0.01" min="0" value="<?= $event['price'] ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Capacidade <span class="text-danger">*</span></label>
                            <input type="number" id="capacity" name="capacity" class="forge-form-control form-control"
                                   min="1" value="<?= $event['capacity'] ?>" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Local <span class="text-danger">*</span></label>
                            <input type="text" name="location" class="forge-form-control form-control"
                                   value="<?= clean($event['location']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Categoria</label>
                            <select name="category" class="forge-form-control form-control form-select"
                                    style="background-color:var(--forge-gray);color:var(--forge-light);">
                                <option value="">-- Seleciona --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat ?>" <?= $event['category'] === $cat ? 'selected' : '' ?>>
                                        <?= $cat ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Imagem</label>
                            <?php if ($event['image']): ?>
                                <div class="mb-2">
                                    <img src="../uploads/<?= clean($event['image']) ?>"
                                         alt="Imagem atual" style="max-height:120px;border-radius:8px;border:1px solid #444;">
                                    <div class="text-muted small mt-1">Imagem atual. Envia uma nova para substituir.</div>
                                </div>
                            <?php endif; ?>
                            <input type="file" id="image" name="image" class="forge-form-control form-control"
                                   accept="image/jpeg,image/png,image/webp">
                            <img id="imagePreview" src="#" alt="Preview"
                                 style="display:none;max-height:120px;margin-top:0.8rem;border-radius:8px;border:1px solid #444;">
                        </div>
                        <div class="col-12 d-flex gap-3">
                            <button type="submit" class="forge-btn btn">
                                <i class="fas fa-save me-2"></i>Guardar alterações
                            </button>
                            <a href="events.php" class="btn" style="border:1px solid #444;color:#999;">Cancelar</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
