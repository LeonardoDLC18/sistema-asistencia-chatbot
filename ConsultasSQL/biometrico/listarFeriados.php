<?php
session_start(); header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['usuario']) || (int)($_SESSION['rol'] ?? 0) !== 3) { echo json_encode(["error"=>"No autorizado"]); exit; }
require_once __DIR__ . '/../conexion.php';

$anio = isset($_GET['anio']) ? (int)$_GET['anio'] : 0;
$mes  = isset($_GET['mes']) ? (int)$_GET['mes'] : 0;

$sql = "SELECT id_Feriado, fecha, descripcion FROM Biometrico_Feriado WHERE 1=1";
$params=[]; $types='';
if ($anio>0 && $mes>0) {
  $sql .= " AND YEAR(fecha)=? AND MONTH(fecha)=?";
  $types='ii'; $params=[$anio,$mes];
} elseif ($anio>0) {
  $sql .= " AND YEAR(fecha)=?"; $types='i'; $params=[$anio];
}
$sql .= " ORDER BY fecha ASC";
$stmt = $conexion->prepare($sql);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute(); $res=$stmt->get_result();

$out=[]; while($r=$res->fetch_assoc()){ $out[]=$r; }
echo json_encode($out);
