<?php
session_start();

// 📌 Verificar si hay roles definidos en la página
if (!isset($rolesPermitidos)) {
    header("Location: ../Autenticacion/error403.php");
    exit();
}

// 📌 Si el usuario NO ha iniciado sesión, guardar la URL actual y redirigir al login
if (!isset($_SESSION['usuario']) || !isset($_SESSION['id_profesor']) || !isset($_SESSION['rol'])) {
    if (!isset($_SESSION['redirect_to'])) { 
        $_SESSION['redirect_to'] = $_SERVER['REQUEST_URI']; // 📌 Guardar URL original SOLO si no existe ya
    }
    header("Location: ../Autenticacion/login.php");
    exit();
}

// ✅ Verificar si el usuario tiene un rol permitido
if (!in_array($_SESSION['rol'], $rolesPermitidos)) {
    require '../ConsultasSQL/conexion.php';

    // 🔹 Registrar intento de acceso no autorizado
    $idUsuario = $_SESSION['id_profesor'];
    $paginaIntentada = $_SERVER['REQUEST_URI'];
    $fecha = date("Y-m-d H:i:s");

    $query = "INSERT INTO Logs_Acceso (id_Trabajador, pagina, fecha) VALUES (?, ?, ?)";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param("iss", $idUsuario, $paginaIntentada, $fecha);
    $stmt->execute();
    $stmt->close();
    $conexion->close();

    // 🚨 Redirigir al error 403
    header("Location: ../Autenticacion/error403.php");
    exit();
}
?>
