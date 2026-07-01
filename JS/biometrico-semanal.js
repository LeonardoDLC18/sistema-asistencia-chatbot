document.addEventListener('DOMContentLoaded', () => {
  const inpSemana = document.getElementById('semana');
  const selDoc = document.getElementById('docente');
  const btnCargar = document.getElementById('btnCargar');
  const cont = document.getElementById('contenedorTabla');

  // Set default week (current ISO week)
  inpSemana.value = getCurrentWeekValue();

  // Cargar docentes
  cargarProfesores();

  btnCargar.addEventListener('click', cargar);

  function getCurrentWeekValue() {
    const d = new Date();
    return dateToWeekValue(d);
  }

  function dateToWeekValue(date) {
    const d = new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()));
    const dayNum = d.getUTCDay() || 7;
    d.setUTCDate(d.getUTCDate() + 4 - dayNum);
    const yearStart = new Date(Date.UTC(d.getUTCFullYear(),0,1));
    const weekNo = Math.ceil((((d - yearStart) / 86400000) + 1) / 7);
    const year = d.getUTCFullYear();
    return `${year}-W${String(weekNo).padStart(2, '0')}`;
  }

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

  function parseWeekValue(val) {
    // formato "YYYY-Www"
    const m = /^(\d{4})-W(\d{2})$/.exec(val || '');
    if (!m) return null;
    return { anio: parseInt(m[1], 10), semana: parseInt(m[2], 10) };
  }

  function fmtFecha(iso) {
    if (!iso) return '-';
    const [y, m, d] = iso.split('-');
    return `${d}/${m}/${y}`;
  }
  function pill(estado) {
    if (!estado) return '-';
    return `<span class="pill ${estado}">${estado}</span>`;
  }

  async function cargar() {
    const wk = parseWeekValue(inpSemana.value);
    if (!wk) {
      cont.innerHTML = `<p class="muted">Seleccione una semana válida</p>`;
      return;
    }
    const id = selDoc.value;

    const url = new URL('../ConsultasSQL/biometrico/obtenerResumenSemanal.php', location.href);
    url.searchParams.set('anio', wk.anio);
    url.searchParams.set('semana', wk.semana);
    if (id) url.searchParams.set('id_trabajador', id);

    cont.innerHTML = `<p class="muted">Cargando...</p>`;
    try {
      const resp = await fetch(url.toString());
      const data = await resp.json();
      if (data.error) {
        cont.innerHTML = `<p class="muted">❌ ${data.error}</p>`;
        return;
      }
      if (id) renderIndividual(data);
      else renderTotales(data);
    } catch (e) {
      console.error(e);
      cont.innerHTML = `<p class="muted">❌ Error de red o servidor</p>`;
    }
  }

  // ========== Render Individual ==========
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

  // ========== Render Totales (Todos) ==========
  function renderTotales(data) {
    let sumMin=0, sumFal=0, sumMonto=0;
    (data.lista || []).forEach(x => {
      sumMin   += Number(x.totales.minutos_tardanza || 0);
      sumFal   += Number(x.totales.faltas || 0);
      sumMonto += Number(x.totales.monto || 0);
    });

    const h = [];
    h.push(`<h3>Semana: ${fmtFecha(data.periodo.desde)} a ${fmtFecha(data.periodo.hasta)}</h3>`);
    h.push(`<div class="table-wrap"><table>
      <thead><tr>
        <th>Docente</th><th class="right">Min. tardanza</th><th class="right">Faltas</th><th class="right">Monto</th>
      </tr></thead><tbody>`);

    (data.lista || []).forEach(x => {
      h.push(`<tr>
        <td>${x.docente.nombre}</td>
        <td class="right">${x.totales.minutos_tardanza}</td>
        <td class="right">${x.totales.faltas}</td>
        <td class="right">S/ ${Number(x.totales.monto).toFixed(2)}</td>
      </tr>`);
    });

    h.push(`</tbody></table></div>`);
    h.push(`<div class="totales">
      <div>Min. tardanza: ${sumMin}</div>
      <div>Faltas: ${sumFal}</div>
      <div>Monto: S/ ${sumMonto.toFixed(2)}</div>
    </div>`);
    cont.innerHTML = h.join('');
  }
});
