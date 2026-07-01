<?php
$rolesPermitidos = [3]; // Solo Administrador
require '../Autenticacion/verificar-sesion.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <title>Huellero Docentes — Resumen Semanal</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Fuentes & estilos -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../CSS/asistencia-nav-bar.css">
  <link rel="stylesheet" href="../CSS/biometrico-resumen.css">

  <!-- Favicon -->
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
  <script src="../JS/biometrico-semanal.js" defer></script>
</head>

<body>

  <!-- Barra de navegación -->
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
          <a href="../Paginas/biometrico-resumen.php" class="dropdown-link">Resumen mensual</a>
          <a href="../Paginas/biometrico-semanal.php" class="dropdown-link active">Resumen semanal</a>
          <a href="../Paginas/biometrico-diario.php" class="dropdown-link">Resumen diario</a>
          <a href="../Paginas/biometrico-feriados.php" class="dropdown-link">Feriados</a>
        </div>
      </div>
    </div>
  </nav>

  <div class="contenedor">
    <div class="encabezado">
      <button class="volver" onclick="history.back()" title="Volver">⟵</button>
      <h2>Resumen Semanal — Docentes</h2>
    </div>

    <!-- Filtros -->
    <section class="panel">
      <div class="filtros">
        <div class="campo">
          <label for="semana">Semana</label>
          <input type="week" id="semana">
        </div>
        <div class="campo flex2">
          <label for="docente">Docente</label>
          <select id="docente"></select>
        </div>
        <div class="acciones">
          <button id="btnCargar" class="btn-principal">Cargar</button>
        </div>
      </div>
      <small class="muted">La semana es ISO (Lunes–Domingo). Para descuento solo cuentan Lunes–Viernes; feriados y
        licencias no descuentan.</small>
    </section>

    <!-- Contenido -->
    <section class="panel" id="contenedorTabla">
      <p class="muted">Seleccione la semana y presione <strong>Cargar</strong>.</p>
    </section>
  </div>
</body>

</html>