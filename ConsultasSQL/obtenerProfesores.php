<?php
session_start();

// 📌 Verificar si la sesión está activa
if (!isset($_SESSION['usuario'])) {
    header("Location: ../Autenticacion/error403.php");
    exit();
}

// 📌 Conectar a la base de datos
$conexion_path = '../ConsultasSQL/conexion.php';
if (!file_exists($conexion_path)) {
    echo json_encode(["error" => "❌ Archivo de conexión no encontrado"]);
    exit();
}

require $conexion_path;

// 📌 Configurar cabecera JSON
header('Content-Type: application/json');

// 📌 Verificar conexión
if (!$conexion) {
    echo json_encode(["error" => "❌ Error de conexión: " . mysqli_connect_error()]);
    exit();
}

// 📌 Consulta SQL para obtener profesores
$query = "SELECT id_Trabajador, nombre, apellido_paterno, apellido_materno 
          FROM Trabajador
          WHERE estado = 'activo' AND id_Rol = 1 ORDER BY nombre ASC";

$resultado = $conexion->query($query);

// 📌 Verificar si la consulta falló
if (!$resultado) {
    echo json_encode(["error" => "❌ Error en la consulta: " . $conexion->error]);
    exit();
}

// 📌 Procesar resultados
$profesores = [];
while ($fila = $resultado->fetch_assoc()) {
    $profesores[] = $fila;
}

// 📌 Enviar respuesta JSON
echo json_encode($profesores);
?>
