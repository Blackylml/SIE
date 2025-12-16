<?php
// Script para configurar el usuario administrador
require_once 'config/database.php';

try {
    $conn = getDBConnection();

    // Generar hash correcto para la contraseña "password"
    $password = password_hash('password', PASSWORD_DEFAULT);

    // Actualizar o insertar usuario admin
    $stmt = $conn->prepare("
        INSERT INTO usuarios (username, password, nombre, email)
        VALUES ('admin', ?, 'Administrador', 'admin@sistema.com')
        ON DUPLICATE KEY UPDATE password = ?
    ");

    $stmt->execute([$password, $password]);

    echo "✅ Usuario administrador configurado exitosamente\n";
    echo "📧 Usuario: admin\n";
    echo "🔑 Contraseña: password\n";
    echo "🔗 Accede en: http://localhost/web/Mantenimiento/\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Setup Completado</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { background: white; padding: 20px; border-radius: 8px; max-width: 500px; margin: 0 auto; }
        .success { color: #16a085; }
        .error { color: #e74c3c; }
    </style>
</head>
<body>
    <div class="container">
        <h2>🚀 Sistema Configurado</h2>
        <p class="success">El usuario administrador ha sido configurado correctamente.</p>
        <p><strong>Usuario:</strong> admin</p>
        <p><strong>Contraseña:</strong> password</p>
        <p><a href="index.php" style="color: #dc2626;">→ Ir al Sistema</a></p>
    </div>
</body>
</html>