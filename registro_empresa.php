<?php
require_once 'config/db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_empresa = trim($_POST['nombre_empresa']);
    $nit_empresa = trim($_POST['nit_empresa']);
    $direccion = trim($_POST['direccion']);
    $telefono = trim($_POST['telefono']);
    $correo = trim($_POST['correo']);
    $usuario = trim($_POST['usuario']);
    $password = $_POST['password'];

    try {
        $pdo->beginTransaction();
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO usuarios (usuario, correo, password, rol) VALUES (?, ?, ?, 'empresa')");
        $stmt->execute([$usuario, $correo, $hash]);
        $usuario_id = $pdo->lastInsertId();

        $stmt2 = $pdo->prepare("INSERT INTO empresas (usuario_id, nombre_empresa, nit_empresa, direccion, telefono) VALUES (?, ?, ?, ?, ?)");
        $stmt2->execute([$usuario_id, $nombre_empresa, $nit_empresa, $direccion, $telefono]);
        $pdo->commit();

        header("Location: login.php?msg=registrado");
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Error: El usuario, correo o NIT ya está registrado.";
    }
}
include 'includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h4 class="mb-3">Registro de Empresa Ofertante</h4>
                <p class="text-muted small">Al registrarte, un administrador revisará tu solicitud y asignará el porcentaje de comisión para que puedas publicar ofertas.</p>
                <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Nombre de la Empresa</label>
                        <input type="text" name="nombre_empresa" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">NIT de la Empresa</label>
                            <input type="text" name="nit_empresa" class="form-control" placeholder="0614-000000-000-0" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Teléfono</label>
                            <input type="text" name="telefono" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Dirección Física</label>
                        <textarea name="direccion" class="form-control" rows="2" required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Usuario</label>
                            <input type="text" name="usuario" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Correo Electrónico</label>
                            <input type="email" name="correo" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contraseña</label>
                        <input type="password" name="password" class="form-control" minlength="6" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Enviar Solicitud de Empresa</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>