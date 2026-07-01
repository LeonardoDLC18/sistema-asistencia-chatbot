<?php
$rolesPermitidos = [3]; // Solo Administradores
require '../Autenticacion/verificar-sesion.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Aulas</title>

    <link rel="stylesheet" href="../CSS/asistencia-aulas.css">
    <link rel="stylesheet" href="../CSS/asistencia-nav-bar.css">

    <script src="../JS/asistencia-aulas.js" defer></script>
    <script src="../JS/asistencia-nav-bar.js" defer></script>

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

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>

<body>

    <nav class="navbar">
        <div class="navbar-left">
            <span class="icono">🕘</span>
            <h1>Sistema de Gestión de Asistencia Escolar</h1>
        </div>

        <span class="menu-toggle">☰</span>

        <div class="nav-links" id="mainNavLinks">
            <a href="../Paginas/asistencia-dashboard.php">Dashboard</a>
            <a href="../Paginas/asistencia-registro.php">Registrar Asistencia</a>
            <a href="../Paginas/asistencia-aulas.php" class="active">Aulas</a>
            <a href="../Paginas/asistencia-alumnos.php">Alumnos</a>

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

    <main class="contenedor">

        <section class="encabezado-modulo">
            <div>
                <h2>Gestión de Aulas</h2>
                <p>Registre, edite y administre las aulas del sistema de asistencia escolar.</p>
            </div>

            <button type="button" id="btn-nueva-aula" class="btn-principal">+ Nueva Aula</button>
        </section>

        <section class="panel-formulario" id="panel-formulario">
            <h3 id="titulo-formulario">Registrar nueva aula</h3>

            <form id="form-aula">
                <input type="hidden" id="id_Aula">

                <div class="grid-formulario">

                    <div class="campo">
                        <label for="grado">Grado</label>
                        <input type="text" id="grado" maxlength="20" placeholder="Ejemplo: 1, 2, 3, 4, 5" required>
                    </div>

                    <div class="campo">
                        <label for="id_Nivel">Nivel</label>
                        <select id="id_Nivel" required>
                            <option value="">Cargando niveles...</option>
                        </select>
                    </div>

                    <div class="campo">
                        <label for="id_Seccion">Sección</label>
                        <select id="id_Seccion" required>
                            <option value="">Cargando secciones...</option>
                        </select>
                    </div>

                    <div class="campo">
                        <label for="capacidad_maxima">Capacidad máxima</label>
                        <input type="number" id="capacidad_maxima" min="1" max="100" value="30" required>
                    </div>

                    <div class="campo">
                        <label for="id_Profesor_Tutor">Profesor tutor</label>
                        <select id="id_Profesor_Tutor">
                            <option value="">Sin tutor</option>
                        </select>
                    </div>

                </div>

                <div class="acciones-formulario">
                    <button type="submit" class="btn-principal">Guardar Aula</button>
                    <button type="button" id="btn-cancelar" class="btn-secundario">Cancelar</button>
                </div>
            </form>
        </section>

        <section class="panel-listado">

            <div class="barra-listado">
                <h3>Aulas registradas</h3>
                <input type="text" id="buscar-aula" placeholder="Buscar por aula, nivel, sección o profesor...">
            </div>

            <div class="tabla-responsive">
                <table class="tabla-aulas">
                    <thead>
                        <tr>
                            <th>Aula</th>
                            <th>Profesor</th>
                            <th>Estudiantes</th>
                            <th>Asistencia</th>
                            <th>Capacidad</th>
                            <th>Estado calculado</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody id="tabla-aulas-body">
                        <tr>
                            <td colspan="8" class="mensaje">Cargando aulas...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </section>

        <div id="modal" class="modal">
            <div class="modal-content">
                <span id="modal-icono"></span>
                <p id="modal-mensaje"></p>
            </div>
        </div>

    </main>

</body>

</html>