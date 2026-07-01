<?php 
session_start();
if (!isset($_SESSION['usuario']) || (int)($_SESSION['rol'] ?? 0) !== 3) {
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(["error"=>"No autorizado"]); exit;
}
require_once __DIR__ . '/../conexion.php';
date_default_timezone_set('America/Lima');

$mes  = isset($_GET['mes']) ? (int)$_GET['mes'] : (int)date('n');
$anio = isset($_GET['anio']) ? (int)$_GET['anio'] : (int)date('Y');
$id_trabajador = isset($_GET['id_trabajador']) ? (int)$_GET['id_trabajador'] : 0;

$desde = sprintf('%04d-%02d-01', $anio, $mes);
$ultimoDiaMes = (int)date('t', strtotime($desde));
$esMesActual = ($mes==(int)date('n') && $anio==(int)date('Y'));
$hasta = $esMesActual ? date('Y-m-d') : sprintf('%04d-%02d-%02d', $anio, $mes, $ultimoDiaMes);

// Feriados
$fer = [];
$stmt = $conexion->prepare("SELECT fecha FROM Biometrico_Feriado WHERE fecha BETWEEN ? AND ?");
$stmt->bind_param("ss", $desde, $hasta);
$stmt->execute(); $res=$stmt->get_result();
while($r=$res->fetch_assoc()){ $fer[$r['fecha']]=true; }
$stmt->close();

// Listado docentes
if ($id_trabajador>0) {
  $docentes = [];
  $stmt=$conexion->prepare("SELECT id_Trabajador, CONCAT(nombre,' ',apellido_paterno,' ',apellido_materno) AS nombre
                            FROM Trabajador WHERE id_Trabajador=? AND estado='activo' AND id_Rol=1");
  $stmt->bind_param("i",$id_trabajador);
  $stmt->execute(); $res=$stmt->get_result();
  while($r=$res->fetch_assoc()){ $docentes[]=$r; }
  $stmt->close();
} else {
  $docentes = [];
  $stmt=$conexion->prepare("SELECT id_Trabajador, CONCAT(nombre,' ',apellido_paterno,' ',apellido_materno) AS nombre
                            FROM Trabajador WHERE estado='activo' AND id_Rol=1 ORDER BY nombre ASC");
  $stmt->execute(); $res=$stmt->get_result();
  while($r=$res->fetch_assoc()){ $docentes[]=$r; }
  $stmt->close();
}

$filename = 'resumen_'.$anio.'_'.$mes.( $id_trabajador? '_docente_'.$id_trabajador : '' ).'.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="'.$filename.'"');

$output = fopen('php://output', 'w');
// BOM UTF-8 para Excel
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($output, ['Docente','Fecha','Día','Ingreso','Salida','Estado_Final','Min_Tardanza_Final','Descuento_Final']);

function esFinDeSemana($fecha){ $n=(int)date('N', strtotime($fecha)); return ($n>=6); }

foreach ($docentes as $doc) {
  $id = (int)$doc['id_Trabajador'];

  // Base
  $base=[];
  $stmt=$conexion->prepare("SELECT fecha, ingreso_base, salida_base, min_tarde_base, estado_base, descuento_base
                            FROM Biometrico_Resumen_Diario
                            WHERE id_Trabajador=? AND fecha BETWEEN ? AND ?");
  $stmt->bind_param("iss",$id,$desde,$hasta);
  $stmt->execute(); $res=$stmt->get_result();
  while($r=$res->fetch_assoc()){ $base[$r['fecha']]=$r; }
  $stmt->close();

  // Permisos
  $per=[];
  $stmt=$conexion->prepare("SELECT fecha, tipo, minutos FROM Biometrico_Permiso WHERE id_Trabajador=? AND fecha BETWEEN ? AND ?");
  $stmt->bind_param("iss", $id, $desde, $hasta);
  $stmt->execute(); $res=$stmt->get_result();
  while($r=$res->fetch_assoc()){ $per[$r['fecha']]=$r; }
  $stmt->close();

  $ini=new DateTime($desde); $fin=new DateTime($hasta);
  for ($d=$ini; $d <= $fin; $d->modify('+1 day')) {
    $f=$d->format('Y-m-d');
    $dowTxt = ['','Lun','Mar','Mié','Jue','Vie','Sáb','Dom'][(int)$d->format('N')];

    $nl = esFinDeSemana($f) ? 1 : 0;
    $esFeriado = isset($fer[$f]) ? 1 : 0;

    $ingreso=null; $salida=null; $estado_base=null; $min_base=0; $desc_base=0;
    if (!$nl) {
      if (isset($base[$f])) {
        $ingreso=$base[$f]['ingreso_base']; $salida=$base[$f]['salida_base'];
        $estado_base=$base[$f]['estado_base']; $min_base=(int)$base[$f]['min_tarde_base'];
        $desc_base=(float)$base[$f]['descuento_base'];
      } else {
        $estado_base='F'; $min_base=0; $desc_base=50.0;
      }
    }

    // Final
    $perm = $per[$f] ?? null;
    if ($nl) {
      $estado_final='NL'; $min_final=0; $desc_final=0;
    } elseif ($esFeriado) {
      $estado_final='FER'; $min_final=0; $desc_final=0;
    } elseif ($perm) {
      if ($perm['tipo']==='LICENCIA_DIA') {
        $estado_final='LIC'; $min_final=0; $desc_final=0;
      } else {
        $min_final = max(0, $min_base - (int)$perm['minutos']);
        $estado_final = $estado_base;
        $desc_final = ($estado_base==='F') ? 50.0 : (float)$min_final;
      }
    } else {
      $estado_final = $estado_base;
      $min_final = $min_base;
      $desc_final = ($estado_base==='F') ? 50.0 : (float)$min_base;
    }

    if ($nl) continue; // no laborables fuera del CSV
    fputcsv($output, [
      $doc['nombre'], $f, $dowTxt,
      $ingreso ?: '-', $salida ?: '-',
      $estado_final, $min_final, number_format($desc_final, 2, '.', '')
    ]);
  }
}

fclose($output);
