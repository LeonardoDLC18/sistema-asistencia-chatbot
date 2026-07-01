document.addEventListener("DOMContentLoaded", function () {
    cargarAulas();

    document.getElementById("cargar-alumnos").addEventListener("click", cargarAlumnos);
    document.getElementById("form-asistencia").addEventListener("submit", registrarAsistencia);
});



// ✅ Cargar aulas
function cargarAulas() {
    fetch("../ConsultasSQL/obtenerAulas.php")
        .then(response => response.json())
        .then(data => {
            let select = document.getElementById("select-aula");
            select.innerHTML = '<option value="">Seleccione un aula...</option>';
            data.forEach(aula => {
                select.innerHTML += `<option value="${aula.id_Aula}">${aula.aula} (${aula.nivel})</option>`;
            });
        })
        .catch(error => console.error("Error cargando aulas:", error));
}

// ✅ Cargar alumnos según aula seleccionada
function cargarAlumnos() {
    const id_Aula = document.getElementById("select-aula").value;
    if (!id_Aula) {
        alert("Seleccione un aula.");
        return;
    }

    fetch(`../ConsultasSQL/obtenerAlumnos.php?id_Aula=${id_Aula}`)
        .then(response => response.json())
        .then(data => {
            const tbody = document.getElementById("tabla-alumnos");
            tbody.innerHTML = "";

            if (data.length === 0) {
                tbody.innerHTML = `<tr><td colspan="3" class="mensaje">❌ No hay alumnos en esta aula.</td></tr>`;
                document.querySelector(".lista-alumnos").style.display = "none";
                document.querySelector("#form-asistencia button").style.display = "none";
                return;
            }

            data.forEach(alumno => {
                let row = `
                    <tr>
                        <td>${alumno.nombre_completo}</td>
                        <td>
                            <select name="estado-${alumno.id_Alumno}">
                                <option value="Presente">Presente</option>
                                <option value="Ausente">Ausente</option>
                                <option value="Tarde">Tarde</option>
                            </select>
                        </td>
                        <td><input type="text" name="observaciones-${alumno.id_Alumno}"></td>
                    </tr>`;
                tbody.innerHTML += row;
            });

            // ✅ Mostrar la tabla y el botón cuando los alumnos se cargan correctamente
            document.querySelector(".lista-alumnos").style.display = "block";
            document.querySelector("#form-asistencia button").style.display = "block";
        })
        .catch(error => console.error("Error cargando alumnos:", error));
}

// ✅ Registrar asistencia
function registrarAsistencia(event) {
    event.preventDefault();

    const id_Aula = document.getElementById("select-aula").value;

    if (!id_Aula) {
        mostrarModal("⚠️ Seleccione un aula antes de registrar la asistencia.", false);
        return;
    }

    let asistencias = [];
    document.querySelectorAll("#tabla-alumnos tr").forEach(row => {
        const id_Alumno = row.querySelector("select").name.split("-")[1];
        const estado = row.querySelector("select").value;
        const observaciones = row.querySelector("input").value.trim();

        asistencias.push({
            id_Alumno: id_Alumno,
            estado: estado,
            observaciones: observaciones === "" ? null : observaciones
        });
    });

    fetch("../ConsultasSQL/guardarAsistencia.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify({
            id_Aula: id_Aula,
            asistencias: asistencias
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            mostrarModal("✅ ¡Asistencia registrada con éxito!", true);
        } else {
            mostrarModal(data.message, false);
        }
    })
    .catch(error => console.error("Error en la solicitud:", error));
}

// ✅ Mostrar modal de confirmación
function mostrarModal(mensaje, success) {
    const modal = document.getElementById("modal");
    const modalMensaje = document.getElementById("modal-mensaje");
    const modalIcono = document.getElementById("modal-icono");

    modalMensaje.textContent = mensaje;
    modalIcono.textContent = success ? "✅" : "⚠️"; 

    modal.style.display = "flex";

    setTimeout(() => {
        modal.style.display = "none";
        if (success) location.reload(); // Solo recargar si fue exitoso
    }, 3000);
}