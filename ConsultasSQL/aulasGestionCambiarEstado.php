<?php
session_start();
require_once __DIR__ . '/conexion.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario']) || !isset($_SESSION['rol'])) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Sesión no válida"]);
    exit;
}

if ((int) $_SESSION['rol'] !== 3) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "No autorizado"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$id_Aula = intval($data['id_Aula'] ?? 0);
$estado = trim($data['estado'] ?? '');

if ($id_Aula <= 0 || !in_array($estado, ['activo', 'inactivo'])) {
    echo json_encode(["success" => false, "message" => "Datos inválidos."]);
    exit;
}

$query = "UPDATE Aula SET estado = ? WHERE id_Aula = ?";
$stmt = $conexion->prepare($query);
$stmt->bind_param("si", $estado, $id_Aula);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "✅ Estado del aula actualizado correctamente."]);
} else {
    echo json_encode(["success" => false, "message" => "Error al actualizar estado: " . $stmt->error]);
}