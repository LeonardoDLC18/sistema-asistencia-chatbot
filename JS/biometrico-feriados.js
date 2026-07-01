document.addEventListener('DOMContentLoaded', () => {
    const fecha = document.getElementById('fecha');
    const desde = document.getElementById('desde');
    const hasta = document.getElementById('hasta');
    const descripcion = document.getElementById('descripcion');
    const btnGuardar = document.getElementById('btnGuardar');
    const btnLimpiar = document.getElementById('btnLimpiar');
  
    const anio = document.getElementById('anio');
    const mes  = document.getElementById('mes');
    const btnFiltrar = document.getElementById('btnFiltrar');
    const tbody = document.getElementById('tbody');
  
    // Inicial
    listar();

    function fmtFecha(iso) {
        if (!iso) return '-';
        const [y, m, d] = iso.split('-');
        return `${d}/${m}/${y}`;
      }      
  
    // Acciones
    btnFiltrar.addEventListener('click', listar);
    btnLimpiar.addEventListener('click', () => {
      fecha.value = '';
      desde.value = '';
      hasta.value = '';
      descripcion.value = '';
      fecha.focus();
    });
  
    btnGuardar.addEventListener('click', async () => {
      // Prioridad al rango si hay ambos
      const tieneFecha = !!fecha.value.trim();
      const tieneRango = !!desde.value.trim() && !!hasta.value.trim();
  
      if (!tieneFecha && !tieneRango) {
        alert('Ingrese una fecha o un rango (desde y hasta).');
        return;
      }
      if (tieneRango) {
        const d1 = new Date(desde.value);
        const d2 = new Date(hasta.value);
        if (d2 < d1) { alert('El rango es inválido (hasta antes que desde).'); return; }
      }
  
      btnGuardar.disabled = true;
  
      try {
        const fd = new FormData();
        if (tieneRango) { fd.append('desde', desde.value); fd.append('hasta', hasta.value); }
        else { fd.append('fecha', fecha.value); }
        if (descripcion.value.trim()) fd.append('descripcion', descripcion.value.trim());
  
        const r = await fetch('../ConsultasSQL/biometrico/crearFeriado.php', { method: 'POST', body: fd });
        const j = await r.json();
  
        if (j.error) {
          alert('❌ ' + j.error);
        } else {
          alert('✅ Feriado(s) guardado(s)');
          // refrescar listado con el mes/año actuales
          listar();
          // limpiar campos
          fecha.value = ''; desde.value = ''; hasta.value = ''; // mantener desc si quieres
        }
      } catch (e) {
        console.error(e);
        alert('❌ Error de red o servidor');
      } finally {
        btnGuardar.disabled = false;
      }
    });
  
    async function listar() {
      tbody.innerHTML = `<tr><td colspan="3" class="muted">Cargando...</td></tr>`;
      try {
        const url = new URL('../ConsultasSQL/biometrico/listarFeriados.php', location.href);
        if (anio.value) url.searchParams.set('anio', anio.value);
        if (mes.value)  url.searchParams.set('mes', mes.value);
  
        const r = await fetch(url.toString());
        const data = await r.json();
  
        if (Array.isArray(data) && data.length) {
          tbody.innerHTML = '';
          data.forEach(f => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
              <td>${f.fecha}</td>
              <td>${f.descripcion || ''}</td>
              <td class="right">
                <button class="btn-eliminar" data-id="${f.id_Feriado}">Eliminar</button>
              </td>`;
            tbody.appendChild(tr);
          });
  
          // Bind eliminar
          tbody.querySelectorAll('.btn-eliminar').forEach(btn => {
            btn.addEventListener('click', async () => {
              if (!confirm('¿Eliminar feriado?')) return;
              btn.disabled = true;
              try {
                const fd = new FormData();
                fd.append('id_feriado', btn.dataset.id);
                const r2 = await fetch('../ConsultasSQL/biometrico/eliminarFeriado.php', { method: 'POST', body: fd });
                const j2 = await r2.json();
                if (j2.error) {
                  alert('❌ ' + j2.error);
                  btn.disabled = false;
                } else {
                  listar();
                }
              } catch (e) {
                console.error(e);
                alert('❌ Error de red o servidor');
                btn.disabled = false;
              }
            });
          });
  
        } else {
          tbody.innerHTML = `<tr><td colspan="3" class="muted">Sin feriados para el filtro.</td></tr>`;
        }
      } catch (e) {
        console.error(e);
        tbody.innerHTML = `<tr><td colspan="3" class="muted">❌ Error de red o servidor.</td></tr>`;
      }
    }
  });
  