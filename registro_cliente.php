<?php
require_once 'config/db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario']);
    $correo = trim($_POST['correo']);
    $password = $_POST['password'];
    $nombres = trim($_POST['nombres']);
    $apellidos = trim($_POST['apellidos']);
    $dui = trim($_POST['dui']);
    $fecha_nacimiento = $_POST['fecha_nacimiento'];

    // Validar mayoría de edad (+18 años)
    $edad = (new DateTime())->diff(new DateTime($fecha_nacimiento))->y;

    if ($edad < 18) {
        $error = "Debes tener al menos 18 años cumplidos para registrarte.";
    } else {
        try {
            $pdo->beginTransaction();
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (usuario, correo, password, rol) VALUES (?, ?, ?, 'cliente')");
            $stmt->execute([$usuario, $correo, $hash]);
            $usuario_id = $pdo->lastInsertId();

            $stmt2 = $pdo->prepare("INSERT INTO clientes (usuario_id, nombres, apellidos, dui, fecha_nacimiento) VALUES (?, ?, ?, ?, ?)");
            $stmt2->execute([$usuario_id, $nombres, $apellidos, $dui, $fecha_nacimiento]);
            $pdo->commit();

            header("Location: login.php?msg=registrado");
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Error: El usuario, correo o DUI ya se encuentra registrado.";
        }
    }
}
include 'includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h4 class="mb-3">Registro de Cliente</h4>
                <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nombres</label>
                            <input type="text" name="nombres" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Apellidos</label>
                            <input type="text" name="apellidos" class="form-control" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">DUI (00000000-0)</label>
                            <input type="text" name="dui" class="form-control" placeholder="12345678-9" pattern="[0-9]{8}-[0-9]{1}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Fecha de Nacimiento (+18)</label>
                            <input type="date" name="fecha_nacimiento" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nombre de Usuario</label>
                        <input type="text" name="usuario" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Correo Electrónico</label>
                        <input type="email" name="correo" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contraseña</label>
                        <input type="password" name="password" class="form-control" minlength="6" required>
                    </div>
                    <button type="submit" class="btn btn-warning w-100 fw-bold">Completar Registro</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>