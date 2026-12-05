/* F41D V3: combobox CORE con portal visible fuera de la grilla scrollable. */
(() => {
'use strict';
const norm = s => String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase('es').trim();
let activeHide = null;
document.querySelectorAll('[data-oyuo-form]').forEach(form => {
  const input = form.querySelector('[data-oyuo-search]');
  const idField = form.querySelector('[data-oyuo-id]');
  const list = form.querySelector('[data-oyuo-options]');
  if(!input || !idField || !list) return;
  const choices = [...list.querySelectorAll('[data-oyuo-choice]')];
  const empty = list.querySelector('[data-oyuo-noresults]');
  list.classList.add('djibr-oyuo-floating-options');
  list.hidden = true;
  document.body.appendChild(list);
  const visible = () => choices.filter(x => !x.hidden);
  const position = () => {
    if (list.hidden) return;
    const r = input.getBoundingClientRect();
    if (r.bottom < 0 || r.top > window.innerHeight) { hide(); return; }
    const below = window.innerHeight - r.bottom;
    const above = r.top;
    const openAbove = below < 150 && above > below;
    list.style.left = Math.max(4,r.left)+'px';
    list.style.width = Math.min(r.width,window.innerWidth-8)+'px';
    list.style.right = 'auto';
    list.style.maxHeight = Math.max(65,Math.min(270,(openAbove?above:below)-12))+'px';
    if(openAbove){list.style.top='auto';list.style.bottom=(window.innerHeight-r.top+3)+'px';}
    else {list.style.bottom='auto';list.style.top=(r.bottom+3)+'px';}
  };
  const hide = () => {list.hidden = true; input.setAttribute('aria-expanded','false');if(activeHide===hide)activeHide=null;};
  const show = () => {
    if(activeHide && activeHide!==hide) activeHide();
    list.hidden = false;input.setAttribute('aria-expanded','true');activeHide=hide;position();
  };
  const filter = () => {
    const q=norm(input.value);let count=0;
    choices.forEach(btn=>{btn.hidden=!norm(btn.dataset.label).includes(q);if(!btn.hidden)count++;});
    if(empty)empty.hidden=count>0;
    show();
  };
  input.addEventListener('focus',filter);
  input.addEventListener('input',()=>{idField.value='';filter();});
  input.addEventListener('keydown',e=>{
    if(e.key==='Escape'){hide();input.blur();}
    if(e.key==='ArrowDown'){e.preventDefault();filter();visible()[0]?.focus();}
    if(e.key==='Enter'&&!list.hidden){const first=visible()[0];if(first){e.preventDefault();first.click();}}
  });
  choices.forEach(btn=>{
    btn.addEventListener('click',()=>{idField.value=btn.dataset.id;input.value=btn.dataset.label;hide();input.focus();hide();});
    btn.addEventListener('keydown',e=>{
      if(e.key==='Escape'){e.preventDefault();hide();input.focus();}
      if(e.key==='Enter'||e.key===' '){e.preventDefault();btn.click();}
      if(e.key==='ArrowDown'||e.key==='ArrowUp'){
        e.preventDefault();const opts=visible();const at=opts.indexOf(btn);
        (opts[(at+(e.key==='ArrowDown'?1:-1)+opts.length)%opts.length]||input).focus();
      }
    });
  });
  form.addEventListener('submit',async e=>{
    const match=choices.find(b=>b.dataset.id===idField.value && b.dataset.label===input.value);
    if(!match){
      e.preventDefault();input.setCustomValidity('Selecciona un órgano o unidad de la lista.');
      input.reportValidity();input.setCustomValidity('');input.focus();return;
    }
    // F71: permanecer en la MISMA fila/página, sin navegación ni desplazamiento.
    // Sin fetch, mantener la acción POST original con redirección a page+ancla.
    if(typeof window.fetch!=='function'||typeof window.FormData!=='function') return;
    e.preventDefault();
    if(form.dataset.oyuoSaving==='1') return;
    const btn=form.querySelector('button[type="submit"]');
    const status=form.querySelector('[data-oyuo-save-status]');
    const tr=form.closest('tr');
    const pill=tr?.querySelector('[data-oyuo-state]');
    const prevDisabled=btn?.disabled??false;
    form.dataset.oyuoSaving='1';
    if(btn){btn.disabled=true;btn.textContent='Guardando…';}
    if(status)status.textContent='';
    hide();
    try{
      const response=await fetch(form.action,{
        method:'POST',credentials:'same-origin',redirect:'follow',
        headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},
        body:new FormData(form),
      });
      if(!response.ok){
        if(response.status===401||response.status===419){
          throw new Error('Sesión finalizada. Ingresa nuevamente antes de guardar.');
        }
        throw new Error('No se pudo guardar la vinculación (HTTP '+response.status+').');
      }
      const result=await response.json();
      if(!result||result.ok!==true||Number(result.oyuo_core_id)!==Number(idField.value))
        throw new Error('La respuesta de guardado no pudo verificarse.');
      if(pill){
        pill.classList.remove('djibr-oyuo__pill--pending');
        pill.classList.add('djibr-oyuo__pill--linked');
        pill.textContent='Vinculado';
      }
      for(const [attribute,key] of [
        ['data-oyuo-total','total'],
        ['data-oyuo-vinculados','vinculados'],
        ['data-oyuo-pendientes','pendientes']
      ]){
        const node=document.querySelector('['+attribute+']');
        if(node&&Number.isInteger(result[key])&&result[key]>=0) node.textContent=String(result[key]);
      }
      if(status){status.textContent='Guardado';status.style.color='#167144';}
      // No alterar filtro, paginador, foco, scroll ni otras filas.
    }catch(error){
      if(status){status.textContent=error.message||'No se pudo guardar.';status.style.color='#b42318';}
    }finally{
      if(btn){btn.disabled=prevDisabled;btn.textContent='Guardar';}
      delete form.dataset.oyuoSaving;
    }
  });
  document.addEventListener('pointerdown',e=>{if(!form.contains(e.target)&&!list.contains(e.target))hide();});
  window.addEventListener('scroll',position,true);
  window.addEventListener('resize',position);
});
})();
