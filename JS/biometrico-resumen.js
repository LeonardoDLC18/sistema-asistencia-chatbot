document.addEventListener('DOMContentLoaded', () => { 
  const selMes = document.getElementById('mes');
  const selAnio = document.getElementById('anio');
  const selDoc = document.getElementById('docente');
  const btnCargar = document.getElementById('btnCargar');
  const btnExport = document.getElementById('btnExport');
  const cont = document.getElementById('contenedorTabla');

  // Cargar profesores y luego el resumen inicial
  cargarProfesores().then(cargar);

  btnCargar.addEventListener('click', cargar);

  btnExport.addEventListener('click', () => {
    const mes = selMes.value;
    const anio = selAnio.value;
    const id = selDoc.value;

    const url = new URL('../ConsultasSQL/biometrico/exportarResumen.php', location.href);
    url.searchParams.set('mes', mes);
    url.searchParams.set('anio', anio);
    if (id) url.searchParams.set('id_trabajador', id);

    window.location.href = url.toString();
  });

  async function cargarProfesores() {
    selDoc.innerHTML = '';
    const op0 = document.createElement('option');
    op0.value = '';
    op0.textContent = '(Todos)';
    selDoc.appendChild(op0);

    try {
      const r = await fetch('../ConsultasSQL/obtenerProfesores.php');
      const data = await r.json();
      data.forEach(p => {
        const op = document.createElement('option');
        op.value = p.id_Trabajador;
        op.textContent = `${p.nombre} ${p.apellido_paterno} ${p.apellido_materno}`;
        selDoc.appendChild(op);
      });
    } catch (e) {
      console.error('Error obteniendo profesores', e);
    }
  }

  function pill(estado) {
    if (!estado) return '-';
    return `<span class="pill ${estado}">${estado}</span>`;
  }

  async function cargar() {
    const mes = selMes.value;
    const anio = selAnio.value;
    const id = selDoc.value;

    cont.innerHTML = `<p class="muted">Cargando...</p>`;

    const url = new URL('../ConsultasSQL/biometrico/obtenerResumenMensual.php', location.href);
    url.searchParams.set('mes', mes);
    url.searchParams.set('anio', anio);
    if (id) url.searchParams.set('id_trabajador', id);

    try {
      const resp = await fetch(url.toString());
      const data = await resp.json();
      if (data.error) {
        cont.innerHTML = `<p class="muted">❌ ${data.error}</p>`;
        return;
      }

      if (id) {
        renderIndividual(data);
      } else {
        renderTotales(data);
      }
    } catch (e) {
      cont.innerHTML = `<p class="muted">❌ Error de red o servidor</p>`;
      console.error(e);
    }
  }

  function fmtFecha(iso) {
    if (!iso) return '-';
    const [y, m, d] = iso.split('-');
    return `${d}/${m}/${y}`;
  }

  function renderIndividual(data) {
    const h = [];
    h.push(`<h3>${data.docente.nombre} — ${fmtFecha(data.periodo.desde)} a ${fmtFecha(data.periodo.hasta)}</h3>`);
    h.push(`<div class="table-wrap"><table>
      <thead><tr>
        <th>Fecha</th><th>Ingreso</th><th>Salida</th><th>Estado</th><th class="right">Min.</th><th class="right">Descuento</th>
      </tr></thead><tbody>`);

    data.dias.forEach(d => {
      h.push(`<tr>
        <td>${fmtFecha(d.fecha)} (${d.dow})</td>
        <td>${d.ingreso ?? '-'}</td>
        <td>${d.salida ?? '-'}</td>
        <td>${pill(d.estado_final)}</td>
        <td class="right">${d.min_final}</td>
        <td class="right">S/ ${Number(d.descuento_final).toFixed(2)}</td>
      </tr>`);
    });

    h.push(`</tbody></table></div>`);
    h.push(`<div class="totales">
      <div>Min. tardanza: ${data.totales.minutos_tardanza}</div>
      <div>Faltas: ${data.totales.faltas}</div>
      <div>Monto: S/ ${Number(data.totales.monto).toFixed(2)}</div>
    </div>`);

    cont.innerHTML = h.join('');
  }

  function renderTotales(data) {
    // Calcular totales globales (todos los docentes)
    let sumMin = 0, sumFal = 0, sumMonto = 0;
    (data.lista || []).forEach(x => {
      sumMin   += Number(x.totales.minutos_tardanza || 0);
      sumFal   += Number(x.totales.faltas || 0);
      sumMonto += Number(x.totales.monto || 0);
    });

    const h = [];
    h.push(`<h3>Periodo: ${fmtFecha(data.periodo.desde)} a ${fmtFecha(data.periodo.hasta)}</h3>`);
    h.push(`<div class="table-wrap"><table>
      <thead><tr>
        <th>Docente</th><th class="right">Min. tardanza</th><th class="right">Faltas</th><th class="right">Monto</th>
      </tr></thead><tbody>`);

    data.lista.forEach(x => {
      h.push(`<tr>
        <td>${x.docente.nombre}</td>
        <td class="right">${x.totales.minutos_tardanza}</td>
        <td class="right">${x.totales.faltas}</td>
        <td class="right">S/ ${Number(x.totales.monto).toFixed(2)}</td>
      </tr>`);
    });

    h.push(`</tbody></table></div>`);

    // Bloque de totales globales (igual estilo que individual)
    h.push(`<div class="totales">
      <div>Min. tardanza: ${sumMin}</div>
      <div>Faltas: ${sumFal}</div>
      <div>Monto: S/ ${sumMonto.toFixed(2)}</div>
    </div>`);

    cont.innerHTML = h.join('');
  }

  // ------- Permisos -------
  const btnPermiso = document.getElementById('btnPermiso');
  const modalPermiso = document.getElementById('modalPermiso');
  const btnCerrarPermiso = document.getElementById('btnCerrarPermiso');
  const btnCancelarPermiso = document.getElementById('btnCancelarPermiso');
  const btnGuardarPermiso = document.getElementById('btnGuardarPermiso');

  const selPermDoc = document.getElementById('perm_docente');
  const selPermTipo = document.getElementById('perm_tipo');
  const inpPermFecha = document.getElementById('perm_fecha');
  const inpPermMin = document.getElementById('perm_minutos');
  const inpPermDesde = document.getElementById('perm_desde');
  const inpPermHasta = document.getElementById('perm_hasta');
  const inpPermComentario = document.getElementById('perm_comentario');

  const wrapFecha = document.getElementById('wrap_fecha');
  const wrapMinutos = document.getElementById('wrap_minutos');
  const wrapDesde = document.getElementById('wrap_desde');
  const wrapHasta = document.getElementById('wrap_hasta');
  const tbodyPermisos = document.getElementById('tbodyPermisos');

  function openPermisosModal() {
    // llenar docentes (igual que en filtros)
    selPermDoc.innerHTML = '';
    [...document.getElementById('docente').options].forEach(o => {
      if (o.value === '') return; // omitir (Todos)
      const op = document.createElement('option');
      op.value = o.value; op.textContent = o.textContent;
      selPermDoc.appendChild(op);
    });
    // preseleccionar docente actual si hay
    const current = document.getElementById('docente').value;
    if (current) selPermDoc.value = current;

    // reset campos
    selPermTipo.value = 'MINUTOS';
    inpPermFecha.value = ''; inpPermMin.value = '';
    inpPermDesde.value = ''; inpPermHasta.value = ''; inpPermComentario.value = '';

    applyTipoUI();
    modalPermiso.style.display = 'flex';

    // cargar permisos del periodo (si hay docente seleccionado)
    loadPermisosListado();
  }

  function closePermisosModal() {
    modalPermiso.style.display = 'none';
  }

  // LICENCIA_DIA → día único; ocultar rangos
  function applyTipoUI() {
    const tipo = selPermTipo.value;
    if (tipo === 'MINUTOS') {
      wrapFecha.style.display = '';
      wrapMinutos.style.display = '';
    } else { // LICENCIA_DIA (día único)
      wrapFecha.style.display = '';
      wrapMinutos.style.display = 'none';
    }
    wrapDesde.style.display = 'none';
    wrapHasta.style.display = 'none';
  }

  async function loadPermisosListado() {
    const id = selPermDoc.value;
    const mes = document.getElementById('mes').value;
    const anio = document.getElementById('anio').value;

    if (!id) {
      tbodyPermisos.innerHTML = `<tr><td colspan="5" class="muted">Seleccione un docente</td></tr>`;
      return;
    }
    try {
      const url = new URL('../ConsultasSQL/biometrico/listarPermisos.php', location.href);
      url.searchParams.set('id_trabajador', id);
      url.searchParams.set('mes', mes);
      url.searchParams.set('anio', anio);

      const r = await fetch(url.toString());
      const data = await r.json();

      if (!Array.isArray(data) || data.length === 0) {
        tbodyPermisos.innerHTML = `<tr><td colspan="5" class="muted">Sin permisos en el periodo</td></tr>`;
        return;
      }
      tbodyPermisos.innerHTML = '';
      data.forEach(p => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${fmtFecha(p.fecha)}</td>
          <td>${p.tipo}</td>
          <td>${p.minutos ?? 0}</td>
          <td>${p.comentario ?? ''}</td>
          <td class="right">
            <button class="btn-secundario btn-eliminar-perm" data-id="${p.id_Permiso}">Eliminar</button>
          </td>`;
        tbodyPermisos.appendChild(tr);
      });

      tbodyPermisos.querySelectorAll('.btn-eliminar-perm').forEach(b => {
        b.addEventListener('click', async () => {
          if (!confirm('¿Eliminar permiso?')) return;
          const fd = new FormData();
          fd.append('id_permiso', b.dataset.id);
          const r2 = await fetch('../ConsultasSQL/biometrico/eliminarPermiso.php', { method:'POST', body:fd });
          const j2 = await r2.json();
          if (j2.error) { alert(j2.error); return; }
          await loadPermisosListado();
          const filtroId = document.getElementById('docente').value;
          if (filtroId && filtroId === selPermDoc.value) {
            document.getElementById('btnCargar').click();
          }
        });
      });
    } catch (e) {
      console.error(e);
      tbodyPermisos.innerHTML = `<tr><td colspan="5" class="muted">Error cargando permisos</td></tr>`;
    }
  }

  async function guardarPermiso() {
    const id = selPermDoc.value;
    const tipo = selPermTipo.value;

    if (!id) { alert('Seleccione un docente'); return; }

    const fd = new FormData();
    fd.append('id_trabajador', id);
    fd.append('tipo', tipo);

    if (tipo === 'MINUTOS') {
      if (!inpPermFecha.value) { alert('Seleccione la fecha'); return; }
      const min = parseInt(inpPermMin.value || '0', 10);
      if (!Number.isFinite(min) || min < 0 || min > 59) { alert('Ingrese minutos entre 0 y 59'); return; }
      fd.append('fecha', inpPermFecha.value);
      fd.append('minutos', String(min));
    } else {
      if (!inpPermFecha.value) { alert('Seleccione la fecha'); return; }
      fd.append('fecha', inpPermFecha.value);
    }

    if (inpPermComentario.value.trim()) fd.append('comentario', inpPermComentario.value.trim());

    try {
      const r = await fetch('../ConsultasSQL/biometrico/crearPermiso.php', { method:'POST', body:fd });
      const j = await r.json();
      if (j.error) { alert('❌ ' + j.error); return; }
      alert('✅ Permiso guardado');
      await loadPermisosListado();

      const filtroId = document.getElementById('docente').value;
      if (filtroId && filtroId === id) {
        document.getElementById('btnCargar').click();
      }
    } catch (e) {
      console.error(e);
      alert('❌ Error de red o servidor');
    }
  }
  
  btnPermiso.addEventListener('click', () => { openPermisosModal(); });
  btnCerrarPermiso.addEventListener('click', closePermisosModal);
  btnCancelarPermiso.addEventListener('click', closePermisosModal);
  selPermTipo.addEventListener('change', applyTipoUI);
  btnGuardarPermiso.addEventListener('click', guardarPermiso);
});
