<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario']) || (int)($_SESSION['rol'] ?? 0) !== 3) {
  echo json_encode(["error"=>"No autorizado"]); exit;
}

require_once __DIR__ . '/../conexion.php';

$id_huellero   = isset($_POST['id_huellero']) ? (int)$_POST['id_huellero'] : 0;
$id_trabajador = isset($_POST['id_trabajador']) ? (int)$_POST['id_trabajador'] : 0;
$activo        = isset($_POST['activo']) ? (int)!!$_POST['activo'] : 1;

if ($id_huellero <= 0 || $id_trabajador <= 0) {
  echo json_encode(["error"=>"Parámetros inválidos"]); exit;
}

// validar que el trabajador exista y sea docente activo (id_Rol = 1)
$stmt = $conexion->prepare("SELECT 1 FROM Trabajador WHERE id_Trabajador=? AND estado='activo' AND id_Rol=1");
$stmt->bind_param("i", $id_trabajador);
$stmt->execute(); $stmt->store_result();
if ($stmt->num_rows === 0) { echo json_encode(["error"=>"Docente no encontrado o inactivo"]); exit; }
$stmt->close();

// upsert mapeo (UNIQUE id_huellero)
$stmt = $conexion->prepare("
  INSERT INTO Biometrico_Mapeo (id_huellero, id_Trabajador, activo)
  VALUES (?, ?, ?)
  ON DUPLICATE KEY UPDATE id_Trabajador=VALUES(id_Trabajador), activo=VALUES(activo)
");
$stmt->bind_param("iii", $id_huellero, $id_trabajador, $activo);
if (!$stmt->execute()) { echo json_encode(["error"=>"Error SQL: ".$conexion->error]); exit; }

echo json_encode(["ok"=>true, "mensaje"=>"Mapeo registrado"]);
