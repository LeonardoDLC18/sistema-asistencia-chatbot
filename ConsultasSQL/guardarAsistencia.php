<?php
session_start();

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/../ChatBot/enviar_whatsapp.php';
require_once __DIR__ . '/../ChatBot/funciones_chatbot.php';

header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('America/Lima');

/*
|--------------------------------------------------------------------------
| VALIDAR SESIÓN
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['usuario']) || !isset($_SESSION['id_profesor']) || !isset($_SESSION['rol'])) {
    http_response_code(403);
    echo json_encode([
        "success" => false,
        "message" => "🔒 No tienes permiso para registrar asistencia."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$id_Profesor = intval($_SESSION['id_profesor']);
$rolSesion = intval($_SESSION['rol']);

/*
|--------------------------------------------------------------------------
| VALIDAR MÉTODO
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "🚫 Método no permitido."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/*
|--------------------------------------------------------------------------
| VALIDAR ROL
| Rol 1 = Profesor
| Rol 3 = Administrador
|--------------------------------------------------------------------------
*/

if ($rolSesion !== 1 && $rolSesion !== 3) {
    http_response_code(403);
    echo json_encode([
        "success" => false,
        "message" => "❌ No tienes permisos para registrar asistencia."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/*
|--------------------------------------------------------------------------
| LEER DATOS JSON
|--------------------------------------------------------------------------
*/

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "⚠️ Datos JSON inválidos."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$id_Aula = $data['id_Aula'] ?? null;
$asistencias = $data['asistencias'] ?? [];

if (!$id_Aula || !is_numeric($id_Aula)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "⚠️ ID de aula no válido."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$id_Aula = intval($id_Aula);

if (empty($asistencias) || !is_array($asistencias)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "⚠️ No se han enviado datos de asistencia."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/*
|--------------------------------------------------------------------------
| VALIDAR PROFESOR EN BASE DE DATOS
|--------------------------------------------------------------------------
*/

$queryValidateProfesor = "
    SELECT id_Rol 
    FROM Trabajador 
    WHERE id_Trabajador = ? 
      AND estado = 'activo'
    LIMIT 1
";

$stmtValidate = $conexion->prepare($queryValidateProfesor);

if (!$stmtValidate) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "❌ Error preparando validación del usuario: " . $conexion->error
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmtValidate->bind_param("i", $id_Profesor);
$stmtValidate->execute();
$resultValidate = $stmtValidate->get_result();
$profesor = $resultValidate->fetch_assoc();
$stmtValidate->close();

if (!$profesor) {
    http_response_code(403);
    echo json_encode([
        "success" => false,
        "message" => "❌ El usuario no existe o está inactivo."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$rolBD = intval($profesor['id_Rol']);

if ($rolBD !== 1 && $rolBD !== 3) {
    http_response_code(403);
    echo json_encode([
        "success" => false,
        "message" => "❌ No tienes permisos para registrar asistencia."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/*
|--------------------------------------------------------------------------
| VALIDAR AULA
|--------------------------------------------------------------------------
*/

$queryAula = "
    SELECT id_Aula 
    FROM Aula 
    WHERE id_Aula = ? 
      AND estado = 'activo'
    LIMIT 1
";

$stmtAula = $conexion->prepare($queryAula);
$stmtAula->bind_param("i", $id_Aula);
$stmtAula->execute();
$resultAula = $stmtAula->get_result();
$aula = $resultAula->fetch_assoc();
$stmtAula->close();

if (!$aula) {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "message" => "⚠️ El aula seleccionada no existe o está inactiva."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/*
|--------------------------------------------------------------------------
| VALIDAR SI YA EXISTE REGISTRO HOY
|--------------------------------------------------------------------------
*/

$fecha = date('Y-m-d');

$queryCheck = "
    SELECT id_Registro 
    FROM Registro_Asistencia 
    WHERE id_Aula = ? 
      AND fecha = ?
    LIMIT 1
";

$stmtCheck = $conexion->prepare($queryCheck);
$stmtCheck->bind_param("is", $id_Aula, $fecha);
$stmtCheck->execute();
$stmtCheck->store_result();

if ($stmtCheck->num_rows > 0) {
    $stmtCheck->close();

    http_response_code(409);
    echo json_encode([
        "success" => false,
        "message" => "⚠️ Ya existe un registro de asistencia para esta aula hoy."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmtCheck->close();

/*
|--------------------------------------------------------------------------
| REGISTRAR ASISTENCIA
|--------------------------------------------------------------------------
*/

$hora = date('H:i:s');
$totalRegistrados = 0;
$totalAusentesTarde = 0;
$id_Registro = null;

$conexion->begin_transaction();

try {

    /*
    |--------------------------------------------------------------------------
    | INSERTAR REGISTRO GENERAL
    |--------------------------------------------------------------------------
    */

    $queryInsertRegistro = "
        INSERT INTO Registro_Asistencia 
        (id_Aula, fecha, hora, id_Profesor) 
        VALUES (?, ?, ?, ?)
    ";

    $stmtInsertRegistro = $conexion->prepare($queryInsertRegistro);

    if (!$stmtInsertRegistro) {
        throw new Exception("❌ Error preparando registro general: " . $conexion->error);
    }

    $stmtInsertRegistro->bind_param("issi", $id_Aula, $fecha, $hora, $id_Profesor);

    if (!$stmtInsertRegistro->execute()) {
        throw new Exception("❌ Error al registrar asistencia general: " . $stmtInsertRegistro->error);
    }

    $id_Registro = $stmtInsertRegistro->insert_id;
    $stmtInsertRegistro->close();

    /*
    |--------------------------------------------------------------------------
    | INSERTAR DETALLE POR ALUMNO
    | id_Alumno es VARCHAR, por eso se usa "s".
    |--------------------------------------------------------------------------
    */

    $queryAsistencia = "
        INSERT INTO Asistencia 
        (id_Registro, id_Alumno, estado, observaciones) 
        VALUES (?, ?, ?, ?)
    ";

    $stmtAsistencia = $conexion->prepare($queryAsistencia);

    if (!$stmtAsistencia) {
        throw new Exception("❌ Error preparando detalle de asistencia: " . $conexion->error);
    }

    foreach ($asistencias as $asistencia) {

        $id_Alumno = trim((string) ($asistencia['id_Alumno'] ?? ''));
        $estado = trim((string) ($asistencia['estado'] ?? ''));
        $observaciones = isset($asistencia['observaciones'])
            ? trim((string) $asistencia['observaciones'])
            : null;

        if ($id_Alumno === '' || $estado === '') {
            continue;
        }

        if (!in_array($estado, ['Presente', 'Ausente', 'Tarde', 'Justificado'])) {
            continue;
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDAR QUE EL ALUMNO PERTENEZCA AL AULA
        |--------------------------------------------------------------------------
        */

        $queryAlumno = "
            SELECT id_Alumno 
            FROM Alumno 
            WHERE id_Alumno = ? 
              AND id_Aula = ? 
              AND estado = 'activo'
            LIMIT 1
        ";

        $stmtAlumno = $conexion->prepare($queryAlumno);
        $stmtAlumno->bind_param("si", $id_Alumno, $id_Aula);
        $stmtAlumno->execute();
        $resultAlumno = $stmtAlumno->get_result();
        $alumnoValido = $resultAlumno->fetch_assoc();
        $stmtAlumno->close();

        if (!$alumnoValido) {
            continue;
        }

        $stmtAsistencia->bind_param(
            "isss",
            $id_Registro,
            $id_Alumno,
            $estado,
            $observaciones
        );

        if (!$stmtAsistencia->execute()) {
            throw new Exception("❌ Error al registrar asistencia del alumno {$id_Alumno}: " . $stmtAsistencia->error);
        }

        $totalRegistrados++;

        if ($estado === 'Ausente' || $estado === 'Tarde') {
            $totalAusentesTarde++;
        }
    }

    $stmtAsistencia->close();

    if ($totalRegistrados === 0) {
        throw new Exception("⚠️ No se registró ningún alumno válido.");
    }

    $conexion->commit();

} catch (Exception $e) {

    $conexion->rollback();

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/*
|--------------------------------------------------------------------------
| NOTIFICAR POR WHATSAPP DESPUÉS DE GUARDAR LA ASISTENCIA
|--------------------------------------------------------------------------
| Esta función debe estar en:
| /ChatBot/funciones_chatbot.php
|--------------------------------------------------------------------------
*/

$resumenNotificaciones = [
    "total" => 0,
    "enviadas" => 0,
    "fallidas" => 0,
    "omitidas" => 0,
    "error" => null
];

if (function_exists('notificarInasistenciasDeRegistro')) {
    try {
        $resumenNotificaciones = notificarInasistenciasDeRegistro($conexion, $id_Registro);
    } catch (Throwable $e) {
        $resumenNotificaciones["error"] = $e->getMessage();
    }
} else {
    $resumenNotificaciones["error"] = "No existe la función notificarInasistenciasDeRegistro(). Revisa ChatBot/funciones_chatbot.php";
}

/*
|--------------------------------------------------------------------------
| RESPUESTA FINAL
|--------------------------------------------------------------------------
*/

$mensajeFinal = "✅ Asistencia registrada con éxito.";

if ($totalAusentesTarde > 0) {
    $mensajeFinal .= " Se detectaron {$totalAusentesTarde} alumno(s) ausente(s) o tarde.";
}

if (!empty($resumenNotificaciones["error"])) {
    $mensajeFinal .= " Sin embargo, hubo un problema al notificar por WhatsApp.";
}

echo json_encode([
    "success" => true,
    "message" => $mensajeFinal,
    "id_Registro" => $id_Registro,
    "total_registrados" => $totalRegistrados,
    "alumnos_ausentes_tarde" => $totalAusentesTarde,
    "notificaciones" => $resumenNotificaciones
], JSON_UNESCAPED_UNICODE);