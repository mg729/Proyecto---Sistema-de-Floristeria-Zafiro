document.addEventListener('DOMContentLoaded', () => {
    const contenedor = document.getElementById('formatos');
    const urlListar = contenedor.dataset.urlListar;
    const urlBase = contenedor.dataset.urlBase;
    const cuerpoTabla = document.querySelector('#tabla-formatos tbody');
    const paginacion = document.getElementById('paginacion');
    const resumenPaginas = document.getElementById('resumen-paginas');
    const alerta = document.getElementById('alerta-formatos');
    const filtroBuscar = document.getElementById('filtro-buscar');
    const filtroEstado = document.getElementById('filtro-estado');
    const botonLimpiar = document.getElementById('btn-limpiar');
    const modalFormato = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalFormato'));
    const tituloModal = document.getElementById('modalFormatoTitulo');
    const formulario = document.getElementById('form-formato');
    const botonGuardar = document.getElementById('btn-guardar');
    const modalEstado = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEstado'));
    const textoEstado = document.getElementById('texto-estado');
    const botonConfirmarEstado = document.getElementById('btn-confirmar-estado');
    let paginaActual = 1, editando = null, cambiandoEstado = null, espera;

    function escapar(texto) { const r = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }; return String(texto ?? '').replace(/[&<>"']/g, (c) => r[c]); }
    function mostrarAlerta(tipo, mensaje) { alerta.innerHTML = `<div class="zf-alerta zf-alerta--${tipo}" role="alert">${escapar(mensaje)}</div>`; clearTimeout(alerta.t); alerta.t = setTimeout(() => (alerta.innerHTML = ''), 4500); }
    function fila(f) {
        const btn = f.activo ? '<i class="bi bi-slash-circle"></i> Desactivar' : '<i class="bi bi-check-circle"></i> Activar';
        return `<tr class="${f.activo ? '' : 'emp-fila-inactiva'}">
            <td><div class="emp-persona"><span class="emp-avatar"><i class="bi bi-flower1"></i></span><div><strong>${escapar(f.nombre)}</strong><span class="emp-correo">${escapar(f.slug || '')}</span></div></div></td>
            <td>${f.descripcion ? escapar(f.descripcion) : '<span class="text-muted">Sin descripción</span>'}</td>
            <td class="emp-nowrap"><span class="emp-estado emp-estado--${f.activo ? 'activo' : 'inactivo'}">${f.activo ? 'Activo' : 'Inactivo'}</span></td>
            <td><div class="emp-acciones">
                <button type="button" class="emp-accion emp-accion--editar" data-editar="${f.id}"><i class="bi bi-pencil"></i> Editar</button>
                <button type="button" class="emp-accion emp-accion--${f.activo ? 'desactivar' : 'activar'}" data-estado="${f.id}" data-nombre="${escapar(f.nombre)}" data-activo="${f.activo ? 1 : 0}">${btn}</button>
            </div></td></tr>`;
    }
    function paginas(p, u) { const n=[]; for(let i=1;i<=u;i++){ if(Math.abs(i-p)<=1||i===1||i===u) n.push(i); else if(n[n.length-1]!=='...') n.push('...'); } return n; }
    function pintarPaginacion(p,u,total){ resumenPaginas.textContent = total===1 ? '1 formato' : `${total} formatos`; if(u<=1){paginacion.innerHTML='';return;} const nums=paginas(p,u).map(n=>n==='...'?'<li><span class="emp-puntos">…</span></li>':`<li><button type="button" class="emp-pagina ${n===p?'activa':''}" data-pagina="${n}">${n}</button></li>`); paginacion.innerHTML=`<li><button type="button" class="emp-pagina" data-pagina="${p-1}" ${p===1?'disabled':''} aria-label="Página anterior"><i class="bi bi-chevron-left"></i></button></li>${nums.join('')}<li><button type="button" class="emp-pagina" data-pagina="${p+1}" ${p===u?'disabled':''} aria-label="Página siguiente"><i class="bi bi-chevron-right"></i></button></li>`; }
    async function cargar(pagina=1){ paginaActual=pagina; filtroEstado.classList.toggle('emp-filtro-activo', filtroEstado.value!==''); botonLimpiar.hidden=!filtroBuscar.value.trim() && !filtroEstado.value; const params=new URLSearchParams({page:pagina}); if(filtroBuscar.value.trim()) params.set('buscar',filtroBuscar.value.trim()); if(filtroEstado.value) params.set('activo',filtroEstado.value); try{ const d=await zafiroFetch.get(`${urlListar}?${params}`); cuerpoTabla.innerHTML=d.formatos.length?d.formatos.map(fila).join(''):'<tr><td colspan="4" class="text-center text-muted py-4">No hay formatos con esos filtros.</td></tr>'; pintarPaginacion(d.pagina,d.ultima_pagina,d.total);}catch(e){ cuerpoTabla.innerHTML='<tr><td colspan="4" class="text-center text-muted py-4">No se pudo cargar la lista.</td></tr>'; mostrarAlerta('advertencia','No se pudo cargar la lista de formatos.'); } }
    function limpiarErrores(){ formulario.querySelectorAll('.is-invalid').forEach(c=>c.classList.remove('is-invalid')); formulario.querySelectorAll('[data-error]').forEach(m=>m.textContent=''); }
    function pintarErrores(errores){ Object.entries(errores).forEach(([campo,msgs])=>{ const e=formulario.elements[campo]; const m=formulario.querySelector(`[data-error="${campo}"]`); if(e)e.classList.add('is-invalid'); if(m)m.textContent=msgs[0]; }); formulario.querySelector('.is-invalid')?.focus(); }
    function abrirNuevo(){ editando=null; formulario.reset(); limpiarErrores(); tituloModal.textContent='Nuevo formato'; modalFormato.show(); }
    async function abrirEditar(id){ try{ const f=await zafiroFetch.get(`${urlBase}/${id}`); editando=f.id; formulario.reset(); limpiarErrores(); formulario.elements.nombre.value=f.nombre??''; formulario.elements.descripcion.value=f.descripcion??''; tituloModal.textContent=`Editar ${f.nombre}`; modalFormato.show(); }catch(e){ mostrarAlerta('advertencia','No se pudo abrir el formato.'); } }
    async function guardar(e){ e.preventDefault(); limpiarErrores(); const datos=Object.fromEntries(new FormData(formulario)); const url=editando?`${urlBase}/${editando}`:urlBase; const metodo=editando?'PUT':'POST'; botonGuardar.disabled=true; botonGuardar.querySelector('.spinner-border').classList.remove('d-none'); try{ const r=await zafiroFetch(url,{method:metodo,body:datos}); modalFormato.hide(); mostrarAlerta('exito',r.mensaje); cargar(editando?paginaActual:1);}catch(err){ if(err.estado===422&&err.datos?.errors) pintarErrores(err.datos.errors); else { modalFormato.hide(); mostrarAlerta('advertencia', err.datos?.mensaje ?? 'No se pudo guardar.'); } } finally{ botonGuardar.disabled=false; botonGuardar.querySelector('.spinner-border').classList.add('d-none'); } }
    function abrirEstado(btn){ cambiandoEstado=btn.dataset.estado; const activo=btn.dataset.activo==='1'; textoEstado.textContent=activo?`¿Desactivar "${btn.dataset.nombre}"? Ya no aparecerá como opción activa.`:`¿Activar "${btn.dataset.nombre}"?`; botonConfirmarEstado.textContent=activo?'Desactivar':'Activar'; modalEstado.show(); }
    async function confirmarEstado(){ botonConfirmarEstado.disabled=true; try{ const r=await zafiroFetch.patch(`${urlBase}/${cambiandoEstado}/estado`); mostrarAlerta('exito',r.mensaje); cargar(paginaActual);}catch(e){ mostrarAlerta('advertencia', e.datos?.mensaje ?? 'No se pudo cambiar el estado.'); } finally{ botonConfirmarEstado.disabled=false; modalEstado.hide(); } }
    filtroBuscar.addEventListener('input', ()=>{ clearTimeout(espera); espera=setTimeout(()=>cargar(1),350); });
    filtroEstado.addEventListener('change', ()=>cargar(1));
    paginacion.addEventListener('click', (e)=>{ const b=e.target.closest('[data-pagina]'); if(b&&!b.disabled) cargar(Number(b.dataset.pagina)); });
    cuerpoTabla.addEventListener('click', (e)=>{ const ed=e.target.closest('[data-editar]'); const es=e.target.closest('[data-estado]'); if(ed) abrirEditar(ed.dataset.editar); if(es) abrirEstado(es); });
    document.getElementById('btn-nuevo').addEventListener('click', abrirNuevo);
    botonLimpiar.addEventListener('click', ()=>{ filtroBuscar.value=''; filtroEstado.value=''; cargar(1); });
    formulario.addEventListener('submit', guardar);
    botonConfirmarEstado.addEventListener('click', confirmarEstado);
    cargar(1);
});
