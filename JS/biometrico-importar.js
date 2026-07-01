document.addEventListener('DOMContentLoaded', () => {
    const file = document.getElementById('file');
    const btn = document.getElementById('btnSubir');
    const log = document.getElementById('log');
    const pLeidas = document.getElementById('p-leidas');
    const pAct = document.getElementById('p-actualizadas');
    const pOmi = document.getElementById('p-omitidas');
    const contPend = document.getElementById('pendientes');
    const listaPend = document.getElementById('listaPendientes');
  
    function fmtFecha(iso) {
        if (!iso) return '-';
        const [y, m, d] = iso.split('-');
        return `${d}/${m}/${y}`;
      }
      

    btn.addEventListener('click', async () => {
      if (!file.files.length) { alert('Seleccione un archivo CSV'); return; }
      const f = file.files[0];
      if (!f.name.toLowerCase().endsWith('.csv')) {
        alert('Solo se admite CSV. Abra el XLS del huellero y “Guardar como → CSV”.');
        return;
      }
  
      btn.disabled = true;
      log.textContent = 'Procesando archivo...';
  
      try {
        const fd = new FormData();
        fd.append('archivo', f);
  
        const resp = await fetch('../ConsultasSQL/biometrico/importarXls.php', { method: 'POST', body: fd });
        const data = await resp.json();
  
        if (data.error) { log.textContent = '❌ ' + data.error; btn.disabled = false; return; }
  
        pLeidas.textContent = 'Leídas: ' + (data.procesadas ?? 0);
        pAct.textContent = 'Actualizadas: ' + (data.actualizadas ?? 0);
        pOmi.textContent = 'Omitidas: ' + (data.omitidas ?? 0);
  
        const desde = data.rango_detectado?.desde || '-';
        const hasta = data.rango_detectado?.hasta || '-';
        log.textContent = `✅ Importación finalizada\nRango detectado: ${desde} a ${hasta}`;
  
        if (data.ids_pendientes_mapeo && data.ids_pendientes_mapeo.length) {
          const profesores = await obtenerProfesores();
          renderPendientes(data.ids_pendientes_mapeo, profesores);
          contPend.style.display = '';
        } else {
          contPend.style.display = 'none';
          listaPend.innerHTML = '';
        }
      } catch (e) {
        console.error(e);
        log.textContent = '❌ Error de red o servidor';
      } finally {
        btn.disabled = false;
      }
    });
  
    async function obtenerProfesores() {
      try {
        const r = await fetch('../ConsultasSQL/obtenerProfesores.php');
        return await r.json();
      } catch (e) {
        console.error('Error cargando profesores:', e);
        return [];
      }
    }
  
    function renderPendientes(ids, profesores) {
      listaPend.innerHTML = '';
      ids.forEach(idH => {
        const row = document.createElement('div');
        row.className = 'mapeo-item';
  
        const label = document.createElement('div');
        label.className = 'label';
        label.textContent = 'ID ' + idH;
  
        const sel = document.createElement('select');
        const op0 = document.createElement('option');
        op0.value = ''; op0.textContent = '-- Seleccionar docente --';
        sel.appendChild(op0);
  
        profesores.forEach(p => {
          const op = document.createElement('option');
          op.value = p.id_Trabajador;
          op.textContent = `${p.nombre} ${p.apellido_paterno} ${p.apellido_materno}`;
          sel.appendChild(op);
        });
  
        const btnGuardar = document.createElement('button');
        btnGuardar.textContent = 'Guardar mapeo';
        const status = document.createElement('span');
  
        btnGuardar.addEventListener('click', async () => {
          if (!sel.value) { alert('Seleccione un docente'); return; }
          btnGuardar.disabled = true;
          status.textContent = 'Guardando...'; status.className = 'muted';
  
          try {
            const fd2 = new FormData();
            fd2.append('id_huellero', idH);
            fd2.append('id_trabajador', sel.value);
  
            const r2 = await fetch('../ConsultasSQL/biometrico/mapearId.php', { method: 'POST', body: fd2 });
            const j2 = await r2.json();
            if (j2.error) {
              status.textContent = '❌ ' + j2.error; status.className = 'err'; btnGuardar.disabled = false;
            } else {
              status.textContent = '✅ Mapeo guardado'; status.className = 'ok';
              btnGuardar.disabled = true; sel.disabled = true;
            }
          } catch (e) {
            console.error(e);
            status.textContent = '❌ Error'; status.className = 'err'; btnGuardar.disabled = false;
          }
        });
  
        row.appendChild(label);
        row.appendChild(sel);
        row.appendChild(btnGuardar);
        row.appendChild(status);
  
        listaPend.appendChild(row);
      });
    }
  });
  