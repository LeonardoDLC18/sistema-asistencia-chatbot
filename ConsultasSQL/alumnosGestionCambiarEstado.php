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

$id_Alumno = trim($data['id_Alumno'] ?? '');
$estado = trim($data['estado'] ?? '');

if ($id_Alumno === '' || !in_array($estado, ['activo', 'inactivo'])) {
    echo json_encode(["success" => false, "message" => "Datos inválidos."]);
    exit;
}

$queryAula = "SELECT id_Aula FROM Alumno WHERE id_Alumno = ? LIMIT 1";
$stmt = $conexion->prepare($queryAula);
$stmt->bind_param("s", $id_Alumno);
$stmt->execute();
$resultado = $stmt->get_result();
$alumno = $resultado->fetch_assoc();

if (!$alumno) {
    echo json_encode(["success" => false, "message" => "Alumno no encontrado."]);
    exit;
}

$id_Aula = intval($alumno['id_Aula']);

$query = "UPDATE Alumno SET estado = ? WHERE id_Alumno = ?";
$stmt = $conexion->prepare($query);
$stmt->bind_param("ss", $estado, $id_Alumno);

if ($stmt->execute()) {

    $queryActualizarAula = "
        UPDATE Aula
        SET capacidad_actual = (
            SELECT COUNT(*)
            FROM Alumno
            WHERE id_Aula = ?
              AND estado = 'activo'
        )
        WHERE id_Aula = ?
    ";

    $stmt2 = $conexion->prepare($queryActualizarAula);
    $stmt2->bind_param("ii", $id_Aula, $id_Aula);
    $stmt2->execute();

    echo json_encode(["success" => true, "message" => "✅ Estado del alumno actualizado correctamente."]);
} else {
    echo json_encode(["success" => false, "message" => "Error al actualizar estado: " . $stmt->error]);
}