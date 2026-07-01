document.addEventListener("DOMContentLoaded", function () {
    cargarCatalogos();
    cargarAlumnos();

    document.getElementById("btn-nuevo-alumno").addEventListener("click", mostrarFormularioNuevo);
    document.getElementById("btn-cancelar").addEventListener("click", limpiarFormulario);
    document.getElementById("form-alumno").addEventListener("submit", guardarAlumno);

    document.getElementById("buscar-alumno").addEventListener("input", buscarAlumnosConEspera);

    document.getElementById("btn-anterior").addEventListener("click", function () {
        if (paginaActual > 1) {
            paginaActual--;
            cargarAlumnos();
        }
    });

    document.getElementById("btn-siguiente").addEventListener("click", function () {
        if (paginaActual < totalPaginas) {
            paginaActual++;
            cargarAlumnos();
        }
    });

    document.getElementById("btn-abrir-modal-apoderado").addEventListener("click", abrirModalApoderado);
    document.getElementById("btn-cerrar-modal-apoderado").addEventListener("click", cerrarModalApoderado);
    document.getElementById("btn-cancelar-apoderado").addEventListener("click", cerrarModalApoderado);
    document.getElementById("form-apoderado").addEventListener("submit", guardarApoderadoRapido);

    document.getElementById("modal-apoderado").addEventListener("click", function (event) {
        if (event.target === this) {
            cerrarModalApoderado();
        }
    });
});

let alumnos = [];
let paginaActual = 1;
let totalPaginas = 1;
let totalRegistros = 0;
const limitePorPagina = 20;
let temporizadorBusqueda = null;

function cargarCatalogos(idApoderadoSeleccionado = "") {
    fetch("../ConsultasSQL/alumnosGestionCatalogos.php")
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                mostrarModal(data.error, false);
                return;
            }

            llenarSelect("id_Aula", data.aulas, "id_Aula", "aula", "Seleccione aula");
            llenarSelect("id_Apoderado", data.apoderados, "id_Apoderado", "apoderado", "Sin apoderado vinculado");

            if (idApoderadoSeleccionado !== "") {
                document.getElementById("id_Apoderado").value = idApoderadoSeleccionado;
            }
        })
        .catch(error => {
            console.error("Error cargando catálogos:", error);
            mostrarModal("⚠️ Error cargando catálogos.", false);
        });
}

function llenarSelect(idSelect, data, valueKey, textKey, textoInicial) {
    const select = document.getElementById(idSelect);
    select.innerHTML = `<option value="">${textoInicial}</option>`;

    if (!Array.isArray(data)) return;

    data.forEach(item => {
        const option = document.createElement("option");
        option.value = item[valueKey];
        option.textContent = item[textKey];
        select.appendChild(option);
    });
}

function cargarAlumnos() {
    const q = document.getElementById("buscar-alumno").value.trim();

    const params = new URLSearchParams({
        q: q,
        pagina: paginaActual,
        limite: limitePorPagina
    });

    fetch(`../ConsultasSQL/alumnosGestionListar.php?${params.toString()}`)
        .then(response => response.json())
        .then(data => {
            if (data.error || data.success === false) {
                mostrarModal(data.error || "No se pudo cargar alumnos.", false);
                return;
            }

            alumnos = Array.isArray(data.data) ? data.data : [];
            paginaActual = parseInt(data.pagina || 1);
            totalPaginas = parseInt(data.total_paginas || 1);
            totalRegistros = parseInt(data.total || 0);

            renderizarAlumnos(alumnos);
            renderizarPaginacion();
        })
        .catch(error => {
            console.error("Error cargando alumnos:", error);
            mostrarModal("⚠️ Error cargando alumnos.", false);
        });
}

function renderizarAlumnos(lista) {
    const tbody = document.getElementById("tabla-alumnos-body");
    tbody.innerHTML = "";

    if (!Array.isArray(lista) || lista.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" class="mensaje">No hay alumnos registrados.</td></tr>`;
        return;
    }

    lista.forEach(alumno => {
        const asistencia = alumno.asistencia_promedio !== null && alumno.asistencia_promedio !== undefined
            ? alumno.asistencia_promedio + "%"
            : "0%";

        const barraAsistencia = alumno.asistencia_promedio !== null && alumno.asistencia_promedio !== undefined
            ? alumno.asistencia_promedio + "%"
            : "0%";

        const estadoClase = alumno.estado === "activo" ? "badge-activo" : "badge-inactivo";

        const row = document.createElement("tr");

        row.innerHTML = `
            <td><span class="codigo">${escapeHtml(alumno.id_Alumno)}</span></td>

            <td>
                <strong>${escapeHtml(alumno.nombre_completo)}</strong><br>
                <span class="subtexto">${escapeHtml(alumno.codigo_estudiante || "Sin código")}</span>
            </td>

            <td>${escapeHtml(alumno.dni || "Sin DNI")}</td>

            <td>
                <strong>${escapeHtml(alumno.aula || "Sin aula")}</strong><br>
                <span class="subtexto">${escapeHtml(alumno.nivel || "")}</span>
            </td>

            <td>${escapeHtml(alumno.apoderado_principal || "Sin apoderado")}</td>

            <td>
                <div class="barra-asistencia">
                    <div class="relleno" style="width: ${barraAsistencia};"></div>
                </div>
                ${escapeHtml(asistencia)}
            </td>

            <td>
                <span class="badge ${estadoClase}">${escapeHtml(alumno.estado)}</span>
            </td>

            <td class="acciones-columna">
                <button type="button" class="btn-accion btn-editar" onclick="editarAlumno('${alumno.id_Alumno}')">Editar</button>
                <button type="button" class="btn-accion btn-estado" onclick="cambiarEstadoAlumno('${alumno.id_Alumno}', '${alumno.estado}')">
                    ${alumno.estado === "activo" ? "Desactivar" : "Activar"}
                </button>
            </td>
        `;

        tbody.appendChild(row);
    });
}

function renderizarPaginacion() {
    const info = document.getElementById("info-paginacion");
    const paginaTexto = document.getElementById("pagina-actual");
    const btnAnterior = document.getElementById("btn-anterior");
    const btnSiguiente = document.getElementById("btn-siguiente");

    const inicio = totalRegistros === 0 ? 0 : ((paginaActual - 1) * limitePorPagina) + 1;
    const fin = Math.min(paginaActual * limitePorPagina, totalRegistros);

    info.textContent = `Mostrando ${inicio} - ${fin} de ${totalRegistros} alumnos`;
    paginaTexto.textContent = `Página ${paginaActual} de ${totalPaginas}`;

    btnAnterior.disabled = paginaActual <= 1;
    btnSiguiente.disabled = paginaActual >= totalPaginas;
}

function buscarAlumnosConEspera() {
    clearTimeout(temporizadorBusqueda);

    temporizadorBusqueda = setTimeout(() => {
        paginaActual = 1;
        cargarAlumnos();
    }, 400);
}

function mostrarFormularioNuevo() {
    limpiarFormulario(false);
    document.getElementById("titulo-formulario").textContent = "Registrar nuevo alumno";
    document.getElementById("panel-formulario").style.display = "block";
    document.getElementById("dni").focus();
}

function editarAlumno(idAlumno) {
    const alumno = alumnos.find(item => String(item.id_Alumno) === String(idAlumno));

    if (!alumno) {
        mostrarModal("⚠️ No se encontró el alumno seleccionado.", false);
        return;
    }

    document.getElementById("titulo-formulario").textContent = "Editar alumno";

    document.getElementById("id_Alumno").value = alumno.id_Alumno;
    document.getElementById("dni").value = alumno.dni || "";
    document.getElementById("codigo_estudiante").value = alumno.codigo_estudiante || "";
    document.getElementById("id_Aula").value = alumno.id_Aula || "";

    document.getElementById("nombre1").value = alumno.nombre1 || "";
    document.getElementById("nombre2").value = alumno.nombre2 || "";
    document.getElementById("apellido_paterno").value = alumno.apellido_paterno || "";
    document.getElementById("apellido_materno").value = alumno.apellido_materno || "";
    document.getElementById("genero").value = alumno.genero || "";
    document.getElementById("fecha_nacimiento").value = alumno.fecha_nacimiento || "";

    document.getElementById("id_Apoderado").value = alumno.id_Apoderado_Principal || "";
    document.getElementById("parentesco").value = alumno.parentesco_principal || "apoderado";

    document.getElementById("panel-formulario").style.display = "block";
    window.scrollTo({ top: 0, behavior: "smooth" });
}

function guardarAlumno(event) {
    event.preventDefault();

    const datos = {
        id_Alumno: document.getElementById("id_Alumno").value,
        dni: document.getElementById("dni").value.trim(),
        codigo_estudiante: document.getElementById("codigo_estudiante").value.trim(),
        id_Aula: document.getElementById("id_Aula").value,

        nombre1: document.getElementById("nombre1").value.trim(),
        nombre2: document.getElementById("nombre2").value.trim(),
        apellido_paterno: document.getElementById("apellido_paterno").value.trim(),
        apellido_materno: document.getElementById("apellido_materno").value.trim(),
        genero: document.getElementById("genero").value,
        fecha_nacimiento: document.getElementById("fecha_nacimiento").value,

        id_Apoderado: document.getElementById("id_Apoderado").value,
        parentesco: document.getElementById("parentesco").value
    };

    if (!datos.nombre1 || !datos.apellido_paterno || !datos.apellido_materno || !datos.genero || !datos.fecha_nacimiento || !datos.id_Aula) {
        mostrarModal("⚠️ Complete los campos obligatorios.", false);
        return;
    }

    fetch("../ConsultasSQL/alumnosGestionGuardar.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify(datos)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            mostrarModal(data.message, true);
            limpiarFormulario();
            cargarAlumnos();
            cargarCatalogos();
        } else {
            mostrarModal(data.message || "No se pudo guardar el alumno.", false);
        }
    })
    .catch(error => {
        console.error("Error guardando alumno:", error);
        mostrarModal("⚠️ Error en la solicitud.", false);
    });
}

function cambiarEstadoAlumno(idAlumno, estadoActual) {
    const nuevoEstado = estadoActual === "activo" ? "inactivo" : "activo";

    if (!confirm(`¿Desea cambiar el alumno a estado ${nuevoEstado}?`)) return;

    fetch("../ConsultasSQL/alumnosGestionCambiarEstado.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify({
            id_Alumno: idAlumno,
            estado: nuevoEstado
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            mostrarModal(data.message, true);
            cargarAlumnos();
        } else {
            mostrarModal(data.message || "No se pudo actualizar el estado.", false);
        }
    })
    .catch(error => {
        console.error("Error cambiando estado:", error);
        mostrarModal("⚠️ Error en la solicitud.", false);
    });
}

function limpiarFormulario(ocultar = true) {
    document.getElementById("form-alumno").reset();
    document.getElementById("id_Alumno").value = "";
    document.getElementById("codigo_estudiante").value = "";
    document.getElementById("parentesco").value = "apoderado";
    document.getElementById("titulo-formulario").textContent = "Registrar nuevo alumno";

    if (ocultar) {
        document.getElementById("panel-formulario").style.display = "none";
    }
}

function abrirModalApoderado() {
    document.getElementById("form-apoderado").reset();
    document.getElementById("modal-apoderado").style.display = "flex";
    document.body.classList.add("modal-abierto");
    document.getElementById("ap_nombres").focus();
}

function cerrarModalApoderado() {
    document.getElementById("modal-apoderado").style.display = "none";
    document.body.classList.remove("modal-abierto");
    document.getElementById("form-apoderado").reset();
}

function guardarApoderadoRapido(event) {
    event.preventDefault();

    const datos = {
        dni: document.getElementById("ap_dni").value.trim(),
        nombres: document.getElementById("ap_nombres").value.trim(),
        apellido_paterno: document.getElementById("ap_apellido_paterno").value.trim(),
        apellido_materno: document.getElementById("ap_apellido_materno").value.trim(),
        telefono_whatsapp: document.getElementById("ap_telefono_whatsapp").value.trim(),
        correo: document.getElementById("ap_correo").value.trim()
    };

    if (!datos.nombres || !datos.telefono_whatsapp) {
        mostrarModal("⚠️ Ingrese nombres y número de WhatsApp del apoderado.", false);
        return;
    }

    fetch("../ConsultasSQL/apoderadosRapidoGuardar.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify(datos)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            mostrarModal(data.message, true);

            cerrarModalApoderado();

            cargarCatalogos(data.id_Apoderado);
        } else {
            mostrarModal(data.message || "No se pudo registrar el apoderado.", false);
        }
    })
    .catch(error => {
        console.error("Error registrando apoderado:", error);
        mostrarModal("⚠️ Error en la solicitud.", false);
    });
}

function mostrarModal(mensaje, success) {
    const modal = document.getElementById("modal");
    const modalMensaje = document.getElementById("modal-mensaje");
    const modalIcono = document.getElementById("modal-icono");

    modalMensaje.textContent = mensaje;
    modalIcono.textContent = success ? "✅" : "⚠️";

    modal.style.display = "flex";

    setTimeout(() => {
        modal.style.display = "none";
    }, 2500);
}

function escapeHtml(texto) {
    const div = document.createElement("div");
    div.textContent = texto ?? "";
    return div.innerHTML;
}