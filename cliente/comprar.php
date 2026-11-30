<?php
require_once '../config/db.php';
verificarRol('cliente');

if (!isset($_GET['id'])) {
    header("Location: ../index.php");
    exit;
}

$oferta_id = intval($_GET['id']);
$stmt = $pdo->prepare("SELECT o.*, e.nombre_empresa FROM ofertas o JOIN empresas e ON o.empresa_id = e.id WHERE o.id = ? AND o.estado = 'disponible'");
$stmt->execute([$oferta_id]);
$oferta = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$oferta) {
    die("Oferta no encontrada o no disponible.");
}

// Obtener ID de cliente
$stmtCli = $pdo->prepare("SELECT id FROM clientes WHERE usuario_id = ?");
$stmtCli->execute([$_SESSION['usuario_id']]);
$cliente_id = $stmtCli->fetchColumn();

// Verificar cuántos cupones de esta oferta ya compró este cliente
$stmtComp = $pdo->prepare("SELECT COALESCE(SUM(cantidad), 0) FROM compras WHERE cliente_id = ? AND oferta_id = ?");
$stmtComp->execute([$cliente_id, $oferta_id]);
$comprados_antes = intval($stmtComp->fetchColumn());

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cantidad = intval($_POST['cantidad']);
    $tarjeta = trim($_POST['numero_tarjeta']);
    $vencimiento = $_POST['fecha_vencimiento']; // Formato YYYY-MM
    $cvv = trim($_POST['cvv']);

    $mes_actual = date('Y-m');

    if ($vencimiento <= $mes_actual) {
        $error = "Transacción rechazada: La fecha de vencimiento de la tarjeta debe ser mayor a la fecha actual.";
    } elseif ($cantidad < 1 || ($comprados_antes + $cantidad) > 5) {
        $error = "Límite excedido: Solo puedes comprar un máximo de 5 cupones por oferta (ya posees $comprados_antes).";
    } else {
        $monto_total = $cantidad * $oferta['precio_oferta'];
        $pdo->beginTransaction();

        $insCompra = $pdo->prepare("INSERT INTO compras (cliente_id, oferta_id, cantidad, monto_pagado) VALUES (?, ?, ?, ?)");
        $insCompra->execute([$cliente_id, $oferta_id, $cantidad, $monto_total]);
        $compra_id = $pdo->lastInsertId();

        // Generar código único por cada cupón comprado
        $insCupon = $pdo->prepare("INSERT INTO cupones_comprados (compra_id, codigo_unico) VALUES (?, ?)");
        for ($i = 0; $i < $cantidad; $i++) {
            $codigo = 'CUPSV-' . $oferta_id . '-' . strtoupper(bin2hex(random_bytes(4)));
            $insCupon->execute([$compra_id, $codigo]);
        }

        $pdo->commit();
        header("Location: historial.php?compra_exitosa=" . $compra_id);
        exit;
    }
}

include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white fw-bold">Comprar Cupón - Pasarela de Pago</div>
            <div class="card-body p-4">
                <h5><?= htmlspecialchars($oferta['titulo']) ?></h5>
                <p class="text-muted mb-2">Empresa: <?= htmlspecialchars($oferta['nombre_empresa']) ?></p>
                <p class="fs-5 fw-bold text-success">Precio por cupón: $<?= number_format($oferta['precio_oferta'], 2) ?></p>
                <p class="small text-secondary">Has comprado <strong><?= $comprados_antes ?> de 5</strong> cupones permitidos para esta promoción.</p>

                <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

                <?php if ($comprados_antes >= 5): ?>
                    <div class="alert alert-warning">Ya alcanzaste el límite máximo de 5 cupones para esta oferta.</div>
                    <a href="../index.php" class="btn btn-secondary w-100">Volver al catálogo</a>
                <?php else: ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Cantidad de cupones a comprar (Máx. <?= 5 - $comprados_antes ?>)</label>
                            <input type="number" name="cantidad" class="form-control" min="1" max="<?= 5 - $comprados_antes ?>" value="1" required>
                        </div>
                        <hr>
                        <h6 class="fw-bold mb-3">💳 Datos de Tarjeta de Crédito / Débito</h6>
                        <div class="mb-3">
                            <label class="form-label">Número de Tarjeta (16 dígitos)</label>
                            <input type="text" name="numero_tarjeta" class="form-control" placeholder="4000 1234 5678 9010" pattern="[0-9]{13,16}" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Fecha de Vencimiento</label>
                                <input type="month" name="fecha_vencimiento" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Código CVV</label>
                                <input type="text" name="cvv" class="form-control" placeholder="123" pattern="[0-9]{3,4}" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success w-100 fw-bold">Pagar y Generar Factura</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>