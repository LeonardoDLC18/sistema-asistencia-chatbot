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

$dni = trim($data['dni'] ?? '');
$nombres = trim($data['nombres'] ?? '');
$apellido_paterno = trim($data['apellido_paterno'] ?? '');
$apellido_materno = trim($data['apellido_materno'] ?? '');
$telefono_whatsapp = trim($data['telefono_whatsapp'] ?? '');
$correo = trim($data['correo'] ?? '');

if ($nombres === '' || $telefono_whatsapp === '') {
    echo json_encode(["success" => false, "message" => "Ingrese nombres y WhatsApp del apoderado."]);
    exit;
}

$telefono_normalizado = normalizarTelefonoWhatsApp($telefono_whatsapp);

if ($telefono_normalizado === '') {
    echo json_encode(["success" => false, "message" => "El número de WhatsApp no es válido."]);
    exit;
}

$queryExiste = "
    SELECT id_Apoderado 
    FROM Apoderado 
    WHERE telefono_whatsapp_normalizado = ?
    LIMIT 1
";

$stmt = $conexion->prepare($queryExiste);
$stmt->bind_param("s", $telefono_normalizado);
$stmt->execute();
$resultado = $stmt->get_result();
$existente = $resultado->fetch_assoc();
$stmt->close();

if ($existente) {
    echo json_encode([
        "success" => true,
        "message" => "✅ El apoderado ya existía. Se seleccionó automáticamente.",
        "id_Apoderado" => $existente['id_Apoderado']
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$query = "
    INSERT INTO Apoderado
    (
        dni,
        nombres,
        apellido_paterno,
        apellido_materno,
        telefono,
        telefono_whatsapp,
        telefono_whatsapp_normalizado,
        correo,
        estado,
        verificado,
        autoriza_whatsapp
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'activo', 0, 1)
";

$stmt = $conexion->prepare($query);

$stmt->bind_param(
    "ssssssss",
    $dni,
    $nombres,
    $apellido_paterno,
    $apellido_materno,
    $telefono_normalizado,
    $telefono_whatsapp,
    $telefono_normalizado,
    $correo
);

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "✅ Apoderado registrado correctamente.",
        "id_Apoderado" => $stmt->insert_id
    ], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Error al registrar apoderado: " . $stmt->error
    ], JSON_UNESCAPED_UNICODE);
}

$stmt->close();

function normalizarTelefonoWhatsApp($telefono)
{
    $numero = preg_replace('/\D+/', '', $telefono);

    if ($numero === '') {
        return '';
    }

    if (strlen($numero) === 9 && substr($numero, 0, 1) === '9') {
        return '51' . $numero;
    }

    if (strlen($numero) === 11 && substr($numero, 0, 2) === '51') {
        return $numero;
    }

    if (strlen($numero) >= 10 && strlen($numero) <= 15) {
        return $numero;
    }

    return '';
}