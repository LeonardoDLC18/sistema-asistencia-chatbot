<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['usuario']) || (int)($_SESSION['rol'] ?? 0) !== 3) {
  echo json_encode(["error"=>"No autorizado"]); exit;
}
require_once __DIR__ . '/../conexion.php';
date_default_timezone_set('America/Lima');

$fecha = isset($_GET['fecha']) ? $_GET['fecha'] : date('Y-m-d');
if (!$fecha || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
  echo json_encode(["error"=>"Fecha inválida"]); exit;
}

// Feriado?
$feriado = false;
$stmt = $conexion->prepare("SELECT 1 FROM Biometrico_Feriado WHERE fecha=? LIMIT 1");
$stmt->bind_param("s", $fecha);
$stmt->execute();
$res = $stmt->get_result();
if ($res->fetch_row()) $feriado = true;
$stmt->close();

// L/D?
$dow = (int)date('N', strtotime($fecha)); // 1..7
$nl = ($dow >= 6); // sab/dom
$dowTxt = ['','Lun','Mar','Mié','Jue','Vie','Sáb','Dom'][$dow];

// Docentes activos
$docentes = [];
$q = "SELECT id_Trabajador, CONCAT(nombre,' ',apellido_paterno,' ',apellido_materno) AS nombre
      FROM Trabajador
      WHERE estado='activo' AND id_Rol=1
      ORDER BY nombre ASC";
$rs = $conexion->query($q);
while ($r = $rs->fetch_assoc()) $docentes[] = $r;

// Base del día (todas)
$base = [];
$stmt = $conexion->prepare("
  SELECT id_Trabajador, ingreso_base, salida_base, min_tarde_base, estado_base, descuento_base
  FROM Biometrico_Resumen_Diario
  WHERE fecha=?
");
$stmt->bind_param("s", $fecha);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
  $base[(int)$r['id_Trabajador']] = $r;
}
$stmt->close();

// Permisos del día (todas)
$perm = [];
$stmt = $conexion->prepare("
  SELECT id_Trabajador, tipo, minutos, comentario
  FROM Biometrico_Permiso
  WHERE fecha=?
");
$stmt->bind_param("s", $fecha);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
  $perm[(int)$r['id_Trabajador']] = $r;
}
$stmt->close();

// Construir respuesta
$lista = [];
$totP=0; $totT=0; $totF=0; $totLIC=0; $totFER=0; $totNL=0; $monto=0.0;

foreach ($docentes as $doc) {
  $id = (int)$doc['id_Trabajador'];

  $ing=null; $sal=null; $estado_base=null; $min_base=0; $desc_base=0.0;

  if (!$nl) {
    if (isset($base[$id])) {
      $ing = $base[$id]['ingreso_base'];
      $sal = $base[$id]['salida_base'];
      $estado_base = $base[$id]['estado_base']; // P/T/F
      $min_base = (int)$base[$id]['min_tarde_base'];
      $desc_base = (float)$base[$id]['descuento_base'];
    } else {
      $estado_base = 'F'; $min_base=0; $desc_base=50.0;
    }
  }

  // estado final aplicando feriado/licencias/minutos
  $permiso = $perm[$id] ?? null;
  $estado_final = $estado_base;
  $min_final = $min_base;
  $desc_final = $desc_base;

  if ($nl) {
    $estado_final = 'NL'; $min_final=0; $desc_final=0.0; $totNL++;
  } elseif ($feriado) {
    $estado_final = 'FER'; $min_final=0; $desc_final=0.0; $totFER++;
  } elseif ($permiso) {
    if ($permiso['tipo'] === 'LICENCIA_DIA') {
      $estado_final = 'LIC'; $min_final=0; $desc_final=0.0; $totLIC++;
    } elseif ($permiso['tipo'] === 'MINUTOS') {
      $min_final = max(0, $min_base - (int)$permiso['minutos']);
      // Si la base fue F, sigue F
      $desc_final = ($estado_base === 'F') ? 50.0 : (float)$min_final;
      if ($estado_base === 'F') { $totF++; } // falta se mantiene
      else {
        if ($estado_base === 'P') $totP++;
        else $totT++; // base T (aunque min_final pueda quedar 0)
      }
    }
  } else {
    // sin permiso ni feriado
    if ($estado_base === 'F') { $totF++; }
    elseif ($estado_base === 'P') { $totP++; }
    elseif ($estado_base === 'T') { $totT++; }
  }

  if (!$nl && !$feriado) {
    $monto += ($estado_final === 'F') ? 50.0 : (float)$min_final;
  }

  $lista[] = [
    "docente" => ["id"=>$id, "nombre"=>$doc['nombre']],
    "ingreso" => $ing,
    "salida"  => $sal,
    "estado_base"    => $estado_base,
    "min_tarde_base" => $min_base,
    "permiso"        => $permiso ? [
      "tipo"=>$permiso['tipo'],
      "minutos"=> isset($permiso['minutos'])?(int)$permiso['minutos']:0,
      "comentario"=> $permiso['comentario'] ?? null
    ] : null,
    "estado_final"   => $estado_final,
    "min_final"      => $min_final,
    "descuento_final"=> ($estado_final === 'F' ? 50.0 : (float)$min_final)
  ];
}

echo json_encode([
  "fecha"   => $fecha,
  "dow"     => $dowTxt,
  "feriado" => $feriado ? 1 : 0,
  "nl"      => $nl ? 1 : 0,
  "totales" => [
    "P"=>$totP, "T"=>$totT, "F"=>$totF, "LIC"=>$totLIC, "FER"=>$totFER, "NL"=>$totNL,
    "monto" => $monto
  ],
  "lista"   => $lista
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
