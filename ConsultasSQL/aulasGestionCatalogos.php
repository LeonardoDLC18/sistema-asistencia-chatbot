<?php
session_start();
require_once __DIR__ . '/conexion.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario']) || !isset($_SESSION['rol'])) {
    http_response_code(403);
    echo json_encode(["error" => "Sesión no válida"]);
    exit;
}

if ((int) $_SESSION['rol'] !== 3) {
    http_response_code(403);
    echo json_encode(["error" => "No autorizado"]);
    exit;
}

$respuesta = [
    "niveles" => [],
    "secciones" => [],
    "tutores" => []
];

$query = "SELECT id_Nivel, nombre FROM Nivel ORDER BY id_Nivel ASC";
$resultado = $conexion->query($query);
while ($fila = $resultado->fetch_assoc()) {
    $respuesta["niveles"][] = $fila;
}

$query = "SELECT id_Seccion, nombre FROM Seccion ORDER BY nombre ASC";
$resultado = $conexion->query($query);
while ($fila = $resultado->fetch_assoc()) {
    $respuesta["secciones"][] = $fila;
}

$query = "
    SELECT 
        id_Trabajador,
        CONCAT(nombre, ' ', apellido_paterno, ' ', apellido_materno) AS nombre_completo
    FROM Trabajador
    WHERE estado = 'activo'
    ORDER BY apellido_paterno ASC, apellido_materno ASC, nombre ASC
";
$resultado = $conexion->query($query);
while ($fila = $resultado->fetch_assoc()) {
    $respuesta["tutores"][] = $fila;
}

echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);