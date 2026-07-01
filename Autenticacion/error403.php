<?php
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Acceso Denegado</title>
    <link rel="stylesheet" href="../Autenticacion/CSS/error403.css"> <!-- 🔗 Enlace al CSS separado -->
</head>
<body>
    <div class="container">
        <h1>🚫 403 - Acceso Denegado</h1>
        <p>Lo sentimos, no tienes permisos para acceder a esta página.</p>
        <div class="cerrar-sesion">
        <a href="../Autenticacion/logout.php">Cerrar sesión</a>
    </div>
    </div>
</body>
</html>
