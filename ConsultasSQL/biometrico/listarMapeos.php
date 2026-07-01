<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario']) || (int)($_SESSION['rol'] ?? 0) !== 3) {
  echo json_encode(["error"=>"No autorizado"]); exit;
}
require_once __DIR__ . '/../conexion.php';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$solo_activos = isset($_GET['solo_activos']) ? (int)$_GET['solo_activos'] : 0;

$sql = "
  SELECT m.id_huellero, m.id_Trabajador, m.activo, m.creado_en,
         CONCAT(t.nombre,' ',t.apellido_paterno,' ',t.apellido_materno) AS docente
  FROM Biometrico_Mapeo m
  JOIN Trabajador t ON t.id_Trabajador = m.id_Trabajador
  WHERE 1=1
";
$params = []; $types = '';

if ($solo_activos) { $sql .= " AND m.activo=1 "; }
if ($q !== '') {
  $sql .= " AND (t.nombre LIKE CONCAT('%',?,'%') OR t.apellido_paterno LIKE CONCAT('%',?,'%') OR t.apellido_materno LIKE CONCAT('%',?,'%')) ";
  $types .= 'sss'; $params = [$q,$q,$q];
}
$sql .= " ORDER BY t.nombre ASC";

$stmt = $conexion->prepare($sql);
if ($types) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
while ($r = $res->fetch_assoc()) { $rows[] = $r; }
echo json_encode($rows);
