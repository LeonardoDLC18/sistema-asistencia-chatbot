<?php
session_start();
require '../ConsultasSQL/conexion.php'; // 🔗 Conectar a la base de datos

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = $_POST['correo'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($correo) || empty($password)) {
        $_SESSION['error'] = "⚠️ Debes ingresar tu correo y contraseña.";
        header("Location: login.php");
        exit();
    }

    // 📌 Buscar usuario en la base de datos
    $query = "SELECT id_Trabajador, nombre, correo, contra, id_Rol FROM Trabajador WHERE correo = ? AND estado = 'activo'";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param("s", $correo);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $usuario = $resultado->fetch_assoc();

    if ($usuario && password_verify($password, $usuario['contra'])) {
        // ✅ Guardar datos en sesión
        $_SESSION['usuario'] = $usuario['correo'];
        $_SESSION['nombre'] = $usuario['nombre'];
        $_SESSION['id_profesor'] = $usuario['id_Trabajador']; 
        $_SESSION['rol'] = $usuario['id_Rol']; 

        session_regenerate_id(true); // Evitar ataques de fijación de sesión

        // 📌 Obtener la página que intentaba acceder antes de hacer login
        $redirect_url = $_SESSION['redirect_to'] ?? '../Paginas/asistencia-registro.php';
        unset($_SESSION['redirect_to']); // 🔥 Limpiar SOLO DESPUÉS de obtener la URL

        // ✅ Verificar si el usuario tiene permisos para la URL que intentaba visitar
        if (!verificarAccesoPermitido($usuario['id_Rol'], $redirect_url)) {
            // 🚨 Si NO tiene acceso, enviarlo a una página válida según su rol
            $redirect_url = obtenerPaginaPorDefecto($usuario['id_Rol']);
        }

        header("Location: $redirect_url");
        exit();
    } else {
        $_SESSION['error'] = "❌ Correo o contraseña incorrectos.";
        header("Location: login.php");
        exit();
    }
}

/**
 * 📌 Función para verificar si un usuario tiene acceso a una página específica
 */
function verificarAccesoPermitido($rol, $url) {
    $permisos = [
        'asistencia-registro-profesores.php' => [1, 3], // Profesores y Admins
        'cursos-calificaciones.php' => [1, 3], // Profesores y Admins
        'asistencia-dashboard.php' => [3], // Solo Admins
        'asistencia-registro.php' => [3], // Solo Admins
        'asistencia-aulas.php' => [3] // Solo Admins
    ];

    $pagina = basename(parse_url($url, PHP_URL_PATH)); // 🔥 Extraer solo el nombre del archivo

    return isset($permisos[$pagina]) && in_array($rol, $permisos[$pagina]);
}

/**
 * 📌 Función para obtener la página predeterminada según el rol
 */
function obtenerPaginaPorDefecto($rol) {
    return ($rol == 3) ? '../Paginas/asistencia-registro.php' : '../Paginas/asistencia-registro-profesores.php';
}
?>
