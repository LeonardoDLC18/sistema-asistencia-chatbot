<?php
$rolesPermitidos = [3]; // Solo Administrador
require '../Autenticacion/verificar-sesion.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <title>Huellero Docentes — Feriados</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Fuentes y estilos -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../CSS/asistencia-nav-bar.css">
  <link rel="stylesheet" href="../CSS/biometrico-feriados.css">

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
  <script src="../JS/biometrico-feriados.js" defer></script>
</head>

<body>

  <!-- Navbar con dropdown “Huellero” -->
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
          <a href="../Paginas/biometrico-diario.php" class="dropdown-link">Resumen diario</a>
          <a href="../Paginas/biometrico-feriados.php" class="dropdown-link active">Feriados</a>
        </div>
      </div>
    </div>
  </nav>

  <!-- Contenido -->
  <div class="contenedor">
    <div class="encabezado">
      <button class="volver" onclick="history.back()" title="Volver">⟵</button>
      <h2>Feriados — Huellero Docentes</h2>
    </div>

    <!-- Crear feriado -->
    <section class="panel">
      <h3>Marcar feriado</h3>
      <p class="muted">
        Puedes ingresar <strong>una fecha</strong> o un <strong>rango</strong>. Los feriados anulan tardanzas y faltas
        del día.
      </p>
      <div class="filtros">
        <div class="campo">
          <label for="fecha">Fecha (opcional)</label>
          <input type="date" id="fecha">
        </div>
        <div class="campo">
          <label for="desde">Desde (rango)</label>
          <input type="date" id="desde">
        </div>
        <div class="campo">
          <label for="hasta">Hasta (rango)</label>
          <input type="date" id="hasta">
        </div>
        <div class="campo flex2">
          <label for="descripcion">Descripción (opcional)</label>
          <input type="text" id="descripcion" placeholder="Feriado nacional / Institucional / Técnico">
        </div>
        <div class="acciones">
          <button id="btnGuardar" class="btn-principal">Guardar</button>
          <button id="btnLimpiar" class="btn-secundario">Limpiar</button>
        </div>
      </div>
      <small class="muted">Si ingresas ambas opciones, el sistema tomará el <strong>rango</strong>.</small>
    </section>

    <!-- Listado de feriados -->
    <section class="panel">
      <h3>Listado de feriados</h3>
      <div class="filtros">
        <div class="campo">
          <label for="anio">Año</label>
          <input type="number" id="anio" min="2000" value="<?php echo date('Y'); ?>">
        </div>
        <div class="campo">
          <label for="mes">Mes</label>
          <input type="number" id="mes" min="1" max="12" value="<?php echo date('n'); ?>">
        </div>
        <div class="acciones">
          <button id="btnFiltrar" class="btn-principal">Filtrar</button>
        </div>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Fecha</th>
              <th>Descripción</th>
              <th class="right">Acciones</th>
            </tr>
          </thead>
          <tbody id="tbody">
            <tr>
              <td colspan="3" class="muted">Cargando...</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>

</body>

</html>