document.addEventListener("DOMContentLoaded", function () {
    obtenerDetallesAula();
    cargarHistorialAsistencia();
    cargarListaEstudiantes();
});

// ✅ Alternar entre secciones de estudiantes e historial
function mostrarSeccion(seccion) {
    const seccionEstudiantes = document.getElementById("seccion-estudiantes");
    const seccionHistorial = document.getElementById("seccion-historial");

    if (seccion === "estudiantes") {
        seccionEstudiantes.classList.add("contenido-activo");
        seccionEstudiantes.classList.remove("contenido-oculto");

        seccionHistorial.classList.add("contenido-oculto");
        seccionHistorial.classList.remove("contenido-activo");
    } else {
        seccionHistorial.classList.add("contenido-activo");
        seccionHistorial.classList.remove("contenido-oculto");

        seccionEstudiantes.classList.add("contenido-oculto");
        seccionEstudiantes.classList.remove("contenido-activo");
    }

    // ✅ Actualizar el botón activo
    document.querySelectorAll(".tab").forEach(tab => tab.classList.remove("active"));
    document.querySelector(`[onclick="mostrarSeccion('${seccion}')"]`).classList.add("active");
}

// ✅ Cargar lista de estudiantes dinámicamente
function cargarListaEstudiantes() {
    const id_Aula = obtenerIdAula();
    if (!id_Aula) return;

    fetch(`../ConsultasSQL/obtenerAlumnos.php?id_Aula=${id_Aula}`)
        .then(response => response.json())
        .then(data => {
            const tbody = document.getElementById("tabla-estudiantes");
            tbody.innerHTML = "";

            if (data.error || data.length === 0) {
                tbody.innerHTML = "<tr><td colspan='5'>No hay estudiantes registrados</td></tr>";
                return;
            }

            let contador = 1;
            data.forEach(alumno => {
                let estadoClase = alumno.asistencia >= 90 ? "bueno" :
                                  alumno.asistencia >= 80 ? "regular" : "bajo";

                let fila = `
                    <tr>
                        <td>${contador++}</td>
                        <td>${alumno.nombre_completo}</td>
                        <td>${alumno.asistencia}%</td>
                        <td><span class="estado ${estadoClase}">${estadoClase.charAt(0).toUpperCase() + estadoClase.slice(1)}</span></td>
                        <td><span class="acciones">⋮</span></td>
                    </tr>`;
                tbody.innerHTML += fila;
            });
        })
        .catch(error => {
            console.error("Error cargando lista de estudiantes:", error);
            document.getElementById("tabla-estudiantes").innerHTML = "<tr><td colspan='5'>Error al cargar datos</td></tr>";
        });
}

// ✅ Filtrar historial de asistencia
function filtrarHistorial() {
    const fechaSeleccionada = document.getElementById("filtroFecha").value;
    const porcentajeSeleccionado = document.getElementById("filtroAsistencia").value;
    
    document.querySelectorAll("#tabla-historial tr").forEach(row => {
        const fecha = row.cells[0].textContent;
        const asistencia = row.cells[4].textContent.replace("%", "");
        
        row.style.display = (!fechaSeleccionada || fecha === fechaSeleccionada) &&
                           (!porcentajeSeleccionado || asistencia >= porcentajeSeleccionado) ? "" : "none";
    });
}

// ✅ Obtener ID del aula desde la URL
function obtenerIdAula() {
    const params = new URLSearchParams(window.location.search);
    return params.get("id_Aula");
}

// ✅ Cargar detalles del aula desde `obtenerAulaID.php`
function obtenerDetallesAula() {
    const id_Aula = obtenerIdAula();
    if (!id_Aula) {
        alert("⚠️ ID de aula no proporcionado.");
        return;
    }

    fetch(`../ConsultasSQL/obtenerAulaID.php?id_Aula=${id_Aula}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                alert("❌ Error: " + data.error);
                return;
            }

            document.querySelector(".encabezado h2").innerText = `Aula ${data.aula} - ${data.nivel}`;
            document.querySelector(".info-box:nth-child(1) p strong").innerText = data.aula;
            document.querySelector(".info-box:nth-child(1) span").innerText = `Profesor: ${data.profesor}`;
            document.querySelector(".info-box:nth-child(2) p strong").innerText = data.total_estudiantes;
            document.querySelector(".info-box:nth-child(3) p strong").innerText = `${data.asistencia_promedio}%`;
            document.querySelector(".info-box:nth-child(4) p strong").innerText = data.ultima_actualizacion;
        })
        .catch(error => console.error("Error cargando detalles del aula:", error));
}

function cargarHistorialAsistencia() {
    const id_Aula = obtenerIdAula();
    if (!id_Aula) return;

    fetch(`../ConsultasSQL/obtenerHistorialAsistencia.php?id_Aula=${id_Aula}`)
        .then(response => {
            if (!response.ok) {
                throw new Error("Error en la solicitud al servidor");
            }
            return response.json();
        })
        .then(data => {
            const tbody = document.getElementById("tabla-historial");
            tbody.innerHTML = "";

            if (data.error || data.length === 0) {
                tbody.innerHTML = "<tr><td colspan='7'>No hay registros</td></tr>";
                return;
            }

            data.forEach(registro => {
                let asistenciaClase = registro.asistencia_porcentaje >= 90 ? "bueno" :
                                      registro.asistencia_porcentaje >= 80 ? "regular" : "bajo";

                let fila = `
                    <tr>
                        <td>${registro.fecha}</td>
                        <td>${registro.hora}</td>
                        <td>${registro.presentes}</td>
                        <td>${registro.ausentes}</td>
                        <td><span class="estado ${asistenciaClase}">${registro.asistencia_porcentaje}%</span></td>
                        <td>${registro.profesor}</td>
                        <td><button class="btn-detalle" onclick="verDetallesAsistencia(${registro.id_Registro})">👁️</button></td>
                    </tr>`;
                tbody.innerHTML += fila;
            });
        })
        .catch(error => {
            console.error("Error cargando historial:", error);
            document.getElementById("tabla-historial").innerHTML = "<tr><td colspan='7'>Error al cargar datos</td></tr>";
        });
}



// ✅ Cargar detalles de una asistencia específica en el modal
function verDetallesAsistencia(id_Registro) {
    fetch(`../ConsultasSQL/obtenerDetalleAsistencia.php?id_Registro=${id_Registro}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                alert("❌ No se encontraron detalles.");
                return;
            }

            document.getElementById("fecha-detalle").innerText = data.fecha;
            document.getElementById("profesor-detalle").innerText = data.profesor;

            const tablaDetalle = document.getElementById("tabla-detalle");
            tablaDetalle.innerHTML = "";

            data.asistencias.forEach(asistencia => {
                let fila = `<tr>
                    <td>${asistencia.alumno}</td>
                    <td>${asistencia.estado}</td>
                    <td>${asistencia.observaciones}</td>
                </tr>`;
                tablaDetalle.innerHTML += fila;
            });

            document.getElementById("modal-detalles").style.display = "flex";
            document.body.style.overflow = "hidden";
        })
        .catch(error => console.error("Error cargando detalles:", error));
}

// ✅ Cerrar el modal
function cerrarModal() {
    document.getElementById("modal-detalles").style.display = "none";
    document.body.style.overflow = "auto";
}

// ✅ Detectar clic fuera del modal y cerrarlo
document.addEventListener("click", function (event) {
    const modal = document.getElementById("modal-detalles");
    if (event.target === modal) {
        cerrarModal();
    }
});

// ✅ Asegurar que el modal esté oculto al cargar la página
document.addEventListener("DOMContentLoaded", function () {
    document.getElementById("modal-detalles").style.display = "none";
});
