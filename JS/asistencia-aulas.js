document.addEventListener("DOMContentLoaded", function () {
    cargarCatalogos();
    cargarAulas();

    document.getElementById("btn-nueva-aula").addEventListener("click", mostrarFormularioNuevo);
    document.getElementById("btn-cancelar").addEventListener("click", limpiarFormulario);
    document.getElementById("form-aula").addEventListener("submit", guardarAula);
    document.getElementById("buscar-aula").addEventListener("input", filtrarAulas);
});

let aulas = [];

function cargarCatalogos() {
    fetch("../ConsultasSQL/aulasGestionCatalogos.php")
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                mostrarModal(data.error, false);
                return;
            }

            llenarSelect("id_Nivel", data.niveles, "id_Nivel", "nombre", "Seleccione nivel");
            llenarSelect("id_Seccion", data.secciones, "id_Seccion", "nombre", "Seleccione sección");
            llenarSelect("id_Profesor_Tutor", data.tutores, "id_Trabajador", "nombre_completo", "Sin tutor");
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

function cargarAulas() {
    fetch("../ConsultasSQL/aulasGestionListar.php")
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                mostrarModal(data.error, false);
                return;
            }

            aulas = Array.isArray(data) ? data : [];
            renderizarAulas(aulas);
        })
        .catch(error => {
            console.error("Error cargando aulas:", error);
            mostrarModal("⚠️ Error cargando aulas.", false);
        });
}

function renderizarAulas(lista) {
    const tbody = document.getElementById("tabla-aulas-body");
    tbody.innerHTML = "";

    if (!Array.isArray(lista) || lista.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" class="mensaje">No hay aulas registradas.</td></tr>`;
        return;
    }

    lista.forEach(aula => {
        const profesor = aula.profesor ? aula.profesor : "Sin asignar";

        const asistencia = aula.asistencia_promedio !== null && aula.asistencia_promedio !== undefined
            ? aula.asistencia_promedio + "%"
            : "No disponible";

        const barraAsistencia = aula.asistencia_promedio !== null && aula.asistencia_promedio !== undefined
            ? aula.asistencia_promedio + "%"
            : "0%";

        const estadoSistemaClase = aula.estado === "activo" ? "badge-activo" : "badge-inactivo";

        const row = document.createElement("tr");

        row.innerHTML = `
            <td>
                <strong>${escapeHtml(aula.aula)}</strong><br>
                <span class="subtexto">${escapeHtml(aula.nivel)}</span>
            </td>

            <td>${escapeHtml(profesor)}</td>

            <td>${escapeHtml(aula.total_estudiantes)} estudiantes</td>

            <td>
                <div class="barra-asistencia">
                    <div class="relleno" style="width: ${barraAsistencia};"></div>
                </div>
                ${escapeHtml(asistencia)}
            </td>

            <td>${escapeHtml(aula.total_estudiantes)} / ${escapeHtml(aula.capacidad_maxima)}</td>

            <td>
                <span class="badge ${obtenerClaseEstadoCapacidad(aula.estado_aula_calculado)}">
                    ${escapeHtml(aula.estado_aula_calculado)}
                </span>
            </td>

            <td>
                <span class="badge ${estadoSistemaClase}">
                    ${escapeHtml(aula.estado)}
                </span>
            </td>

            <td class="acciones-columna">
                <button type="button" class="btn-accion btn-editar" onclick="editarAula(${aula.id_Aula})">Editar</button>
                <button type="button" class="btn-accion btn-estado" onclick="cambiarEstadoAula(${aula.id_Aula}, '${aula.estado}')">
                    ${aula.estado === "activo" ? "Desactivar" : "Activar"}
                </button>
                <button type="button" class="btn-accion btn-detalles" onclick="verDetalles(${aula.id_Aula})">Detalles</button>
            </td>
        `;

        tbody.appendChild(row);
    });
}

function obtenerClaseEstadoCapacidad(estado) {
    const estadoNormalizado = String(estado || "").toLowerCase();

    if (estadoNormalizado.includes("exceso")) return "badge-exceso";
    if (estadoNormalizado.includes("lleno")) return "badge-lleno";
    if (estadoNormalizado.includes("regular")) return "badge-regular";
    if (estadoNormalizado.includes("disponible")) return "badge-disponible";
    if (estadoNormalizado.includes("sin alumnos")) return "badge-sin-alumnos";

    return "badge-regular";
}

function mostrarFormularioNuevo() {
    limpiarFormulario(false);
    document.getElementById("titulo-formulario").textContent = "Registrar nueva aula";
    document.getElementById("panel-formulario").style.display = "block";
    document.getElementById("grado").focus();
}

function editarAula(idAula) {
    const aula = aulas.find(item => parseInt(item.id_Aula) === parseInt(idAula));

    if (!aula) {
        mostrarModal("⚠️ No se encontró el aula seleccionada.", false);
        return;
    }

    document.getElementById("titulo-formulario").textContent = "Editar aula";
    document.getElementById("id_Aula").value = aula.id_Aula;
    document.getElementById("grado").value = aula.grado;
    document.getElementById("id_Nivel").value = aula.id_Nivel;
    document.getElementById("id_Seccion").value = aula.id_Seccion;
    document.getElementById("capacidad_maxima").value = aula.capacidad_maxima;
    document.getElementById("id_Profesor_Tutor").value = aula.id_Profesor_Tutor || "";

    document.getElementById("panel-formulario").style.display = "block";
    window.scrollTo({ top: 0, behavior: "smooth" });
}

function guardarAula(event) {
    event.preventDefault();

    const datos = {
        id_Aula: document.getElementById("id_Aula").value,
        grado: document.getElementById("grado").value.trim(),
        id_Nivel: document.getElementById("id_Nivel").value,
        id_Seccion: document.getElementById("id_Seccion").value,
        capacidad_maxima: document.getElementById("capacidad_maxima").value,
        id_Profesor_Tutor: document.getElementById("id_Profesor_Tutor").value
    };

    if (!datos.grado || !datos.id_Nivel || !datos.id_Seccion || !datos.capacidad_maxima) {
        mostrarModal("⚠️ Complete todos los campos obligatorios.", false);
        return;
    }

    fetch("../ConsultasSQL/aulasGestionGuardar.php", {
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
            cargarAulas();
        } else {
            mostrarModal(data.message || "No se pudo guardar el aula.", false);
        }
    })
    .catch(error => {
        console.error("Error guardando aula:", error);
        mostrarModal("⚠️ Error en la solicitud.", false);
    });
}

function cambiarEstadoAula(idAula, estadoActual) {
    const nuevoEstado = estadoActual === "activo" ? "inactivo" : "activo";
    const confirmar = confirm(`¿Desea cambiar el aula a estado ${nuevoEstado}?`);

    if (!confirmar) return;

    fetch("../ConsultasSQL/aulasGestionCambiarEstado.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify({
            id_Aula: idAula,
            estado: nuevoEstado
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            mostrarModal(data.message, true);
            cargarAulas();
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
    document.getElementById("form-aula").reset();
    document.getElementById("id_Aula").value = "";
    document.getElementById("capacidad_maxima").value = 30;
    document.getElementById("titulo-formulario").textContent = "Registrar nueva aula";

    if (ocultar) {
        document.getElementById("panel-formulario").style.display = "none";
    }
}

function filtrarAulas() {
    const texto = document.getElementById("buscar-aula").value.toLowerCase().trim();

    if (texto === "") {
        renderizarAulas(aulas);
        return;
    }

    const filtradas = aulas.filter(aula => {
        return (
            String(aula.aula || "").toLowerCase().includes(texto) ||
            String(aula.nivel || "").toLowerCase().includes(texto) ||
            String(aula.seccion || "").toLowerCase().includes(texto) ||
            String(aula.profesor || "").toLowerCase().includes(texto) ||
            String(aula.estado || "").toLowerCase().includes(texto) ||
            String(aula.estado_aula_calculado || "").toLowerCase().includes(texto)
        );
    });

    renderizarAulas(filtradas);
}

function verDetalles(id_Aula) {
    window.location.href = `asistencia-aula-detalles.php?id_Aula=${id_Aula}`;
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