<?php
session_start();
require '../ConsultasSQL/conexion.php';

// 📌 Verificar si la sesión está activa
if (!isset($_SESSION['usuario'])) {
    header("Location: ../Autenticacion/error403.php");
    exit();
}

// Verificar si se ha recibido un ID de registro válido
if (!isset($_GET['id_Registro']) || !is_numeric($_GET['id_Registro'])) {
    echo json_encode(["error" => "ID de registro no válido"]);
    exit;
}

$id_Registro = intval($_GET['id_Registro']);

// Consulta para obtener los detalles de la asistencia
$query = "
    SELECT 
        A.nombre1, A.apellido_paterno, A.apellido_materno, 
        Asis.estado, COALESCE(Asis.observaciones, '-') AS observaciones,
        IFNULL(CONCAT(T.nombre, ' ', T.apellido_paterno), 'Sin asignar') AS profesor, 
        RA.fecha
    FROM Asistencia Asis
    INNER JOIN Alumno A ON Asis.id_Alumno = A.id_Alumno
    INNER JOIN Registro_Asistencia RA ON Asis.id_Registro = RA.id_Registro
    LEFT JOIN Trabajador T ON RA.id_Profesor = T.id_Trabajador
    WHERE Asis.id_Registro = ? ORDER BY A.nombre1 ASC, A.apellido_paterno ASC";

$stmt = $conexion->prepare($query);
$stmt->bind_param("i", $id_Registro);
$stmt->execute();
$resultado = $stmt->get_result();

$asistencias = [];
$profesor = "Sin asignar";
$fecha = "";

while ($fila = $resultado->fetch_assoc()) {
    $profesor = $fila['profesor'];
    $fecha = date("d/m/Y", strtotime($fila['fecha']));
    $asistencias[] = [
        "alumno" => $fila['nombre1'] . " " . $fila['apellido_paterno'] . " " . $fila['apellido_materno'],
        "estado" => $fila['estado'],
        "observaciones" => $fila['observaciones']
    ];
}

// Retornar datos en JSON
echo json_encode([
    "fecha" => $fecha ?: "Sin registros",
    "profesor" => $profesor,
    "asistencias" => $asistencias
]);
?>
