<?php
$rolesPermitidos = [3]; // Solo Administradores (3)
require '../Autenticacion/verificar-sesion.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión de Asistencia Escolar</title>
    <link rel="stylesheet" href="../CSS/asistencia-dashborad.css">
    <link rel="stylesheet" href="../CSS/asistencia-nav-bar.css">
    <script src="../JS/asistencia-dashboard.js"></script>
    <script src="../JS/asistencia-nav-bar.js"></script>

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

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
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
            <a href="../Paginas/asistencia-dashboard.php" class="actives">Dashboard</a>
            <a href="../Paginas/asistencia-registro.php">Registrar Asistencia</a>
            <a href="../Paginas/asistencia-aulas.php">Aulas</a>
            <a href="../Paginas/asistencia-alumnos.php">Alumnos</a>
            <!-- NUEVO: menú con dropdown -->
            <div class="nav-item has-dropdown">
                <a href="#" class="nav-link">Huellero <span class="caret">▾</span></a>
                <div class="dropdown">
                    <a href="../Paginas/biometrico-importar.php" class="dropdown-link">Importar</a>
                    <a href="../Paginas/biometrico-resumen.php" class="dropdown-link">Resumen mensual</a>
                    <a href="../Paginas/biometrico-semanal.php" class="dropdown-link">Resumen semanal</a>
                    <a href="../Paginas/biometrico-diario.php" class="dropdown-link">Resumen diario</a>
                    <a href="../Paginas/biometrico-feriados.php" class="dropdown-link">Feriados</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Contenedor Principal -->
    <div class="contenedor">

        <!-- Tarjetas de Métricas -->
        <div class="tarjetas">
            <div class="tarjeta">
                <h3>Asistencia General</h3>
                <p class="valor">92%</p>
            </div>
            <div class="tarjeta">
                <h3>Aula con Mayor Asistencia</h3>
                <p class="valor">3° A</p>
                <small>98% de asistencia este mes</small>
            </div>
            <div class="tarjeta">
                <h3>Aula con Menor Asistencia</h3>
                <p class="valor">5° B</p>
                <small>85% de asistencia este mes</small>
            </div>
        </div>

        <!-- Contenedor de Estadísticas y Registros en una misma fila -->
        <div class="fila">

            <!-- 📊 Estadísticas de Asistencia -->
            <div class="estadisticas">
                <h2>📊 Estadísticas de Asistencia por Grado</h2>
                <div class="grafico">
                    <div class="eje-y">
                        <span>100%</span>
                        <span>75%</span>
                        <span>50%</span>
                        <span>25%</span>
                        <span>0%</span>
                    </div>
                    <div id="contenedor-barras" class="contenedor-barras"></div>
                </div>
            </div>



            <!-- Registros Recientes -->
            <div class="registros">
                <h2>📌 Registros Recientes por Aula</h2>
                <div class="registro">
                    <p><strong>1° A</strong> - 95%<br><small>Prof. Carlos Rodríguez</small></p>
                    <span>08:15 AM</span>
                </div>
                <div class="registro">
                    <p><strong>2° B</strong> - 92%<br><small>Prof. María González</small></p>
                    <span>08:05 AM</span>
                </div>
                <div class="registro">
                    <p><strong>3° A</strong> - 98%<br><small>Prof. Juan Pérez</small></p>
                    <span>08:30 AM</span>
                </div>
                <div class="registro">
                    <p><strong>4° C</strong> - 50%<br><small>Prof. Ana Martínez</small></p>
                    <span>08:10 AM</span>
                </div>
            </div>

        </div> <!-- Fin de fila -->

    </div>


</body>

</html>