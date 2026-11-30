<?php
require_once 'config/db.php';
include 'includes/header.php';

// Obtener ofertas disponibles y vigentes de empresas aprobadas
$hoy = date('Y-m-d');
$stmt = $pdo->prepare("
    SELECT o.*, e.nombre_empresa,
           (SELECT COALESCE(SUM(c.cantidad), 0) FROM compras c WHERE c.oferta_id = o.id) AS vendidos
    FROM ofertas o
    JOIN empresas e ON o.empresa_id = e.id
    WHERE o.estado = 'disponible' 
      AND e.estado_aprobacion = 'aprobado'
      AND o.fecha_inicio <= ? AND o.fecha_fin >= ?
    ORDER BY o.id DESC
");
$stmt->execute([$hoy, $hoy]);
$ofertas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="p-4 mb-4 bg-white rounded-3 shadow-sm border-start border-primary border-5">
    <h2 class="fw-bold text-primary">Promociones y Cupones Disponibles</h2>
    <p class="text-muted mb-0">Descubre los mejores descuentos en El Salvador. ¡Regístrate o inicia sesión como cliente para adquirir tus cupones!</p>
</div>

<div class="row">
    <?php if (count($ofertas) === 0): ?>
        <div class="col-12">
            <div class="alert alert-info">Aún no hay promociones activas disponibles en este momento.</div>
        </div>
    <?php endif; ?>

    <?php foreach ($ofertas as $o): 
        $disponibles = is_null($o['cantidad_cupones']) ? 'Ilimitados' : ($o['cantidad_cupones'] - $o['vendidos']);
        if (!is_null($o['cantidad_cupones']) && $disponibles <= 0) continue; // Ocultar si se agotaron
    ?>
        <div class="col-md-4 mb-4">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-body d-flex flex-column">
                    <span class="badge bg-secondary align-self-start mb-2"><?= htmlspecialchars($o['nombre_empresa']) ?></span>
                    <h5 class="card-title fw-bold"><?= htmlspecialchars($o['titulo']) ?></h5>
                    <p class="card-text text-muted small flex-grow-1"><?= nl2br(htmlspecialchars($o['descripcion'])) ?></p>
                    
                    <div class="my-2">
                        <span class="text-decoration-line-through text-muted me-2">$<?= number_format($o['precio_regular'], 2) ?></span>
                        <span class="fs-4 fw-bold text-success">$<?= number_format($o['precio_oferta'], 2) ?></span>
                    </div>

                    <ul class="list-unstyled small text-muted mb-3">
                        <li>📅 <strong>Vence oferta:</strong> <?= $o['fecha_fin'] ?></li>
                        <li>🎟️ <strong>Canjeable hasta:</strong> <?= $o['fecha_limite_canje'] ?></li>
                        <li>📦 <strong>Disponibles:</strong> <?= $disponibles ?></li>
                    </ul>

                    <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'cliente'): ?>
                        <a href="cliente/comprar.php?id=<?= $o['id'] ?>" class="btn btn-primary w-100 fw-bold">Comprar Cupón</a>
                    <?php elseif (!isset($_SESSION['usuario_id'])): ?>
                        <a href="login.php" class="btn btn-outline-primary w-100">Inicia sesión para comprar</a>
                    <?php else: ?>
                        <button class="btn btn-secondary w-100" disabled>Solo clientes pueden comprar</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php include 'includes/footer.php'; ?>