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

if (!$data) {
    echo json_encode(["success" => false, "message" => "Datos inválidos"]);
    exit;
}

$id_Aula = isset($data['id_Aula']) && $data['id_Aula'] !== '' ? intval($data['id_Aula']) : null;
$grado = trim($data['grado'] ?? '');
$id_Nivel = intval($data['id_Nivel'] ?? 0);
$id_Seccion = intval($data['id_Seccion'] ?? 0);
$capacidad_maxima = intval($data['capacidad_maxima'] ?? 0);
$id_Profesor_Tutor = isset($data['id_Profesor_Tutor']) && $data['id_Profesor_Tutor'] !== ''
    ? intval($data['id_Profesor_Tutor'])
    : null;

$id_Estado_Aula_Automatico = 1;

if ($grado === '' || $id_Nivel <= 0 || $id_Seccion <= 0 || $capacidad_maxima <= 0) {
    echo json_encode(["success" => false, "message" => "Complete todos los campos obligatorios."]);
    exit;
}

$queryDuplicado = $id_Aula === null
    ? "SELECT id_Aula FROM Aula WHERE grado = ? AND id_Nivel = ? AND id_Seccion = ? LIMIT 1"
    : "SELECT id_Aula FROM Aula WHERE grado = ? AND id_Nivel = ? AND id_Seccion = ? AND id_Aula <> ? LIMIT 1";

$stmt = $conexion->prepare($queryDuplicado);

if ($id_Aula === null) {
    $stmt->bind_param("sii", $grado, $id_Nivel, $id_Seccion);
} else {
    $stmt->bind_param("siii", $grado, $id_Nivel, $id_Seccion, $id_Aula);
}

$stmt->execute();
$resultadoDuplicado = $stmt->get_result();

if ($resultadoDuplicado->num_rows > 0) {
    echo json_encode(["success" => false, "message" => "Ya existe un aula con el mismo grado, nivel y sección."]);
    exit;
}

if ($id_Aula === null) {
    $capacidad_actual = 0;

    $query = "
        INSERT INTO Aula
        (
            grado,
            capacidad_actual,
            capacidad_maxima,
            id_Profesor_Tutor,
            id_Seccion,
            id_Nivel,
            id_Estado_Aula,
            estado
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, 'activo')
    ";

    $stmt = $conexion->prepare($query);
    $stmt->bind_param(
        "siiiiii",
        $grado,
        $capacidad_actual,
        $capacidad_maxima,
        $id_Profesor_Tutor,
        $id_Seccion,
        $id_Nivel,
        $id_Estado_Aula_Automatico
    );

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "✅ Aula registrada correctamente."]);
    } else {
        echo json_encode(["success" => false, "message" => "Error al registrar aula: " . $stmt->error]);
    }

    exit;
}

$query = "
    UPDATE Aula
    SET
        grado = ?,
        capacidad_maxima = ?,
        id_Profesor_Tutor = ?,
        id_Seccion = ?,
        id_Nivel = ?
    WHERE id_Aula = ?
";

$stmt = $conexion->prepare($query);
$stmt->bind_param(
    "siiiii",
    $grado,
    $capacidad_maxima,
    $id_Profesor_Tutor,
    $id_Seccion,
    $id_Nivel,
    $id_Aula
);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "✅ Aula actualizada correctamente."]);
} else {
    echo json_encode(["success" => false, "message" => "Error al actualizar aula: " . $stmt->error]);
}