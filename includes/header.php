<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>La Cuponera SV</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="/cuponera/index.php">🎟️ La Cuponera SV</a>
        <div class="d-flex align-items-center">
            <?php if (isset($_SESSION['usuario_id'])): ?>
                <span class="text-white me-3">Hola, <strong><?= htmlspecialchars($_SESSION['usuario']) ?></strong> (<?= ucfirst($_SESSION['rol']) ?>)</span>
                <?php if ($_SESSION['rol'] === 'admin'): ?>
                    <a href="/cuponera/admin/dashboard.php" class="btn btn-light btn-sm me-2">Panel Admin</a>
                <?php elseif ($_SESSION['rol'] === 'empresa'): ?>
                    <a href="/cuponera/empresa/dashboard.php" class="btn btn-light btn-sm me-2">Mis Ofertas</a>
                <?php elseif ($_SESSION['rol'] === 'cliente'): ?>
                    <a href="/cuponera/cliente/historial.php" class="btn btn-light btn-sm me-2">Mis Cupones</a>
                <?php endif; ?>
                <a href="/cuponera/logout.php" class="btn btn-danger btn-sm">Cerrar Sesión</a>
            <?php else: ?>
                <a href="/cuponera/login.php" class="btn btn-light btn-sm me-2">Iniciar Sesión</a>
                <a href="/cuponera/registro_cliente.php" class="btn btn-warning btn-sm me-2">Registro Cliente</a>
                <a href="/cuponera/registro_empresa.php" class="btn btn-outline-light btn-sm">Soy Empresa</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
<div class="container pb-5">