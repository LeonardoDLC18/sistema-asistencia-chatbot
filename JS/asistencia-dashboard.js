document.addEventListener("DOMContentLoaded", function () {
    cargarDashboard();
});

function cargarDashboard() {
    fetch("../ConsultasSQL/obtenerDashboard.php")
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                console.error("Error en datos:", data.error);
                return;
            }

            // 📌 Actualizar métricas principales
            document.querySelector(".tarjetas .tarjeta:nth-child(1) .valor").innerText = `${data.asistencia_general}%`;

            document.querySelector(".tarjetas .tarjeta:nth-child(2) .valor").innerText = data.mayor_asistencia.aula;
            document.querySelector(".tarjetas .tarjeta:nth-child(2) small").innerText = 
                `${data.mayor_asistencia.asistencia}% de asistencia este mes`;
 
            document.querySelector(".tarjetas .tarjeta:nth-child(3) .valor").innerText = data.menor_asistencia.aula;
            document.querySelector(".tarjetas .tarjeta:nth-child(3) small").innerText = 
                `${data.menor_asistencia.asistencia}% de asistencia este mes`;

            // 📊 Actualizar gráfico de estadísticas
            const contenedorBarras = document.getElementById("contenedor-barras");
            contenedorBarras.innerHTML = ""; // Limpiar gráfico

            data.estadisticas.forEach(grado => {
                let asistencia = Math.max(0, Math.min(100, Math.round(grado.asistencia || 0))); // Asegura valores enteros entre 0-100%

                let barra = document.createElement("div");
                barra.classList.add("barras");

                // 📌 Nombre del aula encima de la barra
                let nombreAula = document.createElement("span");
                nombreAula.classList.add("nombre-aula");
                nombreAula.innerText = grado.grado;

                let barraInterna = document.createElement("div");
                barraInterna.classList.add("barra");
                barraInterna.style.height = `${asistencia * 2}px`; // 📌 AHORA la altura se calcula bien ✅

                // Si la barra es pequeña, agregar clase para mostrar porcentaje fuera
                if (asistencia < 15) {
                    barraInterna.classList.add("pequena");
                }

                let porcentaje = document.createElement("span");
                porcentaje.classList.add("porcentaje");
                porcentaje.innerText = `${asistencia}%`;

                barraInterna.appendChild(porcentaje);
                barra.appendChild(nombreAula);
                barra.appendChild(barraInterna);
                contenedorBarras.appendChild(barra);
            });

            // 📌 Ajustar tamaño del contenedor según la cantidad de barras
            let totalBarras = data.estadisticas.length;
            contenedorBarras.style.width = `${totalBarras * 80}px`; // Ajusta dinámicamente

            // 📌 Actualizar registros recientes
            const contenedorRegistros = document.querySelector(".registros");
            contenedorRegistros.innerHTML = "<h2>📌 Registros Recientes por Aula</h2>";

            data.registros.forEach(registro => {
                let registroHTML = `
                    <div class="registro">
                        <p><strong>${registro.aula}</strong> - ${Math.round(registro.asistencia)}%<br>
                        <small>Prof. ${registro.profesor}</small></p>
                        <span>${registro.hora}</span>
                    </div>`;
                contenedorRegistros.innerHTML += registroHTML;
            });
        })
        .catch(error => console.error("Error cargando dashboard:", error));
}
