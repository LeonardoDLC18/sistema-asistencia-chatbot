<?php
$rolesPermitidos = [3]; // Solo Administrador
require '../Autenticacion/verificar-sesion.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <title>Huellero Docentes — Resumen Mensual</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Fuentes y estilos -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../CSS/asistencia-nav-bar.css">
  <link rel="stylesheet" href="../CSS/biometrico-resumen.css">

  <!-- Favicon NA -->
  <link rel="apple-touch-icon" sizes="57x57" href="../IMGS/favicon/apple-icon-57x57.png">
  <link rel="apple-touch-icon" sizes="60x60" href="../IMGS/favicon/apple-icon-60x60.png">
  <link rel="apple-touch-icon" sizes="72x72" href="../IMGS/favicon/apple-icon-72x72.png">
  <link rel="apple-touch-icon" sizes="76x76" href="../IMGS/favicon/apple-icon-76x76.png">
  <link rel="apple-touch-icon" sizes="114x114" href="../IMGS/favicon/apple-icon-114x114.png">
  <link rel="apple-touch-icon" sizes="120x120" href="../IMGS/favicon/apple-icon-120x120.png">
  <link rel="apple-touch-icon" sizes="144x144" href="../IMGS/favicon/apple-icon-144x144.png">
  <link rel="apple-touch-icon" sizes="152x152" href="../IMGS/favicon/apple-icon-152x152.png">
  <link rel="apple-touch-icon" sizes="180x180" href="../IMGS/favicon/apple-icon-180x180.png">
  <link rel="icon" type="image/png" sizes="192x192" href="../IMGS/favicon/android-icon-192x192.png">
  <link rel="icon" type="image/png" sizes="32x32" href="../IMGS/favicon/favicon-32x32.png">
  <link rel="icon" type="image/png" sizes="96x96" href="../IMGS/favicon/favicon-96x96.png">
  <link rel="icon" type="image/png" sizes="16x16" href="../IMGS/favicon/favicon-16x16.png">
  <link rel="manifest" href="../IMGS/favicon/manifiesto.json">
  <meta name="msapplication-TileColor" content="#ffffff">
  <meta name="msapplication-TileImage" content="../IMGS/favicon/ms-icon-144x144.png">
  <meta name="theme-color" content="#ffffff">

  <!-- Scripts -->
  <script src="../JS/asistencia-nav-bar.js" defer></script>
  <script src="../JS/biometrico-resumen.js" defer></script>
</head>

<body>

  <!-- Barra de navegación con dropdown "Huellero" -->
  <nav class="navbar">
    <div class="navbar-left">
      <span class="icono">🕘</span>
      <h1>Sistema de Gestión de Asistencia Escolar</h1>
    </div>
    <span class="menu-toggle">☰</span>
    <div class="nav-links" id="mainNavLinks">
      <a href="../Paginas/asistencia-dashboard.php">Dashboard</a>
      <a href="../Paginas/asistencia-registro.php">Registrar Asistencia</a>
      <a href="../Paginas/asistencia-aulas.php">Aulas</a>
      <a href="../Paginas/asistencia-alumnos.php">Alumnos</a>
      <div class="nav-item has-dropdown">
        <a href="#" class="nav-link">Huellero <span class="caret">▾</span></a>
        <div class="dropdown">
          <a href="../Paginas/biometrico-importar.php" class="dropdown-link">Importar</a>
          <a href="../Paginas/biometrico-resumen.php" class="dropdown-link active">Resumen mensual</a>
          <a href="../Paginas/biometrico-semanal.php" class="dropdown-link">Resumen semanal</a>
          <a href="../Paginas/biometrico-diario.php" class="dropdown-link">Resumen diario</a>
          <a href="../Paginas/biometrico-feriados.php" class="dropdown-link">Feriados</a>
        </div>
      </div>
    </div>
  </nav>

  <!-- Contenedor principal -->
  <div class="contenedor">
    <div class="encabezado">
      <button class="volver" onclick="history.back()" title="Volver">⟵</button>
      <h2>Resumen Mensual — Docentes</h2>
    </div>

    <!-- Filtros -->
    <section class="panel">
      <div class="filtros">
        <div class="campo">
          <label for="mes">Mes</label>
          <select id="mes">
            <?php
            $mActual = (int) date('n');
            for ($m = 1; $m <= 12; $m++) {
              $sel = $m === $mActual ? 'selected' : '';
              echo "<option value='$m' $sel>$m</option>";
            }
            ?>
          </select>
        </div>
        <div class="campo">
          <label for="anio">Año</label>
          <select id="anio">
            <?php
            $yActual = (int) date('Y');
            for ($y = $yActual - 2; $y <= $yActual + 1; $y++) {
              $sel = $y === $yActual ? 'selected' : '';
              echo "<option value='$y' $sel>$y</option>";
            }
            ?>
          </select>
        </div>
        <div class="campo flex2">
          <label for="docente">Docente</label>
          <select id="docente">
            <!-- Se llenará por JS: (Todos) + lista de profesores -->
          </select>
        </div>
        <div class="acciones">
          <button id="btnCargar" class="btn-principal">Cargar</button>
          <button id="btnExport" class="btn-secundario">Exportar CSV</button>
          <button id="btnPermiso" class="btn-secundario">Permisos</button>
        </div>
      </div>
      <small class="muted">Nota: El mes actual se muestra desde el día 1 hasta hoy. Sábados/Domingos y feriados no
        generan descuento.</small>
    </section>

    <!-- Contenido dinámico -->
    <section class="panel" id="contenedorTabla">
      <p class="muted">Seleccione filtros y presione <strong>Cargar</strong> para ver el resumen.</p>
    </section>

    <!-- Modal Permisos -->
    <div id="modalPermiso" class="modal" style="display:none;">
      <div class="modal-contenido">
        <button id="btnCerrarPermiso" class="cerrar" title="Cerrar">×</button>
        <h3>Registrar Permiso</h3>

        <div class="filtros" style="grid-template-columns: 1fr 1fr 1fr 1fr; gap:12px;">
          <div class="campo">
            <label for="perm_docente">Docente</label>
            <select id="perm_docente"></select>
          </div>

          <div class="campo">
            <label for="perm_tipo">Tipo</label>
            <select id="perm_tipo">
              <option value="MINUTOS">Llegada con minutos</option>
              <option value="LICENCIA_DIA">Licencia (día)</option>
            </select>
          </div>

          <div class="campo" id="wrap_fecha">
            <label for="perm_fecha">Fecha</label>
            <input type="date" id="perm_fecha">
          </div>

          <div class="campo" id="wrap_minutos">
            <label for="perm_minutos">Minutos</label>
            <input type="number" id="perm_minutos" min="0" max="59" step="1" placeholder="0–59">
          </div>

          <!-- Ya no se usan para licencia por día; se mantienen ocultos para evitar errores en JS -->
          <div class="campo" id="wrap_desde" style="display:none;">
            <label for="perm_desde">Desde</label>
            <input type="date" id="perm_desde">
          </div>

          <div class="campo" id="wrap_hasta" style="display:none;">
            <label for="perm_hasta">Hasta</label>
            <input type="date" id="perm_hasta">
          </div>

          <div class="campo" style="grid-column: span 4;">
            <label for="perm_comentario">Comentario (opcional)</label>
            <input type="text" id="perm_comentario" maxlength="200" placeholder="Motivo: salud, comisión, etc.">
          </div>

          <div class="acciones" style="grid-column: span 4;">
            <button id="btnGuardarPermiso" class="btn-principal">Guardar</button>
            <button id="btnCancelarPermiso" class="btn-secundario">Cancelar</button>
          </div>
        </div>

        <hr style="margin:16px 0;">
        <h4>Permisos del periodo seleccionado</h4>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Fecha</th>
                <th>Tipo</th>
                <th>Minutos</th>
                <th>Comentario</th>
                <th class="right">Acciones</th>
              </tr>
            </thead>
            <tbody id="tbodyPermisos">
              <tr>
                <td colspan="5" class="muted">Sin permisos</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</body>

</html>