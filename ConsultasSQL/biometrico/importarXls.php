<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario']) || (int)($_SESSION['rol'] ?? 0) !== 3) {
  echo json_encode(["error"=>"No autorizado"]); exit;
}

require_once __DIR__ . '/../conexion.php';
date_default_timezone_set('America/Lima'); // GMT-5

if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
  echo json_encode( ["error"=>"Archivo faltante o inválido"]); exit;
}

$nombre = $_FILES['archivo']['name'];
$tmp = $_FILES['archivo']['tmp_name'];
$ext = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
if ($ext !== 'csv') {
  echo json_encode(["error"=>"Solo se admite CSV por ahora. Abra el XLS del huellero en Excel y 'Guardar como' → CSV."]); exit;
}

function excelSerialToDateTime($serial) {
  // Excel base 1899-12-30
  $unix = ($serial - 25569) * 86400;
  return (new DateTime("@$unix"))->setTimezone(new DateTimeZone('America/Lima'))->format('Y-m-d H:i:s');
}

function parseDateFlexible($s) {
  $s = trim((string)$s);
  if ($s === '') return null;

  // Normalizar AM/PM en español
  $s = preg_replace('/(?i)\s*a\.?\s*m\.?/', ' AM', $s);
  $s = preg_replace('/(?i)\s*p\.?\s*m\.?/', ' PM', $s);
  $s = preg_replace('/(?i)a\.?m\.?/', 'AM', $s);
  $s = preg_replace('/(?i)p\.?m\.?/', 'PM', $s);

  // Quitar milisegundos "HH:MM:SS.fff" -> "HH:MM:SS"
  $s = preg_replace('/(\d{1,2}:\d{2}:\d{2})\.\d+/', '$1', $s);

  // ¿Serial Excel?
  if (is_numeric($s)) {
    $serial = (float)$s;
    if ($serial > 20000) {
      $unix = ($serial - 25569) * 86400;
      return (new DateTime("@$unix"))
        ->setTimezone(new DateTimeZone('America/Lima'))
        ->format('Y-m-d H:i:s');
    }
  }

  // 1) CASO dd/mm/yyyy [hh:mm[:ss]] [AM|PM]  (forzar d/m/Y y aceptar horas sin cero a la izquierda)
  if (strpos($s, '/') !== false) {
    // d/m/Y H:i[:s] [AM|PM]
    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{2,4})\s+(\d{1,2}):(\d{2})(?::(\d{2}))?\s*(AM|PM)?$/i', $s, $m)) {
      $d=(int)$m[1]; $mo=(int)$m[2]; $y=(int)$m[3];
      $h=(int)$m[4]; $i=(int)$m[5]; $sec = isset($m[6]) ? (int)$m[6] : 0;
      $ampm = isset($m[7]) ? strtoupper($m[7]) : null;

      // año 2 dígitos -> 2000+YY
      if ($y < 100) $y += 2000;

      // convertir 12h a 24h si viene AM/PM
      if ($ampm === 'AM') { if ($h == 12) $h = 0; }
      if ($ampm === 'PM') { if ($h < 12) $h += 12; }

      // validar rangos básicos
      if ($mo>=1 && $mo<=12 && $d>=1 && $d<=31 && $h>=0 && $h<=23 && $i>=0 && $i<=59 && $sec>=0 && $sec<=59) {
        $dt = new DateTime('now', new DateTimeZone('America/Lima'));
        $dt->setDate($y, $mo, $d);
        $dt->setTime($h, $i, $sec);
        return $dt->format('Y-m-d H:i:s');
      }
      return null;
    }
    // Si no calza el regex, intentos con createFromFormat aceptando horas sin cero: usar 'G' (0–23 sin cero)
    $formats = [
      'd/m/Y G:i:s', 'd/m/Y G:i',
      'd/m/Y H:i:s', 'd/m/Y H:i',   // también por si vienen con cero
      'd/m/Y g:i:s A', 'd/m/Y g:i A'
    ];
    foreach ($formats as $f) {
      $dt = DateTime::createFromFormat($f, $s, new DateTimeZone('America/Lima'));
      if ($dt && $dt->format($f) === $s) return $dt->format('Y-m-d H:i:s');
    }
    // **No** usar strtotime aquí para evitar invertir a m/d/Y
    return null;
  }

  // 2) CASO con guiones: ISO y d-m-Y, aceptando hora sin cero
  if (strpos($s, '-') !== false) {
    $formats = [
      'Y-m-d G:i:s', 'Y-m-d G:i', 'Y-m-d H:i:s', 'Y-m-d H:i',
      'd-m-Y G:i:s', 'd-m-Y G:i', 'd-m-Y H:i:s', 'd-m-Y H:i',
      'd-m-Y g:i:s A', 'd-m-Y g:i A'
    ];
    foreach ($formats as $f) {
      $dt = DateTime::createFromFormat($f, $s, new DateTimeZone('America/Lima'));
      if ($dt && $dt->format($f) === $s) return $dt->format('Y-m-d H:i:s');
    }
    return null;
  }

  // 3) Último recurso (nombres de mes, etc.)
  $ts = strtotime($s);
  if ($ts !== false) {
    return (new DateTime('@'.$ts))
      ->setTimezone(new DateTimeZone('America/Lima'))
      ->format('Y-m-d H:i:s');
  }
  return null;
}


$handle = fopen($tmp, 'r');
if (!$handle) { echo json_encode(["error"=>"No se pudo leer el archivo"]); exit; }

// Detectar separador
$firstLine = fgets($handle);
rewind($handle);
$sep = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

// Consolidación: [id_huellero][Y-m-d] => ['ingreso'=> 'HH:MM:SS', 'salida'=> 'HH:MM:SS']
$data = [];
$filasLeidas = 0; $filasProcesadas = 0; $filasOmitidas = 0;
$desde = null; $hasta = null;

while (($row = fgetcsv($handle, 0, $sep)) !== false) {
  $filasLeidas++;
  if (count($row) < 2) { $filasOmitidas++; continue; }

  $id_huellero = (int)trim($row[0]);
  $rawFecha = $row[1];

  if ($id_huellero <= 0) { $filasOmitidas++; continue; }
  $ts = parseDateFlexible($rawFecha);
  if (!$ts) { $filasOmitidas++; continue; }

  $dt = new DateTime($ts, new DateTimeZone('America/Lima'));
  $fecha = $dt->format('Y-m-d');
  $hora  = $dt->format('H:i:s');

  // Actualizar rango detectado
  if (!$desde || $fecha < $desde) $desde = $fecha;
  if (!$hasta || $fecha > $hasta) $hasta = $fecha;

  // Ventanas
  if ($hora >= '05:00:00' && $hora <= '10:30:00') {
    // ingreso: primera
    if (!isset($data[$id_huellero][$fecha]['ingreso']) || $hora < $data[$id_huellero][$fecha]['ingreso']) {
      $data[$id_huellero][$fecha]['ingreso'] = $hora;
    }
  }
  if ($hora >= '12:00:00' && $hora <= '23:00:00') {
    // salida: última
    if (!isset($data[$id_huellero][$fecha]['salida']) || $hora > $data[$id_huellero][$fecha]['salida']) {
      $data[$id_huellero][$fecha]['salida'] = $hora;
    }
  }

  $filasProcesadas++;
}
fclose($handle);

// Mapeos activos
// Reunir todos los IDs vistos
$idsVistos = array_keys($data);
if (empty($idsVistos)) {
  echo json_encode([
    "procesadas"=>$filasLeidas, "actualizadas"=>0, "omitidas"=>$filasOmitidas,
    "ids_pendientes_mapeo"=>[],
    "rango_detectado"=>["desde"=>$desde, "hasta"=>$hasta]
  ]);
  exit;
}

$inPlaceholders = implode(',', array_fill(0, count($idsVistos), '?'));
$types = str_repeat('i', count($idsVistos));
$sql = "SELECT id_huellero, id_Trabajador FROM Biometrico_Mapeo WHERE activo=1 AND id_huellero IN ($inPlaceholders)";
$stmt = $conexion->prepare($sql);
$stmt->bind_param($types, ...$idsVistos);
$stmt->execute();
$res = $stmt->get_result();
$map = [];
while ($r = $res->fetch_assoc()) {
  $map[(int)$r['id_huellero']] = (int)$r['id_Trabajador'];
}
$stmt->close();

// Preparar UPSERT
$ins = $conexion->prepare("
  INSERT INTO Biometrico_Resumen_Diario
  (id_Trabajador, fecha, ingreso_base, salida_base, min_tarde_base, estado_base, descuento_base)
  VALUES (?, ?, ?, ?, ?, ?, ?)
  ON DUPLICATE KEY UPDATE
    ingreso_base=VALUES(ingreso_base),
    salida_base=VALUES(salida_base),
    min_tarde_base=VALUES(min_tarde_base),
    estado_base=VALUES(estado_base),
    descuento_base=VALUES(descuento_base)
");

$actualizadas = 0;
$idsPendientes = [];

foreach ($data as $idH => $porFecha) {
  if (!isset($map[$idH])) { $idsPendientes[] = (int)$idH; continue; }
  $idTrab = $map[$idH];

  foreach ($porFecha as $f => $val) {
    // omitir fines de semana
    $dow = (int)date('N', strtotime($f));
    if ($dow >= 6) continue; // 6=sab, 7=dom

    $ingreso = $val['ingreso'] ?? null;
    $salida  = $val['salida']  ?? null;

    // calcular estado base
    $estado = 'F'; $min = 0; $desc = 50.0;

    if ($ingreso <= '06:59:59') {
      $estado = 'P';
      $min = 0;
      $desc = 0.0;

    } elseif ($ingreso <= '07:05:59') {
      $estado = 'P';
      $min = 0;
      $desc = 0.0;

    } elseif ($ingreso <= '08:00:00') {
      $h1 = strtotime("$f $ingreso");
      $h2 = strtotime("$f 07:05:00"); // ✅ corregido

      $min = (int) floor(($h1 - $h2)/60);
      if ($min < 1) $min = 1;

      $estado = 'T';
      $desc = (float)$min;

    } else {
      $estado = 'F';
      $min = 0;
      $desc = 50.0;
    }

      $ins->bind_param(
        "isssiss",
        $idTrab, $f, $ingreso, $salida, $min, $estado, $desc
      );
      if (!$ins->execute()) {
        // puedes contar como omitida o loguear
        continue;
      }
      $actualizadas++;
    }
  }

echo json_encode([
  "procesadas"=>$filasLeidas,
  "actualizadas"=>$actualizadas,
  "omitidas"=>$filasOmitidas,
  "ids_pendientes_mapeo"=>array_values(array_unique($idsPendientes)),
  "rango_detectado"=>["desde"=>$desde, "hasta"=>$hasta]
]);
