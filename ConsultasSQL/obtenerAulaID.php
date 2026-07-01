<?php
session_start();
require '../ConsultasSQL/conexion.php';

// 📌 Verificar si la sesión está activa
if (!isset($_SESSION['usuario'])) {
    header("Location: ../Autenticacion/error403.php");
    exit();
}

// Configurar cabecera para devolver JSON
header('Content-Type: application/json');

// ✅ Verificar si se ha recibido un ID de aula válido
if (!isset($_GET['id_Aula']) || !is_numeric($_GET['id_Aula'])) {
    echo json_encode(["error" => "ID de aula no válido"]);
    exit;
}

$id_Aula = intval($_GET['id_Aula']);

// ✅ Consulta para obtener los detalles de un aula específica
$query = "
    SELECT 
        A.id_Aula,
        CONCAT(A.grado, '° ', S.nombre) AS aula,
        N.nombre AS nivel,
        IFNULL(CONCAT(T.nombre, ' ', T.apellido_paterno, ' ', T.apellido_materno), 'Sin asignar') AS profesor,
        (SELECT COUNT(*) FROM Alumno WHERE id_Aula = A.id_Aula AND estado = 'activo') AS total_estudiantes,
        (
            SELECT 
                CASE 
                    WHEN COUNT(*) = 0 THEN 0 -- Evitar división por cero
                    ELSE ROUND((SUM(CASE WHEN Asis.estado = 'Presente' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) 
                END
            FROM Asistencia Asis
            INNER JOIN Registro_Asistencia RA ON Asis.id_Registro = RA.id_Registro
            WHERE RA.id_Aula = A.id_Aula 
            AND RA.fecha = (SELECT MAX(fecha) FROM Registro_Asistencia WHERE id_Aula = A.id_Aula)
        ) AS asistencia_promedio,
        (SELECT MAX(fecha) FROM Registro_Asistencia WHERE id_Aula = A.id_Aula) AS ultima_actualizacion
    FROM Aula A
    INNER JOIN Seccion S ON A.id_Seccion = S.id_Seccion
    INNER JOIN Nivel N ON A.id_Nivel = N.id_Nivel
    LEFT JOIN Trabajador T ON A.id_Profesor_Tutor = T.id_Trabajador AND T.id_Rol = 1 -- Solo profesores
    WHERE A.id_Aula = ?";

$stmt = $conexion->prepare($query);
$stmt->bind_param("i", $id_Aula);
$stmt->execute();
$resultado = $stmt->get_result();
$datosAula = $resultado->fetch_assoc();

// Si no se encuentra el aula, enviar error
if (!$datosAula) {
    echo json_encode(["error" => "No se encontró el aula"]);
    exit;
}

// Si no hay registros de asistencia, establecer valores predeterminados
$datosAula['asistencia_promedio'] = $datosAula['asistencia_promedio'] ?? 0;
$datosAula['ultima_actualizacion'] = $datosAula['ultima_actualizacion'] ?? "Sin registros";

// ✅ Retornar los datos en formato JSON
echo json_encode($datosAula);
?>
