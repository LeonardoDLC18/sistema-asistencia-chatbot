
<?php
session_start(); header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['usuario']) || (int)($_SESSION['rol'] ?? 0) !== 3) { echo json_encode(["error"=>"No autorizado"]); exit; }
require_once __DIR__ . '/../conexion.php';

$fecha = $_POST['fecha'] ?? null;
$desde = $_POST['desde'] ?? null;
$hasta = $_POST['hasta'] ?? null;
$descripcion = isset($_POST['descripcion']) ? substr(trim($_POST['descripcion']),0,100) : null;

if (!$fecha && !($desde && $hasta)) { echo json_encode(["error"=>"Debe enviar fecha o rango (desde/hasta)"]); exit; }

$insertados = 0;
if ($fecha) {
  $stmt = $conexion->prepare("INSERT IGNORE INTO Biometrico_Feriado (fecha, descripcion) VALUES (?, ?)");
  $stmt->bind_param("ss", $fecha, $descripcion);
  if ($stmt->execute()) $insertados += $stmt->affected_rows;
  $stmt->close();
} else {
  $d1 = new DateTime($desde); $d2 = new DateTime($hasta);
  if ($d2 < $d1) { echo json_encode(["error"=>"Rango inválido"]); exit; }
  for ($d=$d1; $d <= $d2; $d->modify('+1 day')) {
    $f = $d->format('Y-m-d');
    $stmt = $conexion->prepare("INSERT IGNORE INTO Biometrico_Feriado (fecha, descripcion) VALUES (?, ?)");
    $stmt->bind_param("ss", $f, $descripcion);
    if ($stmt->execute()) $insertados += $stmt->affected_rows;
    $stmt->close();
  }
}
echo json_encode(["ok"=>true, "insertados"=>$insertados]);
