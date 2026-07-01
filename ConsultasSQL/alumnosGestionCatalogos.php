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
    "aulas" => [],
    "apoderados" => []
];

$queryAulas = "
    SELECT 
        A.id_Aula,
        CONCAT(A.grado, '° ', N.nombre, ' ', S.nombre) AS aula
    FROM Aula A
    INNER JOIN Nivel N ON A.id_Nivel = N.id_Nivel
    INNER JOIN Seccion S ON A.id_Seccion = S.id_Seccion
    WHERE A.estado = 'activo'
    ORDER BY N.id_Nivel ASC, CAST(A.grado AS UNSIGNED) ASC, S.nombre ASC
";

$resultado = $conexion->query($queryAulas);

while ($fila = $resultado->fetch_assoc()) {
    $respuesta["aulas"][] = $fila;
}

$queryApoderados = "
    SELECT 
        id_Apoderado,
        CONCAT(
            nombres, ' ',
            IFNULL(apellido_paterno, ''), ' ',
            IFNULL(apellido_materno, ''),
            ' - ',
            telefono_whatsapp_normalizado
        ) AS apoderado
    FROM Apoderado
    WHERE estado = 'activo'
    ORDER BY apellido_paterno ASC, apellido_materno ASC, nombres ASC
";

$resultado = $conexion->query($queryApoderados);

while ($fila = $resultado->fetch_assoc()) {
    $respuesta["apoderados"][] = $fila;
}

echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);