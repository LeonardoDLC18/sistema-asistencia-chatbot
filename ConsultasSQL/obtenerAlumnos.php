<?php
session_start();
require "../ConsultasSQL/conexion.php";

// 📌 Verificar si la sesión está activa
if (!isset($_SESSION['usuario'])) {
    header("Location: ../Autenticacion/error403.php");
    exit();
}

// Configurar cabecera para devolver JSON
header('Content-Type: application/json');

// Validar que se reciba un ID de aula válido
if (!isset($_GET['id_Aula']) || !is_numeric($_GET['id_Aula'])) {
    echo json_encode(["error" => "ID de aula no válido"]);
    exit;
}

$id_Aula = intval($_GET['id_Aula']);

// ✅ Consulta para obtener alumnos y calcular su porcentaje de asistencia
$query = "
    SELECT 
        A.id_Alumno,
        CONCAT(A.nombre1, ' ', COALESCE(A.nombre2, ''), ' ', A.apellido_paterno, ' ', A.apellido_materno) AS nombre_completo,
        (
            SELECT 
                CASE 
                    WHEN COUNT(*) = 0 THEN 0  -- Si no hay registros de asistencia, devolver 0%
                    ELSE ROUND((SUM(CASE WHEN Asis.estado = 'Presente' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) 
                END
            FROM Asistencia Asis
            INNER JOIN Registro_Asistencia RA ON Asis.id_Registro = RA.id_Registro
            WHERE RA.id_Aula = A.id_Aula AND Asis.id_Alumno = A.id_Alumno
        ) AS asistencia
    FROM Alumno A
    WHERE A.id_Aula = ? AND A.estado = 'activo' ORDER BY nombre_completo ASC";

$stmt = $conexion->prepare($query);
$stmt->bind_param("i", $id_Aula);
$stmt->execute();
$resultado = $stmt->get_result();

$alumnos = [];
while ($fila = $resultado->fetch_assoc()) {
    $fila['asistencia'] = $fila['asistencia'] ?? 0; // Si no hay registros, poner 0%
    $alumnos[] = $fila;
}

// ✅ Retornar los datos en formato JSON
echo json_encode($alumnos);
?>
