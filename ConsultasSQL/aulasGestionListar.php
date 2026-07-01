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

$query = "
    SELECT 
        A.id_Aula,
        A.grado,
        A.capacidad_actual,
        A.capacidad_maxima,
        A.id_Profesor_Tutor,
        A.id_Seccion,
        A.id_Nivel,
        A.estado,

        N.nombre AS nivel,
        S.nombre AS seccion,

        CASE 
            WHEN T.id_Trabajador IS NULL THEN NULL
            ELSE CONCAT(T.nombre, ' ', T.apellido_paterno, ' ', T.apellido_materno)
        END AS profesor,

        CONCAT(A.grado, '° ', N.nombre, ' ', S.nombre) AS aula,

        (
            SELECT COUNT(*) 
            FROM Alumno AL 
            WHERE AL.id_Aula = A.id_Aula 
              AND AL.estado = 'activo'
        ) AS total_estudiantes,

        CASE
            WHEN (
                SELECT COUNT(*) 
                FROM Alumno AL 
                WHERE AL.id_Aula = A.id_Aula 
                  AND AL.estado = 'activo'
            ) = 0 THEN 'SIN ALUMNOS'

            WHEN A.capacidad_maxima <= 0 THEN 'SIN CAPACIDAD'

            WHEN (
                SELECT COUNT(*) 
                FROM Alumno AL 
                WHERE AL.id_Aula = A.id_Aula 
                  AND AL.estado = 'activo'
            ) > A.capacidad_maxima THEN 'EXCESO'

            WHEN (
                SELECT COUNT(*) 
                FROM Alumno AL 
                WHERE AL.id_Aula = A.id_Aula 
                  AND AL.estado = 'activo'
            ) = A.capacidad_maxima THEN 'LLENO'

            WHEN (
                SELECT COUNT(*) 
                FROM Alumno AL 
                WHERE AL.id_Aula = A.id_Aula 
                  AND AL.estado = 'activo'
            ) >= ROUND(A.capacidad_maxima * 0.70) THEN 'REGULAR'

            ELSE 'DISPONIBLE'
        END AS estado_aula_calculado,

        (
            SELECT 
                CASE 
                    WHEN COUNT(ASIS.id_Asistencia) = 0 THEN NULL
                    ELSE ROUND(
                        SUM(CASE WHEN ASIS.estado = 'Presente' THEN 1 ELSE 0 END) / COUNT(ASIS.id_Asistencia) * 100,
                        2
                    )
                END
            FROM Asistencia ASIS
            INNER JOIN Registro_Asistencia RA 
                ON ASIS.id_Registro = RA.id_Registro
            WHERE RA.id_Aula = A.id_Aula
        ) AS asistencia_promedio

    FROM Aula A
    INNER JOIN Nivel N 
        ON A.id_Nivel = N.id_Nivel
    INNER JOIN Seccion S 
        ON A.id_Seccion = S.id_Seccion
    LEFT JOIN Trabajador T 
        ON A.id_Profesor_Tutor = T.id_Trabajador

    ORDER BY 
        N.id_Nivel ASC,
        CAST(A.grado AS UNSIGNED) ASC,
        S.nombre ASC
";

$resultado = $conexion->query($query);

if (!$resultado) {
    http_response_code(500);
    echo json_encode(["error" => "Error en la consulta: " . $conexion->error]);
    exit;
}

$aulas = [];

while ($fila = $resultado->fetch_assoc()) {
    $aulas[] = $fila;
}

echo json_encode($aulas, JSON_UNESCAPED_UNICODE);