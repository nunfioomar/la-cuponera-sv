<?php
require_once '../config/db.php';
verificarRol('cliente');

$stmtCli = $pdo->prepare("SELECT * FROM clientes WHERE usuario_id = ?");
$stmtCli->execute([$_SESSION['usuario_id']]);
$cliente = $stmtCli->fetch(PDO::FETCH_ASSOC);

$stmtCompras = $pdo->prepare("
    SELECT c.*, o.titulo, o.precio_oferta, o.fecha_limite_canje, e.nombre_empresa, e.nit_empresa
    FROM compras c
    JOIN ofertas o ON c.oferta_id = o.id
    JOIN empresas e ON o.empresa_id = e.id
    WHERE c.cliente_id = ?
    ORDER BY c.id DESC
");
$stmtCompras->execute([$cliente['id']]);
$compras = $stmtCompras->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<h3 class="fw-bold mb-4">Mis Cupones y Facturas Digitales</h3>

<?php if (isset($_GET['compra_exitosa'])): ?>
    <div class="alert alert-success">¡Pago procesado con éxito! Se ha generado tu factura y los códigos únicos de legitimidad para tus cupones.</div>
<?php endif; ?>

<?php if (count($compras) === 0): ?>
    <div class="alert alert-info">Aún no has realizado compras de cupones.</div>
<?php endif; ?>

<?php foreach ($compras as $comp): 
    $stmtCodigos = $pdo->prepare("SELECT codigo_unico FROM cupones_comprados WHERE compra_id = ?");
    $stmtCodigos->execute([$comp['id']]);
    $codigos = $stmtCodigos->fetchAll(PDO::FETCH_COLUMN);
?>
    <div class="card shadow-sm mb-4 border-start border-success border-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <div>
                <strong>Factura #<?= str_pad($comp['id'], 5, '0', STR_PAD_LEFT) ?></strong> | Fecha: <?= $comp['fecha_compra'] ?>
            </div>
            <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">🖨️ Imprimir Factura</button>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-1"><strong>Cliente:</strong> <?= htmlspecialchars($cliente['nombres'] . ' ' . $cliente['apellidos']) ?> (DUI: <?= htmlspecialchars($cliente['dui']) ?>)</p>
                    <p class="mb-1"><strong>Empresa Ofertante:</strong> <?= htmlspecialchars($comp['nombre_empresa']) ?> (NIT: <?= htmlspecialchars($comp['nit_empresa']) ?>)</p>
                    <p class="mb-1"><strong>Promoción:</strong> <?= htmlspecialchars($comp['titulo']) ?></p>
                    <p class="mb-1"><strong>Válido para canjear hasta:</strong> <?= $comp['fecha_limite_canje'] ?></p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-1">Cantidad comprada: <strong><?= $comp['cantidad'] ?></strong></p>
                    <p class="mb-1">Precio unitario: $<?= number_format($comp['precio_oferta'], 2) ?></p>
                    <h4 class="text-success fw-bold mt-2">Total Pagado: $<?= number_format($comp['monto_pagado'], 2) ?></h4>
                </div>
            </div>
            <hr>
            <h6 class="fw-bold">🎟️ Códigos Únicos de Validación Generados:</h6>
            <div class="d-flex flex-wrap gap-2 mt-2">
                <?php foreach ($codigos as $cod): ?>
                    <span class="badge bg-dark fs-6 p-2 font-monospace"><?= htmlspecialchars($cod) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php include '../includes/footer.php'; ?>