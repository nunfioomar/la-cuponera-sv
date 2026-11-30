<?php
require_once 'config/db.php';
$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario']);
    $correo = trim($_POST['correo']);
    $nueva_password = $_POST['nueva_password'];

    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = ? AND correo = ?");
    $stmt->execute([$usuario, $correo]);
    $user = $stmt->fetch();

    if ($user) {
        $hash = password_hash($nueva_password, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?")->execute([$hash, $user['id']]);
        $mensaje = "Contraseña restablecida con éxito. Ya puedes iniciar sesión.";
    } else {
        $error = "No se encontró ninguna cuenta que coincida con ese usuario y correo.";
    }
}
include 'includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h4 class="mb-3">Recuperar Contraseña</h4>
                <?php if ($mensaje): ?><div class="alert alert-success"><?= $mensaje ?></div><?php endif; ?>
                <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Nombre de Usuario</label>
                        <input type="text" name="usuario" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Correo Electrónico Registrado</label>
                        <input type="email" name="correo" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nueva Contraseña</label>
                        <input type="password" name="nueva_password" class="form-control" minlength="6" required>
                    </div>
                    <button type="submit" class="btn btn-secondary w-100">Actualizar Contraseña</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>