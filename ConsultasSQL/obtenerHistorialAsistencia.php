<?php
session_start();
require '../ConsultasSQL/conexion.php';

// 📌 Verificar si la sesión está activa
if (!isset($_SESSION['usuario'])) {
    header("Location: ../Autenticacion/error403.php");
    exit();
}

// 📌 Configurar cabecera JSON
header('Content-Type: application/json');

// 📌 Verificar conexión a la base de datos
if (!$conexion) {
    echo json_encode(["error" => "❌S Error de conexión: " . mysqli_connect_error()]);
    exit();
}

// 📌 Validar `id_Aula`
if (!isset($_GET['id_Aula']) || !filter_var($_GET['id_Aula'], FILTER_VALIDATE_INT)) {
    echo json_encode(["error" => "⚠️ ID de aula no válido."]);
    exit();
}

$id_Aula = intval($_GET['id_Aula']);

// 📌 Preparar consulta SQL con verificación
$query = "
    SELECT 
        RA.id_Registro,
        DATE_FORMAT(RA.fecha, '%d/%m/%Y') AS fecha,
        TIME_FORMAT(RA.hora, '%h:%i %p') AS hora,
        (SELECT COUNT(*) FROM Asistencia WHERE id_Registro = RA.id_Registro AND estado = 'Presente') AS presentes,
        (SELECT COUNT(*) FROM Asistencia WHERE id_Registro = RA.id_Registro AND estado = 'Ausente') AS ausentes,
        ROUND(
            (SELECT COUNT(*) FROM Asistencia WHERE id_Registro = RA.id_Registro AND estado = 'Presente') / 
            NULLIF((SELECT COUNT(*) FROM Alumno WHERE id_Aula = RA.id_Aula), 0) * 100, 2
        ) AS asistencia_porcentaje,
        IFNULL(CONCAT(T.nombre, ' ', T.apellido_paterno), 'Sin asignar') AS profesor
    FROM Registro_Asistencia RA
    INNER JOIN Aula A ON RA.id_Aula = A.id_Aula
    LEFT JOIN Trabajador T ON RA.id_Profesor = T.id_Trabajador
    WHERE RA.id_Aula = ?
    ORDER BY RA.fecha DESC, RA.hora DESC";

$stmt = $conexion->prepare($query);
if (!$stmt) {
    echo json_encode(["error" => "❌ Error en la consulta: " . $conexion->error]);
    exit();
}

$stmt->bind_param("i", $id_Aula);
$stmt->execute();
$resultado = $stmt->get_result();

// 📌 Verificar si hay registros
if ($resultado->num_rows === 0) {
    echo json_encode(["error" => "⚠️ No hay registros de asistencia para esta aula."]);
    exit();
}

// 📌 Procesar resultados
$historial = [];
while ($fila = $resultado->fetch_assoc()) {
    $fila['asistencia_porcentaje'] = $fila['asistencia_porcentaje'] ?? 0; // Si no hay registros, poner 0%
    $historial[] = $fila;
}

// 📌 Enviar respuesta JSON
echo json_encode($historial);
?>
