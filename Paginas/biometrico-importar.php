<?php
$rolesPermitidos = [3]; // Solo Administrador
require '../Autenticacion/verificar-sesion.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <title>Huellero Docentes — Importar</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../CSS/asistencia-nav-bar.css">
  <link rel="stylesheet" href="../CSS/biometrico-importar.css">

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

  <script src="../JS/asistencia-nav-bar.js" defer></script>
  <script src="../JS/biometrico-importar.js" defer></script>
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
      <!-- NUEVO: menú con dropdown -->
      <div class="nav-item has-dropdown">
        <a href="#" class="nav-link">Huellero <span class="caret">▾</span></a>
        <div class="dropdown">
          <a href="../Paginas/biometrico-importar.php" class="dropdown-link active">Importar</a>
          <a href="../Paginas/biometrico-resumen.php" class="dropdown-link">Resumen mensual</a>
          <a href="../Paginas/biometrico-semanal.php" class="dropdown-link">Resumen semanal</a>
          <a href="../Paginas/biometrico-diario.php" class="dropdown-link">Resumen diario</a>
          <a href="../Paginas/biometrico-feriados.php" class="dropdown-link">Feriados</a>
        </div>
      </div>
    </div>
  </nav>

  <!-- Contenedor principal (coincide con tu estilo) -->
  <div class="contenedor">
    <div class="encabezado">
      <button class="volver" onclick="history.back()" title="Volver">⟵</button>
      <h2>Importar Huellero (Docentes)</h2>
    </div>

    <!-- Panel de subida -->
    <section class="panel">
      <h3>1) Subir archivo CSV del huellero</h3>
      <p class="muted">
        El equipo exporta <strong>.DAT</strong>. Ábrelo en Excel y usa <em>Guardar como → CSV</em>. Luego súbelo aquí.
        <br>Formato: <strong>Columna A = ID huellero</strong>, <strong>Columna B = Fecha y Hora</strong>, sin
        encabezados.
      </p>
      <div class="fila">
        <input id="file" type="file" accept=".csv">
        <button id="btnSubir" class="btn-principal">Procesar</button>
      </div>
    </section>

    <!-- Resultado -->
    <section class="panel">
      <h3>Resultado</h3>
      <div class="badges">
        <span class="pill" id="p-leidas">Leídas: 0</span>
        <span class="pill" id="p-actualizadas">Actualizadas: 0</span>
        <span class="pill" id="p-omitidas">Omitidas: 0</span>
      </div>
      <pre class="log" id="log">Aún no se ha procesado ningún archivo.</pre>
    </section>

    <!-- Pendientes de mapeo -->
    <section class="panel panel-alerta" id="pendientes" style="display:none;">
      <h3>IDs de huellero sin mapeo</h3>
      <p class="muted">Asigna cada ID al docente correspondiente y vuelve a importar si es necesario.</p>
      <div id="listaPendientes"></div>
    </section>
  </div>

</body>

</html>