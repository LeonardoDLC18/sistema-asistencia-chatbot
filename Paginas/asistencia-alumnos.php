<?php
$rolesPermitidos = [3];
require '../Autenticacion/verificar-sesion.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Alumnos</title>

    <link rel="stylesheet" href="../CSS/asistencia-alumnos.css">
    <link rel="stylesheet" href="../CSS/asistencia-nav-bar.css">

    <script src="../JS/asistencia-alumnos.js" defer></script>
    <script src="../JS/asistencia-nav-bar.js" defer></script>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>

<body>

    <nav class="navbar">
        <div class="navbar-left">
            <span class="icono">🎓</span>
            <h1>Sistema de Gestión de Asistencia Escolar</h1>
        </div>

        <span class="menu-toggle">☰</span>

        <div class="nav-links" id="mainNavLinks">
            <a href="../Paginas/asistencia-dashboard.php">Dashboard</a>
            <a href="../Paginas/asistencia-registro.php">Registrar Asistencia</a>
            <a href="../Paginas/asistencia-aulas.php">Aulas</a>
            <a href="../Paginas/asistencia-alumnos.php" class="active">Alumnos</a>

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
                <h2>Gestión de Alumnos</h2>
                <p>Registre alumnos, asígnelos a un aula y vincúlelos con un apoderado para el chatbot.</p>
            </div>

            <button type="button" id="btn-nuevo-alumno" class="btn-principal">+ Nuevo Alumno</button>
        </section>

        <section class="panel-formulario" id="panel-formulario">
            <h3 id="titulo-formulario">Registrar nuevo alumno</h3>

            <form id="form-alumno">
                <input type="hidden" id="id_Alumno">

                <div class="grid-formulario">

                    <div class="campo">
                        <label for="dni">DNI</label>
                        <input type="text" id="dni" maxlength="15" placeholder="Ejemplo: 76543210">
                    </div>

                    <div class="campo">
                        <label for="codigo_estudiante">Código estudiante</label>
                        <input type="text" id="codigo_estudiante" maxlength="30"
                            placeholder="Se generará automáticamente" readonly>
                        <small>Este código lo genera el sistema y no puede modificarse.</small>
                    </div>

                    <div class="campo">
                        <label for="id_Aula">Aula</label>
                        <select id="id_Aula" required>
                            <option value="">Cargando aulas...</option>
                        </select>
                    </div>

                    <div class="campo">
                        <label for="nombre1">Primer nombre</label>
                        <input type="text" id="nombre1" maxlength="20" required>
                    </div>

                    <div class="campo">
                        <label for="nombre2">Segundo nombre</label>
                        <input type="text" id="nombre2" maxlength="40">
                    </div>

                    <div class="campo">
                        <label for="apellido_paterno">Apellido paterno</label>
                        <input type="text" id="apellido_paterno" maxlength="45" required>
                    </div>

                    <div class="campo">
                        <label for="apellido_materno">Apellido materno</label>
                        <input type="text" id="apellido_materno" maxlength="45" required>
                    </div>

                    <div class="campo">
                        <label for="genero">Género</label>
                        <select id="genero" required>
                            <option value="">Seleccione...</option>
                            <option value="M">Masculino</option>
                            <option value="F">Femenino</option>
                        </select>
                    </div>

                    <div class="campo">
                        <label for="fecha_nacimiento">Fecha de nacimiento</label>
                        <input type="date" id="fecha_nacimiento" required>
                    </div>

                    <div class="campo campo-doble">
                        <label for="id_Apoderado">Apoderado vinculado</label>

                        <div class="grupo-apoderado">
                            <select id="id_Apoderado">
                                <option value="">Sin apoderado vinculado</option>
                            </select>

                            <button type="button" id="btn-abrir-modal-apoderado" class="btn-mini">
                                + Registrar apoderado
                            </button>
                        </div>

                        <small>Este vínculo será usado por el chatbot para identificar a qué alumno pertenece el número
                            del apoderado.</small>
                    </div>

                    <div class="campo">
                        <label for="parentesco">Parentesco</label>
                        <select id="parentesco">
                            <option value="apoderado">Apoderado</option>
                            <option value="padre">Padre</option>
                            <option value="madre">Madre</option>
                            <option value="abuelo">Abuelo</option>
                            <option value="abuela">Abuela</option>
                            <option value="tio">Tío</option>
                            <option value="tia">Tía</option>
                            <option value="otro">Otro</option>
                        </select>
                    </div>

                </div>

                <div class="acciones-formulario">
                    <button type="submit" class="btn-principal">Guardar Alumno</button>
                    <button type="button" id="btn-cancelar" class="btn-secundario">Cancelar</button>
                </div>
            </form>
        </section>

        <section class="panel-listado">

            <div class="barra-listado">
                <h3>Alumnos registrados</h3>
                <input type="text" id="buscar-alumno" placeholder="Buscar por nombre, DNI, código, aula o apoderado...">
            </div>

            <div class="tabla-responsive">
                <table class="tabla-alumnos">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Alumno</th>
                            <th>DNI</th>
                            <th>Aula</th>
                            <th>Apoderado vinculado</th>
                            <th>Asistencia</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody id="tabla-alumnos-body">
                        <tr>
                            <td colspan="8" class="mensaje">Cargando alumnos...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="paginacion-contenedor">
                <span id="info-paginacion">Mostrando alumnos...</span>

                <div class="paginacion-botones">
                    <button type="button" id="btn-anterior" class="btn-paginacion">← Anterior</button>
                    <span id="pagina-actual">Página 1</span>
                    <button type="button" id="btn-siguiente" class="btn-paginacion">Siguiente →</button>
                </div>
            </div>

        </section>

        <div id="modal" class="modal">
            <div class="modal-content">
                <span id="modal-icono"></span>
                <p id="modal-mensaje"></p>
            </div>
        </div>

        <div id="modal-apoderado" class="modal-apoderado">
            <div class="modal-apoderado-contenido">
                <div class="modal-apoderado-header">
                    <h3>Registrar apoderado</h3>
                    <button type="button" id="btn-cerrar-modal-apoderado" class="btn-cerrar-modal">×</button>
                </div>

                <form id="form-apoderado">
                    <div class="grid-formulario-modal">

                        <div class="campo">
                            <label for="ap_dni">DNI</label>
                            <input type="text" id="ap_dni" maxlength="15" placeholder="Opcional">
                        </div>

                        <div class="campo">
                            <label for="ap_nombres">Nombres</label>
                            <input type="text" id="ap_nombres" maxlength="100" required>
                        </div>

                        <div class="campo">
                            <label for="ap_apellido_paterno">Apellido paterno</label>
                            <input type="text" id="ap_apellido_paterno" maxlength="80">
                        </div>

                        <div class="campo">
                            <label for="ap_apellido_materno">Apellido materno</label>
                            <input type="text" id="ap_apellido_materno" maxlength="80">
                        </div>

                        <div class="campo">
                            <label for="ap_telefono_whatsapp">WhatsApp</label>
                            <input type="text" id="ap_telefono_whatsapp" maxlength="20"
                                placeholder="Ejemplo: 51902788276" required>
                            <small>Debe ir con código de país. Ejemplo: 51902788276.</small>
                        </div>

                        <div class="campo">
                            <label for="ap_correo">Correo</label>
                            <input type="email" id="ap_correo" maxlength="120" placeholder="Opcional">
                        </div>

                    </div>

                    <div class="acciones-formulario">
                        <button type="submit" class="btn-principal">Guardar apoderado</button>
                        <button type="button" id="btn-cancelar-apoderado" class="btn-secundario">Cancelar</button>
                    </div>
                </form>
            </div>
        </div>

    </main>

</body>

</html>