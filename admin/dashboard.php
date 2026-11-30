<?php
require_once '../config/db.php';
verificarRol('admin');

$mensaje = '';
$error = '';

// 1. Procesar aprobación o rechazo de empresa
if (isset($_POST['accion_empresa'])) {
    $empresa_id = $_POST['empresa_id'];
    $estado = $_POST['estado'];
    $comision = ($estado === 'aprobado') ? floatval($_POST['comision']) : 0;

    $stmt = $pdo->prepare("UPDATE empresas SET estado_aprobacion = ?, porcentaje_comision = ? WHERE id = ?");
    $stmt->execute([$estado, $comision, $empresa_id]);
    $mensaje = "Estado de la empresa actualizado correctamente.";
}

// 2. Procesar registro de nuevo Administrador
if (isset($_POST['crear_admin'])) {
    $usuario = trim($_POST['usuario']);
    $correo = trim($_POST['correo']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare("INSERT INTO usuarios (usuario, correo, password, rol) VALUES (?, ?, ?, 'admin')");
        $stmt->execute([$usuario, $correo, $password]);
        $mensaje = "Nuevo administrador registrado con éxito.";
    } catch (PDOException $e) {
        $error = "Error: El usuario o correo ya existe.";
    }
}

// Consultas para las vistas del Admin
$empresas = $pdo->query("SELECT e.*, u.correo, u.usuario FROM empresas e JOIN usuarios u ON e.usuario_id = u.id ORDER BY e.id DESC")->fetchAll(PDO::FETCH_ASSOC);

$reportes = $pdo->query("
    SELECT 
        e.nombre_empresa,
        e.porcentaje_comision,
        COALESCE(SUM(c.cantidad), 0) AS total_cupones_vendidos,
        COALESCE(SUM(c.monto_pagado), 0) AS total_ventas,
        COALESCE(SUM(c.monto_pagado * (e.porcentaje_comision / 100)), 0) AS ganancia_plataforma,
        COALESCE(SUM(c.monto_pagado * (1 - (e.porcentaje_comision / 100))), 0) AS ganancia_empresa
    FROM empresas e
    LEFT JOIN ofertas o ON e.id = o.empresa_id
    LEFT JOIN compras c ON o.id = c.oferta_id
    WHERE e.estado_aprobacion = 'aprobado'
    GROUP BY e.id
")->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<h3 class="fw-bold mb-4">Panel de Administración</h3>
<?php if ($mensaje): ?><div class="alert alert-success"><?= $mensaje ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<div class="row">
    <!-- Gestión de Empresas -->
    <div class="col-lg-8 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white fw-bold">Solicitudes y Gestión de Empresas</div>
            <div class="card-body table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Empresa / NIT</th>
                            <th>Contacto</th>
                            <th>Estado</th>
                            <th>Comisión (%)</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($empresas as $emp): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($emp['nombre_empresa']) ?></strong><br>
                                <small class="text-muted">NIT: <?= htmlspecialchars($emp['nit_empresa']) ?></small>
                            </td>
                            <td>
                                <small><?= htmlspecialchars($emp['correo']) ?><br><?= htmlspecialchars($emp['telefono']) ?></small>
                            </td>
                            <td>
                                <span class="badge bg-<?= $emp['estado_aprobacion'] === 'aprobado' ? 'success' : ($emp['estado_aprobacion'] === 'pendiente' ? 'warning' : 'danger') ?>">
                                    <?= ucfirst($emp['estado_aprobacion']) ?>
                                </span>
                            </td>
                            <td colspan="2">
                                <form method="POST" class="d-flex gap-2">
                                    <input type="hidden" name="empresa_id" value="<?= $emp['id'] ?>">
                                    <input type="number" step="0.01" min="0" max="100" name="comision" class="form-control form-control-sm" style="width:90px;" value="<?= $emp['porcentaje_comision'] ?>" placeholder="%" required>
                                    <select name="estado" class="form-select form-select-sm" style="width:120px;">
                                        <option value="aprobado" <?= $emp['estado_aprobacion'] === 'aprobado' ? 'selected' : '' ?>>Aprobar</option>
                                        <option value="rechazado" <?= $emp['estado_aprobacion'] === 'rechazado' ? 'selected' : '' ?>>Rechazar</option>
                                    </select>
                                    <button type="submit" name="accion_empresa" class="btn btn-sm btn-primary">Guardar</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Crear nuevo Admin -->
    <div class="col-lg-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-secondary text-white fw-bold">Registrar Nuevo Administrador</div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-2">
                        <label class="form-label small">Usuario</label>
                        <input type="text" name="usuario" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Correo</label>
                        <input type="email" name="correo" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Contraseña</label>
                        <input type="password" name="password" class="form-control form-control-sm" minlength="6" required>
                    </div>
                    <button type="submit" name="crear_admin" class="btn btn-dark btn-sm w-100">Crear Administrador</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Reportes de Negocio -->
<div class="card shadow-sm mt-2">
    <div class="card-header bg-primary text-white fw-bold">📊 Reportes de Ventas y Ganancias por Empresa</div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="table-light">
                <tr>
                    <th>Empresa Ofertante</th>
                    <th>% Comisión</th>
                    <th>Total Cupones Vendidos</th>
                    <th>Total Ventas Brutas</th>
                    <th>Ganancia La Cuponera (Comisión)</th>
                    <th>Ganancia Neta Empresa</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $gran_total_ganancia = 0;
                foreach ($reportes as $rep): 
                    $gran_total_ganancia += $rep['ganancia_plataforma'];
                ?>
                <tr>
                    <td><?= htmlspecialchars($rep['nombre_empresa']) ?></td>
                    <td><?= number_format($rep['porcentaje_comision'], 2) ?>%</td>
                    <td><?= $rep['total_cupones_vendidos'] ?></td>
                    <td>$<?= number_format($rep['total_ventas'], 2) ?></td>
                    <td class="fw-bold text-success">$<?= number_format($rep['ganancia_plataforma'], 2) ?></td>
                    <td>$<?= number_format($rep['ganancia_empresa'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="table-dark">
                    <td colspan="4" class="text-end fw-bold">TOTAL GANANCIAS OBTENIDAS POR LA PLATAFORMA:</td>
                    <td colspan="2" class="fw-bold fs-5 text-warning">$<?= number_format($gran_total_ganancia, 2) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>