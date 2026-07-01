<?php
session_start();
require_once __DIR__ . '/conexion.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario']) || !isset($_SESSION['rol'])) {
    http_response_code(403);
    echo json_encode(["success" => false, "error" => "Sesión no válida"]);
    exit;
}

if ((int) $_SESSION['rol'] !== 3) {
    http_response_code(403);
    echo json_encode(["success" => false, "error" => "No autorizado"]);
    exit;
}

$q = trim($_GET['q'] ?? '');
$pagina = isset($_GET['pagina']) ? intval($_GET['pagina']) : 1;
$limite = isset($_GET['limite']) ? intval($_GET['limite']) : 20;

if ($pagina < 1) {
    $pagina = 1;
}

if ($limite < 1 || $limite > 50) {
    $limite = 20;
}

$offset = ($pagina - 1) * $limite;

$where = " WHERE 1 = 1 ";
$params = [];
$types = "";

if ($q !== '') {
    $like = "%" . $q . "%";

    $where .= "
        AND (
            A.id_Alumno LIKE ?
            OR A.dni LIKE ?
            OR A.codigo_estudiante LIKE ?
            OR CONCAT(A.nombre1, ' ', IFNULL(A.nombre2, ''), ' ', A.apellido_paterno, ' ', A.apellido_materno) LIKE ?
            OR CONCAT(AU.grado, '° ', N.nombre, ' ', S.nombre) LIKE ?
            OR AP.nombres LIKE ?
            OR AP.apellido_paterno LIKE ?
            OR AP.apellido_materno LIKE ?
            OR AP.telefono_whatsapp_normalizado LIKE ?
        )
    ";

    $types .= "sssssssss";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$fromJoin = "
    FROM Alumno A
    LEFT JOIN Aula AU ON A.id_Aula = AU.id_Aula
    LEFT JOIN Nivel N ON AU.id_Nivel = N.id_Nivel
    LEFT JOIN Seccion S ON AU.id_Seccion = S.id_Seccion

    LEFT JOIN Alumno_Apoderado AA 
        ON A.id_Alumno = AA.id_Alumno 
       AND AA.responsable_principal = 1
       AND AA.estado = 'activo'

    LEFT JOIN Apoderado AP 
        ON AA.id_Apoderado = AP.id_Apoderado
";

function bindParams($stmt, $types, $params)
{
    if ($types === '' || empty($params)) {
        return;
    }

    $refs = [];
    $refs[] = $types;

    foreach ($params as $key => $value) {
        $refs[] = &$params[$key];
    }

    call_user_func_array([$stmt, 'bind_param'], $refs);
}

/*
|--------------------------------------------------------------------------
| TOTAL DE REGISTROS
|--------------------------------------------------------------------------
*/

$queryTotal = "
    SELECT COUNT(DISTINCT A.id_Alumno) AS total
    $fromJoin
    $where
";

$stmtTotal = $conexion->prepare($queryTotal);

if (!$stmtTotal) {
    http_response_code(500);
    echo json_encode(["success" => false, "error" => "Error preparando total: " . $conexion->error]);
    exit;
}

bindParams($stmtTotal, $types, $params);
$stmtTotal->execute();
$resultTotal = $stmtTotal->get_result();
$totalFila = $resultTotal->fetch_assoc();
$total = intval($totalFila['total'] ?? 0);
$stmtTotal->close();

$totalPaginas = $total > 0 ? ceil($total / $limite) : 1;

if ($pagina > $totalPaginas) {
    $pagina = $totalPaginas;
    $offset = ($pagina - 1) * $limite;
}

/*
|--------------------------------------------------------------------------
| LISTADO PAGINADO
|--------------------------------------------------------------------------
*/

$query = "
    SELECT DISTINCT
        A.id_Alumno,
        A.dni,
        A.codigo_estudiante,
        A.nombre1,
        A.nombre2,
        A.apellido_paterno,
        A.apellido_materno,
        A.genero,
        A.fecha_nacimiento,
        A.id_Aula,
        A.lugar_nacimiento,
        A.numero_hermanos,
        A.direccion,
        A.personas_vive,
        A.estado,

        CONCAT(A.nombre1, ' ', IFNULL(A.nombre2, ''), ' ', A.apellido_paterno, ' ', A.apellido_materno) AS nombre_completo,

        CONCAT(AU.grado, '° ', N.nombre, ' ', S.nombre) AS aula,
        N.nombre AS nivel,

        AP.id_Apoderado AS id_Apoderado_Principal,
        AA.parentesco AS parentesco_principal,

        CASE 
            WHEN AP.id_Apoderado IS NULL THEN NULL
            ELSE CONCAT(AP.nombres, ' ', IFNULL(AP.apellido_paterno, ''), ' ', IFNULL(AP.apellido_materno, ''), ' - ', AP.telefono_whatsapp_normalizado)
        END AS apoderado_principal,

        (
            SELECT 
                CASE 
                    WHEN COUNT(ASI.id_Asistencia) = 0 THEN 0
                    ELSE ROUND(
                        SUM(CASE WHEN ASI.estado = 'Presente' THEN 1 ELSE 0 END) / COUNT(ASI.id_Asistencia) * 100,
                        2
                    )
                END
            FROM Asistencia ASI
            INNER JOIN Registro_Asistencia RA ON ASI.id_Registro = RA.id_Registro
            WHERE ASI.id_Alumno = A.id_Alumno
        ) AS asistencia_promedio

    $fromJoin
    $where

    ORDER BY A.apellido_paterno ASC, A.apellido_materno ASC, A.nombre1 ASC
    LIMIT ? OFFSET ?
";

$stmt = $conexion->prepare($query);

if (!$stmt) {
    http_response_code(500);
    echo json_encode(["success" => false, "error" => "Error preparando consulta: " . $conexion->error]);
    exit;
}

$paramsListado = $params;
$paramsListado[] = $limite;
$paramsListado[] = $offset;

$typesListado = $types . "ii";

bindParams($stmt, $typesListado, $paramsListado);
$stmt->execute();

$resultado = $stmt->get_result();

$alumnos = [];

while ($fila = $resultado->fetch_assoc()) {
    $alumnos[] = $fila;
}

$stmt->close();

echo json_encode([
    "success" => true,
    "pagina" => $pagina,
    "limite" => $limite,
    "total" => $total,
    "total_paginas" => $totalPaginas,
    "data" => $alumnos
], JSON_UNESCAPED_UNICODE);