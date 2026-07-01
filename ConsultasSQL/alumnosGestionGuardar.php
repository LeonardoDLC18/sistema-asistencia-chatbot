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

$id_Alumno = trim($data['id_Alumno'] ?? '');

$dni = trim($data['dni'] ?? '');
$id_Aula = intval($data['id_Aula'] ?? 0);

$nombre1 = trim($data['nombre1'] ?? '');
$nombre2 = trim($data['nombre2'] ?? '');
$apellido_paterno = trim($data['apellido_paterno'] ?? '');
$apellido_materno = trim($data['apellido_materno'] ?? '');
$genero = trim($data['genero'] ?? '');
$fecha_nacimiento = trim($data['fecha_nacimiento'] ?? '');

$id_Apoderado = isset($data['id_Apoderado']) && $data['id_Apoderado'] !== '' ? intval($data['id_Apoderado']) : null;
$parentesco = trim($data['parentesco'] ?? 'apoderado');

if ($id_Aula <= 0 || $nombre1 === '' || $apellido_paterno === '' || $apellido_materno === '' || $genero === '' || $fecha_nacimiento === '') {
    echo json_encode(["success" => false, "message" => "Complete los campos obligatorios."]);
    exit;
}

if (!in_array($genero, ['M', 'F'])) {
    echo json_encode(["success" => false, "message" => "Género inválido."]);
    exit;
}

if (!in_array($parentesco, ['padre', 'madre', 'apoderado', 'abuelo', 'abuela', 'tio', 'tia', 'otro'])) {
    $parentesco = 'apoderado';
}

if ($dni !== '') {
    $queryDni = "
        SELECT id_Alumno 
        FROM Alumno 
        WHERE dni = ? 
          AND id_Alumno <> ?
        LIMIT 1
    ";

    $stmt = $conexion->prepare($queryDni);
    $idComparacion = $id_Alumno !== '' ? $id_Alumno : 'NUEVO';
    $stmt->bind_param("ss", $dni, $idComparacion);
    $stmt->execute();
    $resultadoDni = $stmt->get_result();

    if ($resultadoDni->num_rows > 0) {
        echo json_encode(["success" => false, "message" => "Ya existe un alumno registrado con ese DNI."]);
        exit;
    }

    $stmt->close();
}

$conexion->begin_transaction();

try {

    if ($id_Alumno === '') {
        $id_Alumno = generarIdAlumno($conexion);
        $codigo_estudiante = generarCodigoEstudiante($conexion);

        $query = "
            INSERT INTO Alumno
            (
                id_Alumno,
                dni,
                codigo_estudiante,
                nombre1,
                nombre2,
                apellido_paterno,
                apellido_materno,
                genero,
                fecha_nacimiento,
                id_Aula,
                cantidad_incidencias,
                lugar_nacimiento,
                numero_hermanos,
                direccion,
                personas_vive,
                estado
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, '', NULL, '', '', 'activo')
        ";

        $stmt = $conexion->prepare($query);

        $stmt->bind_param(
            "sssssssssi",
            $id_Alumno,
            $dni,
            $codigo_estudiante,
            $nombre1,
            $nombre2,
            $apellido_paterno,
            $apellido_materno,
            $genero,
            $fecha_nacimiento,
            $id_Aula
        );

        if (!$stmt->execute()) {
            throw new Exception("Error al registrar alumno: " . $stmt->error);
        }

        $stmt->close();

        $mensaje = "✅ Alumno registrado correctamente.";

    } else {

        $query = "
            UPDATE Alumno
            SET
                dni = ?,
                nombre1 = ?,
                nombre2 = ?,
                apellido_paterno = ?,
                apellido_materno = ?,
                genero = ?,
                fecha_nacimiento = ?,
                id_Aula = ?
            WHERE id_Alumno = ?
        ";

        $stmt = $conexion->prepare($query);

        $stmt->bind_param(
            "sssssssis",
            $dni,
            $nombre1,
            $nombre2,
            $apellido_paterno,
            $apellido_materno,
            $genero,
            $fecha_nacimiento,
            $id_Aula,
            $id_Alumno
        );

        if (!$stmt->execute()) {
            throw new Exception("Error al actualizar alumno: " . $stmt->error);
        }

        $stmt->close();

        $mensaje = "✅ Alumno actualizado correctamente.";
    }

    if ($id_Apoderado !== null) {
        $query = "
            UPDATE Alumno_Apoderado
            SET responsable_principal = 0
            WHERE id_Alumno = ?
        ";

        $stmt = $conexion->prepare($query);
        $stmt->bind_param("s", $id_Alumno);
        $stmt->execute();
        $stmt->close();

        $query = "
            INSERT INTO Alumno_Apoderado
            (
                id_Alumno,
                id_Apoderado,
                parentesco,
                responsable_principal,
                responsable_pago,
                recibe_notificaciones,
                estado
            )
            VALUES (?, ?, ?, 1, 0, 1, 'activo')
            ON DUPLICATE KEY UPDATE
                parentesco = VALUES(parentesco),
                responsable_principal = 1,
                recibe_notificaciones = 1,
                estado = 'activo'
        ";

        $stmt = $conexion->prepare($query);
        $stmt->bind_param("sis", $id_Alumno, $id_Apoderado, $parentesco);

        if (!$stmt->execute()) {
            throw new Exception("Error al vincular apoderado: " . $stmt->error);
        }

        $stmt->close();
    }

    actualizarCapacidadAula($conexion, $id_Aula);

    $conexion->commit();

    echo json_encode([
        "success" => true,
        "message" => $mensaje,
        "id_Alumno" => $id_Alumno
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    $conexion->rollback();

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

function generarIdAlumno($conexion)
{
    do {
        $id = 'ALU' . strtoupper(bin2hex(random_bytes(5)));

        $stmt = $conexion->prepare("SELECT id_Alumno FROM Alumno WHERE id_Alumno = ? LIMIT 1");
        $stmt->bind_param("s", $id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $existe = $resultado->num_rows > 0;
        $stmt->close();

    } while ($existe);

    return $id;
}

function generarCodigoEstudiante($conexion)
{
    do {
        $codigo = 'EST' . date('Y') . strtoupper(bin2hex(random_bytes(3)));

        $stmt = $conexion->prepare("SELECT id_Alumno FROM Alumno WHERE codigo_estudiante = ? LIMIT 1");
        $stmt->bind_param("s", $codigo);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $existe = $resultado->num_rows > 0;
        $stmt->close();

    } while ($existe);

    return $codigo;
}

function actualizarCapacidadAula($conexion, $id_Aula)
{
    $query = "
        UPDATE Aula
        SET capacidad_actual = (
            SELECT COUNT(*)
            FROM Alumno
            WHERE id_Aula = ?
              AND estado = 'activo'
        )
        WHERE id_Aula = ?
    ";

    $stmt = $conexion->prepare($query);
    $stmt->bind_param("ii", $id_Aula, $id_Aula);
    $stmt->execute();
    $stmt->close();
}