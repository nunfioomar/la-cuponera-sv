<?php
session_start();

$host = "localhost";
$dbname = "cuponera_db";
$username = "root";
$password = ""; // En XAMPP por defecto va vacío

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Asegurar que exista el admin por defecto con clave encriptada real 'admin123'
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = 'admin'");
    $stmt->execute();
    if ($stmt->rowCount() == 0) {
        $hash = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO usuarios (usuario, correo, password, rol) VALUES ('admin', 'admin@cuponera.sv', ?, 'admin')")->execute([$hash]);
    } else {
        // Actualizar al hash estándar de PHP en caso de que tuviera otro formato
        $hash = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE usuarios SET password = ? WHERE usuario = 'admin'")->execute([$hash]);
    }
} catch (PDOException $e) {
    die("Error de conexión a la base de datos: " . $e->getMessage());
}

// Función para proteger rutas según el rol (Requerimiento Fase 2: prevenir acceso por URL)
function verificarRol($rolRequerido) {
    if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== $rolRequerido) {
        header("Location: /cuponera/login.php?error=acceso_denegado");
        exit;
    }
}
?>