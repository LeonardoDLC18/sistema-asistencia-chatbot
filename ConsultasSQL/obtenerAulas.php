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

// ✅ Consulta corregida para evitar duplicación del nivel en la salida
$query = "
    SELECT 
        A.id_Aula,
        CONCAT(A.grado, '° ', S.nombre) AS aula, -- 🔥 Se eliminó la repetición del nivel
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
        ) AS asistencia_promedio
    FROM Aula A
    INNER JOIN Seccion S ON A.id_Seccion = S.id_Seccion
    INNER JOIN Nivel N ON A.id_Nivel = N.id_Nivel
    LEFT JOIN Trabajador T ON A.id_Profesor_Tutor = T.id_Trabajador AND T.id_Rol = 1 -- Solo profesores
    WHERE A.estado = 'activo'
    ORDER BY 
        FIELD(N.nombre, 'INICIAL', 'PRIMARIA', 'SECUNDARIA'), -- 🔥 Ordena los niveles correctamente
        CAST(A.grado AS UNSIGNED), -- 🔥 Ordena los grados de menor a mayor
        S.nombre";  // 🔥 Ordena las secciones alfabéticamente

$resultado = $conexion->query($query);
$aulas = [];

if ($resultado->num_rows > 0) {
    while ($fila = $resultado->fetch_assoc()) {
        $fila['asistencia_promedio'] = $fila['asistencia_promedio'] ?? 0; // Si no hay registros, poner 0%
        $aulas[] = $fila;
    }
}

// ✅ Retornar los datos en formato JSON
echo json_encode($aulas);
?>
