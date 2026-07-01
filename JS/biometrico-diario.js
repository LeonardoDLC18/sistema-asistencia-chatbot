document.addEventListener('DOMContentLoaded', () => {
    const inpFecha = document.getElementById('fecha');
    const btnCargar = document.getElementById('btnCargar');
    const btnExport = document.getElementById('btnExport');
    const cont = document.getElementById('contenedorTabla');
  
    const kP   = document.getElementById('kP');
    const kT   = document.getElementById('kT');
    const kF   = document.getElementById('kF');
    const kLIC = document.getElementById('kLIC');
    const kFER = document.getElementById('kFER');
    const kNL  = document.getElementById('kNL');
    const kMonto = document.getElementById('kMonto');
  
    // default hoy
    const hoy = new Date();
    inpFecha.value = hoy.toISOString().slice(0,10);
  
    btnCargar.addEventListener('click', cargar);
    btnExport.addEventListener('click', () => {
      if (!inpFecha.value) return;
      const url = new URL('../ConsultasSQL/biometrico/exportarResumenDiario.php', location.href);
      url.searchParams.set('fecha', inpFecha.value);
      window.location.href = url.toString();
    });
  
    cargar();
  
    function pill(estado){
      if (!estado) return '-';
      return `<span class="pill ${estado}">${estado}</span>`;
    }
  
    async function cargar(){
      if (!inpFecha.value) {
        cont.innerHTML = `<p class="muted">Seleccione una fecha.</p>`;
        return;
      }
      cont.innerHTML = `<p class="muted">Cargando...</p>`;
  
      const url = new URL('../ConsultasSQL/biometrico/obtenerResumenDiario.php', location.href);
      url.searchParams.set('fecha', inpFecha.value);
  
      try{
        const resp = await fetch(url.toString());
        const text = await resp.text();
  
        let data;
        try { data = JSON.parse(text); }
        catch(e){
          console.error('Respuesta no JSON:', text);
          cont.innerHTML = `<p class="muted">❌ Respuesta no válida del servidor.</p>`;
          return;
        }
  
        if (data.error){
          cont.innerHTML = `<p class="muted">❌ ${data.error}</p>`;
          return;
        }
  
        // Totales
        kP.textContent   = data.totales.P || 0;
        kT.textContent   = data.totales.T || 0;
        kF.textContent   = data.totales.F || 0;
        kLIC.textContent = data.totales.LIC || 0;
        kFER.textContent = data.totales.FER || 0;
        kNL.textContent  = data.totales.NL || 0;
        kMonto.textContent = Number(data.totales.monto || 0).toFixed(2);
  
        // Tabla
        const h = [];
        h.push(`<h3>Fecha: ${data.fecha} (${data.dow}) ${data.feriado ? ' — Feriado' : ''} ${data.nl ? ' — No laborable' : ''}</h3>`);
        h.push(`<div class="table-wrap"><table>
          <thead><tr>
            <th>Docente</th>
            <th>Ingreso</th>
            <th>Salida</th>
            <th>Estado</th>
            <th class="right">Min.</th>
            <th class="right">Descuento</th>
            <th>Permiso</th>
          </tr></thead><tbody>`);
  
        data.lista.forEach(r => {
          h.push(`<tr>
            <td>${r.docente.nombre}</td>
            <td>${r.ingreso ?? '-'}</td>
            <td>${r.salida ?? '-'}</td>
            <td>${pill(r.estado_final)}</td>
            <td class="right">${r.min_final}</td>
            <td class="right">S/ ${Number(r.descuento_final).toFixed(2)}</td>
            <td>${r.permiso?.tipo ? (r.permiso.tipo + (r.permiso.minutos ? ` (${r.permiso.minutos} min)` : '')) : '-'}</td>
          </tr>`);
        });
  
        h.push(`</tbody></table></div>`);
        cont.innerHTML = h.join('');
  
      } catch(e){
        console.error(e);
        cont.innerHTML = `<p class="muted">❌ Error de red o servidor</p>`;
      }
    }
  });
  