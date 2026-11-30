<?php
require_once '../config/db.php';
verificarRol('empresa');

$stmt = $pdo->prepare("SELECT * FROM empresas WHERE usuario_id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$empresa = $stmt->fetch(PDO::FETCH_ASSOC);

$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $empresa['estado_aprobacion'] === 'aprobado') {
    $titulo = trim($_POST['titulo']);
    $precio_regular = floatval($_POST['precio_regular']);
    $precio_oferta = floatval($_POST['precio_oferta']);
    $fecha_inicio = $_POST['fecha_inicio'];
    $fecha_fin = $_POST['fecha_fin'];
    $fecha_limite_canje = $_POST['fecha_limite_canje'];
    $cantidad = $_POST['cantidad_cupones'] !== '' ? intval($_POST['cantidad_cupones']) : null;
    $descripcion = trim($_POST['descripcion']);
    $estado = $_POST['estado'];

    if ($precio_oferta >= $precio_regular) {
        $error = "El precio de oferta debe ser menor al precio regular.";
    } elseif ($fecha_fin < $fecha_inicio || $fecha_limite_canje < $fecha_fin) {
        $error = "Verifica la coherencia de las fechas (Inicio <= Fin <= Límite de canje).";
    } else {
        $ins = $pdo->prepare("INSERT INTO ofertas (empresa_id, titulo, descripcion, precio_regular, precio_oferta, fecha_inicio, fecha_fin, fecha_limite_canje, cantidad_cupones, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $ins->execute([$empresa['id'], $titulo, $descripcion, $precio_regular, $precio_oferta, $fecha_inicio, $fecha_fin, $fecha_limite_canje, $cantidad, $estado]);
        $mensaje = "Oferta publicada correctamente.";
    }
}

$mis_ofertas = $pdo->prepare("SELECT * FROM ofertas WHERE empresa_id = ? ORDER BY id DESC");
$mis_ofertas->execute([$empresa['id']]);
$ofertas = $mis_ofertas->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3>Panel de Empresa: <?= htmlspecialchars($empresa['nombre_empresa']) ?></h3>
    <span class="badge bg-<?= $empresa['estado_aprobacion'] === 'aprobado' ? 'success' : 'warning' ?> fs-6">
        Estado: <?= ucfirst($empresa['estado_aprobacion']) ?> (Comisión: <?= $empresa['porcentaje_comision'] ?>%)
    </span>
</div>

<?php if ($empresa['estado_aprobacion'] !== 'aprobado'): ?>
    <div class="alert alert-warning">
        Tu cuenta de empresa se encuentra <strong><?= $empresa['estado_aprobacion'] ?></strong>. Podrás publicar ofertas en cuanto el Administrador apruebe tu solicitud.
    </div>
<?php else: ?>
    <?php if ($mensaje): ?><div class="alert alert-success"><?= $mensaje ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

    <div class="row">
        <div class="col-md-5 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white fw-bold">Publicar Nueva Oferta</div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-2">
                            <label class="form-label small">Título de la Oferta</label>
                            <input type="text" name="titulo" class="form-control form-control-sm" required>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-2">
                                <label class="form-label small">Precio Regular ($)</label>
                                <input type="number" step="0.01" name="precio_regular" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-6 mb-2">
                                <label class="form-label small">Precio Oferta ($)</label>
                                <input type="number" step="0.01" name="precio_oferta" class="form-control form-control-sm" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-4 mb-2">
                                <label class="form-label small">Inicio</label>
                                <input type="date" name="fecha_inicio" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-4 mb-2">
                                <label class="form-label small">Fin Oferta</label>
                                <input type="date" name="fecha_fin" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-4 mb-2">
                                <label class="form-label small">Límite Canje</label>
                                <input type="date" name="fech3a_limite_canje" class="form-control form-control-sm" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-2">
                                <label class="form-label small">Cantidad (Vacío = Ilimitado)</label>
                                <input type="number" min="1" name="cantidad_cupones" class="form-control form-control-sm">
                            </div>
                            <div class="col-6 mb-2">
                                <label class="form-label small">Estado</label>
                                <select name="estado" class="form-select form-select-sm">
                                    <option value="disponible">Disponible</option>
                                    <option value="no_disponible">No disponible</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Descripción de la Oferta</label>
                            <textarea name="descripcion" class="form-control form-control-sm" rows="3" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Publicar Promoción</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white fw-bold">Mis Ofertas Publicadas</div>
                <div class="card-body table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Título</th>
                                <th>Precio Oferta</th>
                                <th>Vigencia</th>
                                <th>Límite</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ofertas as $of): ?>
                            <tr>
                                <td><?= htmlspecialchars($of['titulo']) ?></td>
                                <td class="fw-bold text-success">$<?= number_format($of['precio_oferta'], 2) ?></td>
                                <td><small><?= $of['fecha_inicio'] ?> al <?= $of['fecha_fin'] ?></small></td>
                                <td><?= is_null($of['cantidad_cupones']) ? 'Ilimitado' : $of['cantidad_cupones'] ?></td>
                                <td><span class="badge bg-<?= $of['estado'] === 'disponible' ? 'success' : 'secondary' ?>"><?= $of['estado'] ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>