<?php
session_start();
require '../ConsultasSQL/conexion.php';

// 📌 Verificar si la sesión está activa
if (!isset($_SESSION['usuario'])) {
    header("Location: ../Autenticacion/error403.php");
    exit();
}

// Configurar cabecera JSON
header('Content-Type: application/json');

// ✅ Verificar conexión a la base de datos
if (!$conexion) {
    echo json_encode(["error" => "❌ Error de conexión: " . mysqli_connect_error()]);
    exit;
}

// 🔥 Inicializar respuesta JSON
$response = [
    "asistencia_general" => 0,
    "mayor_asistencia" => ["aula" => "N/A", "asistencia" => 0],
    "menor_asistencia" => ["aula" => "N/A", "asistencia" => 0],
    "estadisticas" => [],
    "registros" => []
];

// ✅ Obtener asistencia general (evita división por 0)
$queryAsistencia = "
    SELECT COALESCE(ROUND(AVG(
        (SELECT COUNT(*) FROM Asistencia WHERE id_Registro = RA.id_Registro AND estado = 'Presente') 
        / NULLIF((SELECT COUNT(*) FROM Alumno A2 WHERE A2.id_Aula = RA.id_Aula), 0) * 100
    ), 2), 0) AS asistencia_general
    FROM Registro_Asistencia RA";

$resultAsistencia = $conexion->query($queryAsistencia);
$response["asistencia_general"] = $resultAsistencia ? $resultAsistencia->fetch_assoc()['asistencia_general'] ?? 0 : 0;

// ✅ Obtener aula con mayor asistencia
$queryMayorAsistencia = "
    SELECT A.id_Aula, 
        CONCAT(A.grado, '° ', S.nombre, ' - ', N.nombre) AS aula,
        COALESCE(ROUND(AVG(
            (SELECT COUNT(*) FROM Asistencia WHERE id_Registro = RA.id_Registro AND estado = 'Presente') 
            / NULLIF((SELECT COUNT(*) FROM Alumno WHERE id_Aula = A.id_Aula), 0) * 100
        ), 2), 0) AS asistencia
    FROM Registro_Asistencia RA
    INNER JOIN Aula A ON RA.id_Aula = A.id_Aula
    INNER JOIN Seccion S ON A.id_Seccion = S.id_Seccion
    INNER JOIN Nivel N ON A.id_Nivel = N.id_Nivel  
    GROUP BY A.id_Aula
    ORDER BY asistencia DESC LIMIT 1";

$resultMayorAsistencia = $conexion->query($queryMayorAsistencia);
$response["mayor_asistencia"] = $resultMayorAsistencia->fetch_assoc() ?? ["aula" => "N/A", "asistencia" => 0];

// ✅ Obtener aula con menor asistencia
$queryMenorAsistencia = str_replace("ORDER BY asistencia DESC LIMIT 1", "ORDER BY asistencia ASC LIMIT 1", $queryMayorAsistencia);
$resultMenorAsistencia = $conexion->query($queryMenorAsistencia);
$response["menor_asistencia"] = $resultMenorAsistencia->fetch_assoc() ?? ["aula" => "N/A", "asistencia" => 0];

// ✅ Obtener estadísticas por grado/sección
$queryEstadisticas = "
    SELECT CONCAT(A.grado, '° ', S.nombre) AS grado,
        COALESCE(ROUND(AVG(
            (SELECT COUNT(*) FROM Asistencia WHERE id_Registro = RA.id_Registro AND estado = 'Presente') 
            / NULLIF((SELECT COUNT(*) FROM Alumno WHERE id_Aula = A.id_Aula), 0) * 100
        ), 2), 0) AS asistencia
    FROM Registro_Asistencia RA
    INNER JOIN Aula A ON RA.id_Aula = A.id_Aula
    INNER JOIN Seccion S ON A.id_Seccion = S.id_Seccion
    GROUP BY A.grado, S.nombre
    ORDER BY A.id_Nivel ASC, A.grado ASC";

$resultEstadisticas = $conexion->query($queryEstadisticas);
$response["estadisticas"] = $resultEstadisticas ? $resultEstadisticas->fetch_all(MYSQLI_ASSOC) : [];

// ✅ Obtener registros recientes
$queryRegistros = "
    SELECT CONCAT(A.grado, '° ', S.nombre, ' - ', N.nombre) AS aula,
        COALESCE(ROUND(
            (SELECT COUNT(*) FROM Asistencia WHERE id_Registro = RA.id_Registro AND estado = 'Presente') 
            / NULLIF((SELECT COUNT(*) FROM Alumno WHERE id_Aula = A.id_Aula), 0) * 100, 2), 0) AS asistencia,
        IFNULL(CONCAT(T.nombre, ' ', T.apellido_paterno), 'Sin asignar') AS profesor,
        TIME_FORMAT(RA.hora, '%h:%i %p') AS hora
    FROM Registro_Asistencia RA
    INNER JOIN Aula A ON RA.id_Aula = A.id_Aula
    INNER JOIN Seccion S ON A.id_Seccion = S.id_Seccion
    INNER JOIN Nivel N ON A.id_Nivel = N.id_Nivel  
    LEFT JOIN Trabajador T ON RA.id_Profesor = T.id_Trabajador AND T.id_Rol = 1 -- Solo profesores
    WHERE RA.fecha = CURDATE()  -- Solo registros de hoy
    GROUP BY RA.id_Registro, A.grado, S.nombre, N.nombre, T.nombre, T.apellido_paterno, RA.hora
    ORDER BY RA.fecha DESC, RA.hora DESC";

$resultRegistros = $conexion->query($queryRegistros);
$response["registros"] = $resultRegistros ? $resultRegistros->fetch_all(MYSQLI_ASSOC) : [];

// ✅ **Enviar respuesta JSON final**
echo json_encode($response);
?>
