<?php
session_start(); header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['usuario']) || (int)($_SESSION['rol'] ?? 0) !== 3) { echo json_encode(["error"=>"No autorizado"]); exit; }
require_once __DIR__ . '/../conexion.php';

$mes  = isset($_GET['mes']) ? (int)$_GET['mes'] : 0;
$anio = isset($_GET['anio']) ? (int)$_GET['anio'] : 0;
$id_trabajador = isset($_GET['id_trabajador']) ? (int)$_GET['id_trabajador'] : 0;

$sql = "
  SELECT p.id_Trabajador, t.nombre, t.apellido_paterno, t.apellido_materno,
         p.fecha, p.tipo, p.minutos, p.comentario, p.creado_en
  FROM Biometrico_Permiso p
  JOIN Trabajador t ON t.id_Trabajador = p.id_Trabajador
  WHERE 1=1
";
$params=[]; $types='';

if ($id_trabajador>0){ $sql.=" AND p.id_Trabajador=?"; $types.='i'; $params[]=$id_trabajador; }
if ($anio>0){ $sql.=" AND YEAR(p.fecha)=?"; $types.='i'; $params[]=$anio; }
if ($mes>0){  $sql.=" AND MONTH(p.fecha)=?"; $types.='i'; $params[]=$mes; }

$sql.=" ORDER BY p.fecha ASC";
$stmt=$conexion->prepare($sql);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute(); $res=$stmt->get_result();

$out=[]; while($r=$res->fetch_assoc()){ $out[]=$r; }
echo json_encode($out);
