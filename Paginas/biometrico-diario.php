<?php
$rolesPermitidos = [3]; // Solo Administrador
require '../Autenticacion/verificar-sesion.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <title>Huellero Docentes — Resumen Diario</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Fuentes y estilos -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../CSS/asistencia-nav-bar.css">
  <link rel="stylesheet" href="../CSS/biometrico-diario.css">

  <!-- Favicon NA -->
  <link rel="apple-touch-icon" tamaños="57x57" href="../IMGS/favicon/apple-icon-57x57.png">
  <link rel="apple-touch-icon" tamaños="60x60" href="../IMGS/favicon/apple-icon-60x60.png">
  <link rel="apple-touch-icon" tamaños="72x72" href="../IMGS/favicon/apple-icon-72x72.png">
  <link rel="apple-touch-icon" tamaños="76x76" href="../IMGS/favicon/apple-icon-76x76.png">
  <link rel="apple-touch-icon" tamaños="114x114" href="../IMGS/favicon/apple-icon-114x114.png">
  <link rel="apple-touch-icon" tamaños="120x120" href="../IMGS/favicon/apple-icon-120x120.png">
  <link rel="apple-touch-icon" tamaños="144x144" href="../IMGS/favicon/apple-icon-144x144.png">
  <link rel="apple-touch-icon" tamaños="152x152" href="../IMGS/favicon/apple-icon-152x152.png">
  <link rel="apple-touch-icon" tamaños="180x180" href="../IMGS/favicon/apple-icon-180x180.png">
  <link rel="icon" tipo="image/png" tamaños="192x192" href="../IMGS/favicon/android-icon-192x192.png">
  <link rel="icon" tipo="image/png" tamaños="32x32" href="../IMGS/favicon/favicon-32x32.png">
  <link rel="icono" tipo="imagen/png" tamaños="96x96" href="../IMGS/favicon/favicon-96x96.png">
  <link rel="icono" tipo="imagen/png" tamaños="16x16" href="../IMGS/favicon/favicon-16x16.png">
  <link rel="manifiesto" href="../IMGS/favicon/manifiesto.json">
  <meta nombre="msapplication-TileColor" contenido="#ffffff">
  <meta nombre="msapplication-TileImage" contenido="../IMGS/favicon/ms-icon-144x144.png">
  <meta nombre="theme-color" contenido="#ffffff">

  <!-- Scripts -->
  <script src="../JS/asistencia-nav-bar.js" defer></script>
  <script src="../JS/biometrico-diario.js" defer></script>
</head>

<body>

  <!-- Barra de navegación (con dropdown Huellero + Diario) -->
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
          <a href="../Paginas/biometrico-semanal.php" class="dropdown-link">Resumen semanal</a>
          <a href="../Paginas/biometrico-diario.php" class="dropdown-link active">Resumen diario</a>
          <a href="../Paginas/biometrico-feriados.php" class="dropdown-link">Feriados</a>
        </div>
      </div>
    </div>
  </nav>

  <!-- Contenedor principal -->
  <div class="contenedor">
    <div class="encabezado">
      <button class="volver" onclick="history.back()" title="Volver">⟵</button>
      <h2>Resumen Diario — Docentes</h2>
    </div>

    <!-- Filtros -->
    <section class="panel">
      <div class="filtros">
        <div class="campo">
          <label for="fecha">Fecha</label>
          <input type="date" id="fecha">
        </div>
        <div class="acciones">
          <button id="btnCargar" class="btn-principal">Cargar</button>
        </div>
      </div>
      <small class="muted">Se muestran todos los docentes activos (rol 1). Los sábados, domingos o feriados se marcan
        como “No laborable” o “Feriado”.</small>
    </section>

    <!-- Resumen superior -->
    <section class="panel" id="resumenSuperior">
      <div class="resumen-grid">
        <div class="badge"><span>Puntuales</span><strong id="kP">0</strong></div>
        <div class="badge"><span>Tardanzas</span><strong id="kT">0</strong></div>
        <div class="badge"><span>Faltas</span><strong id="kF">0</strong></div>
        <div class="badge"><span>Licencias</span><strong id="kLIC">0</strong></div>
        <div class="badge"><span>Feriado</span><strong id="kFER">0</strong></div>
        <div class="badge"><span>No laborable</span><strong id="kNL">0</strong></div>
        <div class="badge"><span>Monto total (S/)</span><strong id="kMonto">0.00</strong></div>
      </div>
    </section>

    <!-- Tabla -->
    <section class="panel" id="contenedorTabla">
      <p class="muted">Seleccione una fecha y presione <strong>Cargar</strong>.</p>
    </section>
  </div>

</body>

</html>