<?php
$servidor = "iepnivela.edu.pe";  // Dirección del servidor MySQL
$usuario = "iepnivel_na2024";    // Usuario de MySQL
$password = "Le0Lyt0$18";        //
$base_datos = "iepnivel_sistemaChatBot"; // Nombre de la base de datos
$puerto = "3306"; // Puerto MySQL

// Crear conexión
$conexion = new mysqli($servidor, $usuario, $password, $base_datos, $puerto);

// Verificar conexión
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

// FORZAR UTF-8 PARA SOLUCIONAR LOS CARACTERES EXTRAÑOS
$conexion->set_charset("utf8mb4");

?>