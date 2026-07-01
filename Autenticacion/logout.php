<?php
session_start();

// 📌 Guardar la última página visitada antes de cerrar sesión
if (!isset($_SESSION['redirect_to'])) {
    $_SESSION['redirect_to'] = $_SERVER['HTTP_REFERER'] ?? '../Paginas/asistencia-registro.php';
}

// 📌 Regenerar el ID de sesión antes de destruirla
session_regenerate_id(true);

// 📌 Eliminar todas las variables de sesión
$_SESSION = [];

// 📌 Eliminar la cookie de sesión si existe
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 📌 Destruir la sesión
session_destroy();

// 📌 Redirigir al usuario al login
header("Location: ../Autenticacion/login.php");
exit();
?>
