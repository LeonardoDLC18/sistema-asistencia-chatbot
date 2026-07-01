<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['usuario']) || (int)($_SESSION['rol'] ?? 0) !== 3) {
  echo json_encode(["error"=>"No autorizado"]); exit;
}
require_once __DIR__ . '/../conexion.php';

$id_trabajador = isset($_POST['id_trabajador']) ? (int)$_POST['id_trabajador'] : 0;
$tipo          = $_POST['tipo'] ?? '';
$fecha         = $_POST['fecha'] ?? null;      // ✅ SIEMPRE un solo día
$minutos       = isset($_POST['minutos']) ? (int)$_POST['minutos'] : null;
$comentario    = isset($_POST['comentario']) ? substr(trim($_POST['comentario']), 0, 255) : null;

// Validaciones básicas
if ($id_trabajador <= 0 || !in_array($tipo, ['LICENCIA_DIA', 'MINUTOS'], true)) {
  echo json_encode(["error"=>"Parámetros inválidos"]); exit;
}
if (!$fecha || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
  echo json_encode(["error"=>"Fecha inválida (use YYYY-MM-DD)"]); exit;
}
if ($tipo === 'MINUTOS') {
  if ($minutos === null || $minutos < 0 || $minutos > 59) {
    echo json_encode(["error"=>"Minutos 0–59 requerido"]); exit;
  }
} else {
  // LICENCIA_DIA no usa minutos
  $minutos = null;
}

// Validar docente activo
$stmt = $conexion->prepare("SELECT 1 FROM Trabajador WHERE id_Trabajador=? AND estado='activo' AND id_Rol=1");
$stmt->bind_param("i", $id_trabajador);
$stmt->execute(); $stmt->store_result();
if ($stmt->num_rows === 0) { echo json_encode(["error"=>"Docente no encontrado o inactivo"]); exit; }
$stmt->close();

// Upsert único por (id_trabajador, fecha)
$stmt = $conexion->prepare("
  INSERT INTO Biometrico_Permiso (id_Trabajador, fecha, tipo, minutos, comentario)
  VALUES (?,?,?,?,?)
  ON DUPLICATE KEY UPDATE tipo=VALUES(tipo), minutos=VALUES(minutos), comentario=VALUES(comentario)
");
$stmt->bind_param("issis", $id_trabajador, $fecha, $tipo, $minutos, $comentario);
if (!$stmt->execute()) {
  echo json_encode(["error"=>"Error SQL: ".$conexion->error]); exit;
}

echo json_encode(["ok"=>true, "mensaje"=>"Permiso guardado"]);
