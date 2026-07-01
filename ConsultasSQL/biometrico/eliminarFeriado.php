<?php
session_start(); header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['usuario']) || (int)($_SESSION['rol'] ?? 0) !== 3) { echo json_encode(["error"=>"No autorizado"]); exit; }
require_once __DIR__ . '/../conexion.php';

$id = isset($_POST['id_feriado']) ? (int)$_POST['id_feriado'] : 0;
$fecha = $_POST['fecha'] ?? null;
$deleted = 0;

if ($id > 0) {
  $stmt = $conexion->prepare("DELETE FROM Biometrico_Feriado WHERE id_Feriado=?");
  $stmt->bind_param("i", $id);
  $stmt->execute(); $deleted = $stmt->affected_rows;
} elseif ($fecha) {
  $stmt = $conexion->prepare("DELETE FROM Biometrico_Feriado WHERE fecha=?");
  $stmt->bind_param("s", $fecha);
  $stmt->execute(); $deleted = $stmt->affected_rows;
} else {
  echo json_encode(["error"=>"Enviar id_feriado o fecha"]); exit;
}
echo json_encode(["ok"=>true,"eliminados"=>$deleted]);
