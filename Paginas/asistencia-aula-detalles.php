<?php
    $rolesPermitidos = [3]; // Solo Administradores (3)
    require '../Autenticacion/verificar-sesion.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aula - Detalles</title>
    <link rel="stylesheet" href="../CSS/asistencia-aula-detalles.css">
    <script src="../JS/asistencia-aula-detalles.js"></script>

    <!-- Favicon NA -->
    <link  rel= "apple-touch-icon"  tamaños= "57x57"  href= "../IMGS/favicon/apple-icon-57x57.png" > 
    <link  rel= "apple-touch-icon"  tamaños= "60x60"  href= "../IMGS/favicon/apple-icon-60x60.png" > 
    <link  rel= "apple-touch-icon"  tamaños= "72x72"  href= "../IMGS/favicon/apple-icon-72x72.png" > 
    <link  rel= "apple-touch-icon"  tamaños= "76x76"  href= "../IMGS/favicon/apple-icon-76x76.png" > 
    <link  rel= "apple-touch-icon"  tamaños= "114x114"  href= "../IMGS/favicon/apple-icon-114x114.png" > 
    <link  rel= "apple-touch-icon"  tamaños= "120x120"  href= "../IMGS/favicon/apple-icon-120x120.png" > 
    <link  rel= "apple-touch-icon"  tamaños = "144x144"  href = "../IMGS/favicon/apple-icon-144x144.png" > 
    <link  rel= "apple-touch-icon"  tamaños= "152x152"  href= "../IMGS/favicon/apple-icon-152x152.png" > 
    <link  rel= "apple-touch-icon"  tamaños= "180x180"  href= "../IMGS/favicon/apple-icon-180x180.png" > 
    <link  rel= "icon"  tipo= "image/png"  tamaños= "192x192"   href= "../IMGS/favicon/android-icon-192x192.png" > 
    <link  rel= "icon"  tipo= "image/png"  tamaños= "32x32"  href= "../IMGS/favicon/favicon-32x32.png" > 
    <link  rel= "icono"  tipo= "imagen/png"  tamaños= "96x96"  href= "../IMGS/favicon/favicon-96x96.png" > 
    <link  rel= "icono"  tipo= "imagen/png"  tamaños= "16x16"  href= "../IMGS/favicon/favicon-16x16.png" > 
    <link  rel= "manifiesto"  href= "../IMGS/favicon/manifiesto.json" > 
    <meta  nombre= "msapplication-TileColor"  contenido= "#ffffff" > 
    <meta  nombre= "msapplication-TileImage"  contenido= "../IMGS/favicon/ms-icon-144x144.png" > 
    <meta  nombre= "theme-color"  contenido= "#ffffff" >
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
</head>
<body>

    <div class="contenedor">

        <!-- Encabezado -->
        <div class="encabezado">
            <button class="volver" onclick="window.history.back()">←</button>
            <h2>Aula 1° A</h2>
        </div>

        <!-- Información General -->
        <div class="info-general">
            <div class="info-box">
                <h4>Grado y Sección</h4>
                <p><strong>1° Grado, Sección A</strong></p>
                <span>Profesor: Prof. Carlos Rodríguez</span>
            </div>
            <div class="info-box">
                <h4>Estudiantes</h4>
                <p><strong>25</strong></p>
                <span>Total de estudiantes matriculados</span>
            </div>
            <div class="info-box">
                <h4>Asistencia</h4>
                <p><strong>95%</strong></p>
                <span>Promedio de asistencia este mes</span>
            </div>
            <div class="info-box">
                <h4>Última Actualización</h4>
                <p><strong>15/03/2025</strong></p>
                <span>Último registro de asistencia</span>
            </div>
        </div>

        <!-- Botones de navegación -->
        <div class="tabs">
            <button class="tab active" onclick="mostrarSeccion('estudiantes')">📋 Estudiantes</button>
            <button class="tab" onclick="mostrarSeccion('historial')">📄 Historial de Asistencia</button>
        </div>

        <!-- Lista de Estudiantes (Sección por defecto) -->
        <div id="seccion-estudiantes" class="contenido-activo">
            <h3>Lista de Estudiantes</h3>
            <table>
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Nombre</th>
                        <th>Asistencia</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="tabla-estudiantes">
                    <tr><td colspan="5">Cargando...</td></tr>
                </tbody>
            </table>
        </div>

        <!-- Historial de Asistencia -->
        <div id="seccion-historial" class="contenido-oculto">
            <h3>Historial de Asistencia</h3>
            <p>Registro histórico de asistencia del aula</p>

            <!-- Filtros -->
            <div class="filtros">
                <input type="date" id="filtroFecha" onchange="filtrarHistorial()">
                <select id="filtroAsistencia" onchange="filtrarHistorial()">
                    <option value="">Todos los porcentajes</option>
                    <option value="100">100%</option>
                    <option value="90">90% o más</option>
                    <option value="80">80% o más</option>
                    <option value="70">Menos de 80%</option>
                </select>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Presentes</th>
                        <th>Ausentes</th>
                        <th>Asistencia</th>
                        <th>Registrado por</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="tabla-historial">
                    <tr><td colspan="7">Cargando...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL DE DETALLES -->
    <div id="modal-detalles" class="modal">
        <div class="modal-contenido">
            <span class="cerrar" onclick="cerrarModal()">&times;</span>
            <h3>Asistencia Registrada el <span id="fecha-detalle"></span></h3>
            <p><strong>Profesor:</strong> <span id="profesor-detalle"></span></p>
            
            <table>
                <thead>
                    <tr><th>Alumno</th><th>Estado</th><th>Observaciones</th></tr>
                </thead>
                <tbody id="tabla-detalle">
                    <!-- Los detalles se llenarán dinámicamente con JS -->
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
