<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['usuario']) || (int)($_SESSION['rol'] ?? 0) !== 3) {
  echo json_encode(["error" => "No autorizado"], JSON_UNESCAPED_UNICODE); exit;
}
require_once __DIR__ . '/../conexion.php';
date_default_timezone_set('America/Lima'); // GMT-5

// ---- Parámetros ----
$mes  = isset($_GET['mes']) ? (int)$_GET['mes'] : (int)date('n');
$anio = isset($_GET['anio']) ? (int)$_GET['anio'] : (int)date('Y');
$id_trabajador = isset($_GET['id_trabajador']) ? (int)$_GET['id_trabajador'] : 0;

// ---- Periodo ----
$desde = sprintf('%04d-%02d-01', $anio, $mes);
$ultimoDiaMes = (int)date('t', strtotime($desde));
$esMesActual  = ($mes==(int)date('n') && $anio==(int)date('Y'));
$hasta = $esMesActual ? date('Y-m-d') : sprintf('%04d-%02d-%02d', $anio, $mes, $ultimoDiaMes);

// ---- Feriados del periodo ----
$fer = [];
$stmt = $conexion->prepare("SELECT fecha FROM Biometrico_Feriado WHERE fecha BETWEEN ? AND ?");
$stmt->bind_param("ss", $desde, $hasta);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) { $fer[$r['fecha']] = true; }
$stmt->close();

// ---- Docentes (activos, rol=1) ----
$docentes = [];
if ($id_trabajador > 0) {
  $stmt = $conexion->prepare("
    SELECT id_Trabajador, CONCAT(nombre,' ',apellido_paterno,' ',apellido_materno) AS nombre
    FROM Trabajador
    WHERE id_Trabajador=? AND estado='activo' AND id_Rol=1
  ");
  $stmt->bind_param("i", $id_trabajador);
} else {
  $stmt = $conexion->prepare("
    SELECT id_Trabajador, CONCAT(nombre,' ',apellido_paterno,' ',apellido_materno) AS nombre
    FROM Trabajador
    WHERE estado='activo' AND id_Rol=1
    ORDER BY nombre ASC
  ");
}
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) { $docentes[] = $r; }
$stmt->close();

if (empty($docentes)) {
  echo json_encode(["error"=>"No hay docentes para el criterio"], JSON_UNESCAPED_UNICODE); exit;
}

// ---- Util ----
function esFinDeSemana($fecha) {
  $dow = (int)date('N', strtotime($fecha)); // 1..7 (Lun..Dom)
  return ($dow >= 6); // Sáb/Dom
}

// =============== MODO INDIVIDUAL ===============
if ($id_trabajador > 0) {
  $id = $id_trabajador;

  // Base del periodo
  $base = [];
  $stmt = $conexion->prepare("
    SELECT fecha, ingreso_base, salida_base, min_tarde_base, estado_base, descuento_base
    FROM Biometrico_Resumen_Diario
    WHERE id_Trabajador=? AND fecha BETWEEN ? AND ?
  ");
  $stmt->bind_param("iss", $id, $desde, $hasta);
  $stmt->execute(); $res = $stmt->get_result();
  while ($r = $res->fetch_assoc()) { $base[$r['fecha']] = $r; }
  $stmt->close();

  // Permisos del periodo
  $per = [];
  $stmt = $conexion->prepare("
    SELECT fecha, tipo, minutos
    FROM Biometrico_Permiso
    WHERE id_Trabajador=? AND fecha BETWEEN ? AND ?
  ");
  $stmt->bind_param("iss", $id, $desde, $hasta);
  $stmt->execute(); $res = $stmt->get_result();
  while ($r = $res->fetch_assoc()) { $per[$r['fecha']] = $r; }
  $stmt->close();

  // Construir días del periodo
  $dias = [];
  $totMin = 0; $faltas = 0;

  $ini = new DateTime($desde);
  $fin = new DateTime($hasta);

  for ($d = $ini; $d <= $fin; $d->modify('+1 day')) {
    $f = $d->format('Y-m-d');
    $dowTxt = ['','Lun','Mar','Mié','Jue','Vie','Sáb','Dom'][(int)$d->format('N')];
    $nl = esFinDeSemana($f) ? 1 : 0;
    $esFeriado = isset($fer[$f]) ? 1 : 0;

    $ingreso = null; $salida = null;
    $estado_base = null; $min_base = 0; $desc_base = 0.0;

    if (!$nl) {
      if (isset($base[$f])) {
        $ingreso     = $base[$f]['ingreso_base'];
        $salida      = $base[$f]['salida_base'];
        $estado_base = $base[$f]['estado_base'];
        $min_base    = (int)$base[$f]['min_tarde_base'];
        $desc_base   = (float)$base[$f]['descuento_base'];
      } else {
        // Laborable sin base → Falta
        $estado_base = 'F'; $min_base = 0; $desc_base = 50.0;
      }
    }

    // Aplicar permisos/feriado a estado final
    $perm = $per[$f] ?? null;
    $estado_final = $estado_base;
    $min_final = $min_base;
    $desc_final = $desc_base;

    if ($nl) {
      $estado_final = 'NL'; $min_final = 0; $desc_final = 0.0;
    } elseif ($esFeriado) {
      $estado_final = 'FER'; $min_final = 0; $desc_final = 0.0;
    } elseif ($perm) {
      if ($perm['tipo'] === 'LICENCIA_DIA') {
        $estado_final = 'LIC'; $min_final = 0; $desc_final = 0.0;
      } elseif ($perm['tipo'] === 'MINUTOS') {
        $min_final = max(0, $min_base - (int)$perm['minutos']);
        // Si la base fue F (no hubo ingreso válido) sigue siendo F
        $desc_final = ($estado_base === 'F') ? 50.0 : (float)$min_final;
      }
    }

    if (!$nl && !$esFeriado) {
      if ($estado_final === 'F') $faltas++;
      else $totMin += $min_final;
    }

    $dias[] = [
      "fecha"            => $f,
      "dow"              => $dowTxt,
      "ingreso"          => $ingreso,
      "salida"           => $salida,
      "estado_base"      => $estado_base,
      "min_tarde_base"   => $min_base,
      "descuento_base"   => $desc_base,
      "feriado"          => $esFeriado,
      "nl"               => $nl,
      "permiso"          => [
        "tipo"    => $perm['tipo']    ?? null,
        "minutos" => isset($perm['minutos']) ? (int)$perm['minutos'] : null
      ],
      "estado_final"     => $estado_final,
      "min_final"        => $min_final,
      "descuento_final"  => ($estado_final === 'F' ? 50.0 : (float)$min_final)
    ];
  }

  $monto = $totMin + ($faltas * 50);

  echo json_encode([
    "periodo" => ["mes"=>$mes, "anio"=>$anio, "desde"=>$desde, "hasta"=>$hasta],
    "docente" => $docentes[0],
    "dias"    => $dias,
    "totales" => ["minutos_tardanza"=>$totMin, "faltas"=>$faltas, "monto"=>$monto],
    // "meta" => ["base_registros"=>count($base), "permisos"=>count($per)] // <- útil para diagnosticar
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

// =============== MODO LISTA (todos) ===============
$lista = [];

foreach ($docentes as $doc) {
  $id = (int)$doc['id_Trabajador'];

  // Base del periodo para el docente
  $base = [];
  $stmt = $conexion->prepare("
    SELECT fecha, min_tarde_base, estado_base
    FROM Biometrico_Resumen_Diario
    WHERE id_Trabajador=? AND fecha BETWEEN ? AND ?
  ");
  $stmt->bind_param("iss", $id, $desde, $hasta);
  $stmt->execute(); $res = $stmt->get_result();
  while ($r = $res->fetch_assoc()) { $base[$r['fecha']] = $r; }
  $stmt->close();

  // Permisos del periodo
  $per = [];
  $stmt = $conexion->prepare("
    SELECT fecha, tipo, minutos
    FROM Biometrico_Permiso
    WHERE id_Trabajador=? AND fecha BETWEEN ? AND ?
  ");
  $stmt->bind_param("iss", $id, $desde, $hasta);
  $stmt->execute(); $res = $stmt->get_result();
  while ($r = $res->fetch_assoc()) { $per[$r['fecha']] = $r; }
  $stmt->close();

  // Totales del periodo (solo días laborables sin feriado)
  $totMin = 0; $faltas = 0;

  $ini = new DateTime($desde);
  $fin = new DateTime($hasta);
  for ($d = $ini; $d <= $fin; $d->modify('+1 day')) {
    $f = $d->format('Y-m-d');
    if (esFinDeSemana($f) || isset($fer[$f])) continue; // no laborables

    $estado_base = isset($base[$f]) ? $base[$f]['estado_base'] : 'F';
    $min_base    = isset($base[$f]) ? (int)$base[$f]['min_tarde_base'] : 0;

    $perm = $per[$f] ?? null;
    if ($perm) {
      if ($perm['tipo'] === 'LICENCIA_DIA') {
        // licencia anula descuento/falta
        continue;
      } else { // MINUTOS
        $min_final = max(0, $min_base - (int)$perm['minutos']);
        if ($estado_base !== 'F') $totMin += $min_final;
        else $faltas++; // si fue F, se mantiene F
      }
    } else {
      if ($estado_base === 'F') $faltas++;
      else $totMin += $min_base;
    }
  }

  $lista[] = [
    "docente" => ["id"=>$id, "nombre"=>$doc['nombre']],
    "totales" => [
      "minutos_tardanza" => $totMin,
      "faltas"           => $faltas,
      "monto"            => ($totMin + $faltas * 50)
    ]
  ];
}

echo json_encode([
  "periodo" => ["mes"=>$mes, "anio"=>$anio, "desde"=>$desde, "hasta"=>$hasta],
  "lista"   => $lista,
  // "meta"    => ["docentes_encontrados" => count($docentes)]
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
