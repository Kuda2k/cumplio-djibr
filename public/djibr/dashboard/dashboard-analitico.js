/* F44 5.7.17 · Dashboard 03 histórico multianual, sin duplicar reglas BD */
(()=>{'use strict';
const root=document.querySelector('[data-testid="dashboard-analitico"]');if(!root)return;
let state;try{state=JSON.parse(root.querySelector('#dash-analitico-data').textContent);}catch(e){return;}
const ANNUAL=Array.isArray(state.anual)?state.anual:[], TYPES=['inicio','periodica','cese'], LABELS=['Inicio','Periódica','Cese'];
const IS03=root.dataset.vista==='03';
// En Dashboard 03, cada obligación se agrega por período y oportunidad.
// Los totales representan obligaciones-período, NO personas únicas.
function aggregatePeriods(rows){
 const combined={oportunidades:{}};
 for(const t of TYPES){
  const available=rows.map(r=>r?.oportunidades?.[t]).filter(r=>r!==null&&typeof r==='object');
  combined.oportunidades[t]=available.length?Object.fromEntries(
   ['universo','oportuno','tardio','no_presentado','otros'].map(f=>[f,available.reduce((acc,r)=>acc+Number(r[f]??0),0)])
  ):null;
 }
 return combined;
}
const DETAIL=IS03?aggregatePeriods(ANNUAL):(state.detalle||{});
const colors={oportuno:'#11a765',tardio:'#ef921c',omiso:'#de3543',otros:'#8da5ba',universo:'#087bc7'};
const fmt=n=>Number(n||0).toLocaleString('es-PE');
const get=(obj,key)=>obj?.oportunidades?.[key]||null;
const sum=(field,row=DETAIL)=>{let value=0,has=false;TYPES.forEach(t=>{const x=get(row,t);if(x){value+=Number(x[field]||0);has=true;}});return has?value:null;};
const ns='http://www.w3.org/2000/svg';
function makeSvg(viewBox='0 0 620 260', label=''){const el=document.createElementNS(ns,'svg');el.setAttribute('viewBox',viewBox);el.setAttribute('role','img');if(label)el.setAttribute('aria-label',label);return el;}
function add(svg,tag,at={},text){const e=document.createElementNS(ns,tag);for(const[k,v]of Object.entries(at))e.setAttribute(k,String(v));if(text!==undefined)e.textContent=text;svg.appendChild(e);return e;}
function text(svg,x,y,v,color='#1f5574',size=12,anchor='middle'){add(svg,'text',{x,y,fill:color,'font-size':size,'font-weight':'400','text-anchor':anchor,'font-family':'Arial, sans-serif'},v);}
function noData(node){node.textContent='Sin datos del reporte para esta selección';node.classList.add('dash-history-empty');}
function addDefs(svg,id){const defs=add(svg,'defs');defs.innerHTML=`
<filter id="${id}-shadow" x="-25%" y="-25%" width="180%" height="180%"><feDropShadow dx="0" dy="1.2" stdDeviation="1.35" flood-color="#5f7b8d" flood-opacity=".25"/></filter>
<filter id="${id}-line-shadow" x="-25%" y="-45%" width="170%" height="220%"><feGaussianBlur stdDeviation="1.05"/></filter>
<linearGradient id="${id}-green" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#67e2a0"/><stop offset="0.22" stop-color="#42d282"/><stop offset="1" stop-color="#159b59"/></linearGradient>
<linearGradient id="${id}-amber" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffd27c"/><stop offset="0.24" stop-color="#f8b53e"/><stop offset="1" stop-color="#e58a0c"/></linearGradient>
<linearGradient id="${id}-red" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ff94a0"/><stop offset="0.24" stop-color="#f56573"/><stop offset="1" stop-color="#d93d4b"/></linearGradient>
<linearGradient id="${id}-blue" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7dd7ff"/><stop offset="0.24" stop-color="#3cb4ef"/><stop offset="1" stop-color="#0a79c0"/></linearGradient>
<linearGradient id="${id}-slate" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#d4dde7"/><stop offset="0.24" stop-color="#b4c1cf"/><stop offset="1" stop-color="#8d9fb1"/></linearGradient>
<radialGradient id="${id}-dot-green" cx="29%" cy="23%" r="79%"><stop offset="0" stop-color="#fff"/><stop offset=".25" stop-color="#d5ffe8"/><stop offset=".57" stop-color="#11a765"/><stop offset="1" stop-color="#056138"/></radialGradient>
<radialGradient id="${id}-dot-blue" cx="29%" cy="23%" r="79%"><stop offset="0" stop-color="#fff"/><stop offset=".25" stop-color="#d8efff"/><stop offset=".57" stop-color="#087bc7"/><stop offset="1" stop-color="#063f69"/></radialGradient>
<radialGradient id="${id}-dot-red" cx="29%" cy="23%" r="79%"><stop offset="0" stop-color="#fff"/><stop offset=".25" stop-color="#ffd6dc"/><stop offset=".57" stop-color="#de3543"/><stop offset="1" stop-color="#82202a"/></radialGradient>`;
}
const legendNames={oportuno:'Plazo',tardio:'Tardía',omiso:'Omisos',no_presentado:'Omisos',otros:'Otros',universo:'Universo'};
const fills={oportuno:'green',tardio:'amber',omiso:'red',no_presentado:'red',otros:'slate',universo:'blue'};
const spec={
 'omisos-oportunidad':[['no_presentado',colors.omiso]],
 'universos':[['universo',colors.universo]],
 'presentaciones':[['oportuno',colors.oportuno],['tardio',colors.tardio]],
 'estados':[['oportuno',colors.oportuno],['tardio',colors.tardio],['omiso',colors.omiso],['otros',colors.otros]]
};
function bars(node,type){const series=spec[type];const values=TYPES.map(t=>{const r=get(DETAIL,t);return r?{universo:r.universo,oportuno:r.oportuno,tardio:r.tardio,omiso:r.no_presentado,no_presentado:r.no_presentado,otros:r.otros}:null;});if(values.every(x=>!x)){noData(node);return;}
 const svg=makeSvg('0 0 620 260','Gráfico de barras DJIBR');const gid='analytic-bars-'+type.replace(/[^a-z0-9]+/gi,'-');addDefs(svg,gid);
 const left=28,right=592,top=22,bottom=194,legendY=239,plotW=right-left,max=Math.max(1,...values.filter(Boolean).flatMap(row=>series.map(s=>Number(row[s[0]]||0))));
 add(svg,'line',{x1:left,x2:right,y1:bottom,y2:bottom,stroke:'#a9c6d8','stroke-width':'1.15'});
 values.forEach((row,i)=>{const groupCenter=left+plotW*(i+.5)/3;text(svg,groupCenter,217,LABELS[i],'#28546d',13);if(!row){text(svg,groupCenter,105,'S/D','#8ca3b0',13);return;}
  const groupWidth=series.length===1?112:(series.length===2?120:130);const barGap=series.length===1?0:8;const barW=(groupWidth-barGap*(series.length-1))/series.length;const start=groupCenter-groupWidth/2;
  series.forEach(([k,color],j)=>{const n=Number(row[k]||0),h=Math.max(0,n/max*142),x=start+j*(barW+barGap),y=bottom-h,fill=`url(#${gid}-${fills[k]})`;
    add(svg,'rect',{x:x+1.2,y:y+2.2,width:barW,height:h||1,fill:'#6f8390','fill-opacity':'.15',rx:4});
    add(svg,'rect',{x,y,width:barW,height:h||1,fill,stroke:color,'stroke-width':'0.8',rx:4,filter:`url(#${gid}-shadow)`});
    if(h>12)add(svg,'rect',{x:x+2.2,y:y+2.6,width:Math.max(0,barW-4.4),height:Math.min(11,h-2),fill:'#fff','fill-opacity':'.18',rx:3});
    text(svg,x+barW/2,Math.max(16,y-7),fmt(n),color,12);
  });
 });
 const totalLegendWidth=series.length*115-16; let startX=(620-totalLegendWidth)/2;
 series.forEach(([k,color],i)=>{add(svg,'line',{x1:startX,x2:startX+18,y1:legendY,y2:legendY,stroke:color,'stroke-width':'3','stroke-linecap':'round'});text(svg,startX+24,legendY+4,legendNames[k],color,10,'start');startX+=115;});
 node.replaceChildren(svg);}
function annual(node,type){const field=type==='omisos-historico'?'no_presentado':'presentado';let vals=ANNUAL.map(r=>({year:r.anio,n:sum(field==='presentado'?'oportuno':field,r)}));if(vals.every(v=>v.n===null)){noData(node);return;}
 const isRed=type==='omisos-historico', color=isRed?colors.omiso:colors.oportuno, dotFill=isRed?'red':'green';
 const svg=makeSvg('0 0 620 260','Tendencia anual DJIBR');const gid='analytic-line-'+type.replace(/[^a-z0-9]+/gi,'-');addDefs(svg,gid);
 const left=42,right=580,top=26,bottom=200,max=Math.max(1,...vals.map(v=>v.n??0));
 add(svg,'line',{x1:left,x2:right,y1:bottom,y2:bottom,stroke:'#a9c6d8','stroke-width':'1.15'});
 let prev=null;vals.forEach((v,i)=>{const x=vals.length===1?(left+right)/2:left+(right-left)*i/(vals.length-1),y=v.n===null?null:bottom-v.n/max*150;add(svg,'line',{x1:x,x2:x,y1:bottom,y2:top,stroke:'#c3deeb','stroke-width':'1','stroke-dasharray':'3 6'});text(svg,x,224,String(v.year),'#28546d',13);if(y===null){text(svg,x,112,'S/D','#8ca3b0',13);prev=null;return;}
  if(prev){add(svg,'line',{x1:prev[0],y1:prev[1]+.8,x2:x,y2:y+.8,stroke:color,'stroke-opacity':'.18','stroke-width':'4.2',filter:`url(#${gid}-line-shadow)`});add(svg,'line',{x1:prev[0],y1:prev[1],x2:x,y2:y,stroke:color,'stroke-width':'1.9','stroke-linecap':'round'});}prev=[x,y];});
 vals.forEach((v,i)=>{const x=vals.length===1?(left+right)/2:left+(right-left)*i/(vals.length-1),y=v.n===null?null:bottom-v.n/max*150;if(y===null)return;add(svg,'circle',{cx:x+.7,cy:y+1.4,r:'4.7',fill:color,'fill-opacity':'.23',filter:`url(#${gid}-shadow)`});add(svg,'circle',{cx:x,cy:y,r:'3.95',fill:color});add(svg,'circle',{cx:x,cy:y,r:'3.15',fill:`url(#${gid}-dot-${dotFill})`,stroke:color,'stroke-width':'0.7'});add(svg,'circle',{cx:x-1,cy:y-1.1,r:'0.9',fill:'#fff','fill-opacity':'.72'});text(svg,x,Math.max(18,y-11),fmt(v.n),color,12);});
 node.replaceChildren(svg);}
// Tendencias anuales consolidadas: el eje X deriva de los años autorizados,
// sin asumir 2023–2026 ni repetir porcentajes del dashboard 02.
function annualComparative(node){
 const series=ANNUAL.map(r=>({year:r.anio, oportuno:sum('oportuno',r), tardio:sum('tardio',r)}));
 if(!series.length||series.every(r=>r.oportuno===null&&r.tardio===null)){noData(node);return;}
 const n=series.length, W=Math.max(620,n*104+70),L=42,R=W-36,B=195,YEAR_Y=220;
 const svg=makeSvg(`0 0 ${W} 260`,'Presentaciones oportunas y tardías por año');
 const gid='analytic-comparative';addDefs(svg,gid);
 const max=Math.max(1,...series.flatMap(s=>[s.oportuno??0,s.tardio??0]));
 add(svg,'line',{x1:L,x2:R,y1:B,y2:B,stroke:'#a9c6d8','stroke-width':'1.15'});
 const band=(R-L)/n;
 series.forEach((row,i)=>{
  const cx=L+band*(i+.5);text(svg,cx,YEAR_Y,String(row.year),'#28546d',13);
  const width=Math.min(43,Math.max(17,(band-22)/2)),gap=Math.min(9,band*.06);
  if(row.oportuno===null&&row.tardio===null){text(svg,cx,111,'S/D','#8ca3b0',12);return;}
  [['oportuno',colors.oportuno,'green',-1],['tardio',colors.tardio,'amber',1]].forEach(([key,color,fill,side])=>{
   const value=row[key];if(value===null)return;
   const height=value/max*139,x=cx+(side<0?-width-gap/2:gap/2),y=B-height;
   add(svg,'rect',{x,y,width,height:height||.6,rx:3,fill:`url(#${gid}-${fill})`,stroke:color,'stroke-width':'.8',filter:`url(#${gid}-shadow)`});
   if(height>13)add(svg,'rect',{x:x+2,y:y+2,width:Math.max(0,width-4),height:Math.min(8,height-3),rx:2,fill:'#fff','fill-opacity':'.20'});
   text(svg,x+width/2,Math.max(15,y-7),fmt(value),color,12);
  });
 });
 const legendX=W/2-118;
 [['Plazo',colors.oportuno],['Tardía',colors.tardio]].forEach(([name,color],i)=>{
  const x=legendX+i*143;add(svg,'line',{x1:x,x2:x+22,y1:244,y2:244,stroke:color,'stroke-width':3});text(svg,x+30,248,name,color,11,'start');
 });
 if(n>7)node.classList.add(n>12?'dash-analytic-years--extra-wide':'dash-analytic-years--wide');
 node.replaceChildren(svg);
}
// Iconos SVG propios del bloque KPI: figuras estaticas; no se consulta ni altera ningun indicador.
const kpiIcons={
 universo:'<circle cx="9" cy="8" r="3"/><path d="M3.5 20v-2a5.5 5.5 0 0 1 11 0v2"/><path d="M16 5.4a3 3 0 0 1 0 5.6M18 14a5 5 0 0 1 3 4.6V20"/>',
 omiso:'<path d="M7 3h8l4 4v5M15 3v5h4"/><path d="M7 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h7"/><path d="m15 15 6 6m0-6-6 6"/>',
 tardia:'<rect x="4" y="5" width="16" height="16" rx="2"/><path d="M8 3v4m8-4v4M4 10h16"/><circle cx="16" cy="17" r="4" fill="white"/><path d="M16 14.7V17l1.6 1"/>',
 otros:'<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M9 9h6M9 13h6M9 17h3"/>'
};
const kpis=root.querySelector('[data-kpis]');if(kpis){
 const total=sum('universo'),no=sum('no_presentado'),late=sum('tardio'),others=sum('otros');
 const items=[['universo',IS03?'Obligaciones por período':'Universo de obligaciones',total],['omiso','No presentado (CGR)',no],['tardia','Presentación tardía',late],['otros','Otros estados',others]];
 for(const [key,name,value] of items){
  const k=document.createElement('div');k.className='dash-analytic-kpi dash-analytic-kpi--'+key;
  const icon=document.createElement('span');icon.className='dash-analytic-kpi__icon';icon.setAttribute('aria-hidden','true');
  icon.innerHTML='<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">'+kpiIcons[key]+'</svg>';
  const body=document.createElement('span');body.className='dash-analytic-kpi__body';
  const s=document.createElement('small');s.textContent=name;
  const b=document.createElement('strong');b.textContent=value===null?'Sin datos':fmt(value);
  body.append(s,b);k.append(icon,body);kpis.append(k);
 }
}
root.querySelectorAll('[data-chart]').forEach(n=>{const k=n.dataset.chart;if(k==='presentaciones-historico')annualComparative(n);else if(spec[k])bars(n,k);else annual(n,k);});
const immersive=root.querySelector('[data-analitico-immersive]'),printer=root.querySelector('[data-analitico-print]');const ph=document.createComment('Dashboard analítico');let open=false;
function toggle(){open=!open;if(open){root.before(ph);document.body.append(root);root.classList.add('dash-is-immersive');}else{root.classList.remove('dash-is-immersive');ph.replaceWith(root);}if(immersive)immersive.textContent=open?'Cerrar pantalla completa':'Pantalla completa';}
immersive?.addEventListener('click',toggle);document.addEventListener('keydown',e=>{if(open&&e.key==='Escape')toggle();});
/* DJIBR R110 - Impresión con CSS externo permitido por CSP; no altera los dashboards. */
const PRINT_CSS='/djibr/dashboard/dashboard-print-analitico.css?v=R110';
function printEl(doc,tag,clase,texto,padre){
 const el=doc.createElement(tag);if(clase)el.className=clase;
 if(texto!==undefined&&texto!==null)el.textContent=String(texto);
 if(padre)padre.appendChild(el);return el;
}
function printSvgEl(doc,tag,attrs={},contenido){
 const el=doc.createElementNS('http://www.w3.org/2000/svg',tag);
 for(const [key,val] of Object.entries(attrs))el.setAttribute(key,String(val));
 if(contenido!==undefined)el.textContent=String(contenido);return el;
}
function printInt(value){
 const raw=String(value??'').replace(/[^0-9]/g,'');return raw?Number(raw):0;
}
function printFramePage(){
 const frame=document.createElement('iframe');
 frame.setAttribute('aria-label','Vista previa de impresión DJIBR');
 frame.setAttribute('title','Impresión DJIBR');
 frame.setAttribute('sandbox','allow-same-origin allow-modals');
 // La impresión requiere acceder al documento del marco; nunca ejecuta scripts en él.
 frame.style.cssText='position:fixed;left:-200vw;top:0;width:297mm;height:210mm;border:0';
 document.body.appendChild(frame);
 const d=frame.contentDocument;
 d.open();
 d.write('<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Reporte DJIBR</title></head><body></body></html>');
 d.close();
 return {frame,d};
}
function printHeader(doc,container,texto){
 printEl(doc,'h1','print-title',texto,container);
}
function printFooter(doc,container,extra=''){
 const f=printEl(doc,'div','print-footer',null,container);
 printEl(doc,'span','', 'Fuente: Reportes del sistema de la Contraloría General de la República',f);
 printEl(doc,'span','',extra||'Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR)',f);
}
function printDashboard03(doc){
 const cards=[...root.querySelectorAll('.dash-analytic-card')];
 if(cards.length!==4||cards.some(card=>!card.querySelector('svg'))){
  throw new Error('Los cuatro gráficos del Dashboard 03 deben estar cargados antes de imprimir.');
 }
 const page=printEl(doc,'section','print-page print-page--03',null,doc.body);
 printHeader(doc,page,root.querySelector('.dash-head h1')?.textContent||'Dashboard 03 · DJIBR');
 const grid=printEl(doc,'section','print-03-grid',null,page);
 cards.forEach((card,i)=>{
  const panel=printEl(doc,'article','print-chart-card',null,grid);
  printEl(doc,'h2','',card.querySelector('h2')?.textContent||`Gráfico ${i+1}`,panel);
  const gráfico=doc.importNode(card.querySelector('svg'),true);
  gráfico.removeAttribute('width');gráfico.removeAttribute('height');
  gráfico.setAttribute('preserveAspectRatio','xMidYMid meet');
  panel.appendChild(gráfico);
 });
 const nota=root.querySelector('.dash-analytic-note')?.textContent?.trim();
 if(nota)printEl(doc,'p','print-note',nota,page);
 printFooter(doc,page,'Dashboard 03 · 4 gráficos · Informe consolidado');
}
function printRankingData(){
 const table=root.querySelector('.dash-ranking-table');
 if(!table)throw new Error('No existe la tabla del ranking para imprimir.');
 if(table.querySelectorAll('thead th').length!==7){
  throw new Error('El Dashboard 04 no tiene la cabecera R109 de siete columnas; revise el estado de la interfaz.');
 }
 const totals=table.querySelector('tfoot tr');
 if(!totals)throw new Error('Falta total general del ranking.');
 const clases=['plazo','tardia','no-presentado','otros'];
 const counts=clases.map(clase=>printInt(totals.querySelector('.dash-ranking-badge--'+clase)?.textContent));
 const total=printInt(totals.querySelector('.dash-ranking-total')?.textContent);
 if(counts.reduce((a,b)=>a+b,0)!==total){
  throw new Error('No concilian los estados con el total anual; se cancela el PDF.');
 }
 const rows=[...table.querySelectorAll('tbody tr:not(.dash-ranking-unassigned)')].map(tr=>({
  nombre:tr.querySelector('th[scope="row"]')?.textContent?.trim()||'—',
  total:printInt(tr.querySelector('.dash-ranking-total')?.textContent)
 })).filter(x=>x.total>0).sort((a,b)=>b.total-a.total||a.nombre.localeCompare(b.nombre,'es')).slice(0,8);
 return {table,counts,total,rows};
}
function printStateChart(doc,data,parent){
 const names=['En plazo','Tardía','No presentado','Otros'];
 const colors=['#159b61','#e6a125','#db3d4c','#80919c'];
 const wrap=printEl(doc,'article','print-chart-card',null,parent);
 printEl(doc,'h2','', 'Distribución de obligaciones por estado',wrap);
 const svg=printSvgEl(doc,'svg',{viewBox:'0 0 600 270',role:'img','aria-label':'Distribución por estado; total '+data.total});
 const max=Math.max(1,...data.counts);
 for(let i=0;i<4;i++){
  const y=37+i*55;const pct=data.total?data.counts[i]*100/data.total:0;
  svg.appendChild(printSvgEl(doc,'text',{x:14,y:y+14,'font-size':14,fill:'#21495e','font-family':'Arial, sans-serif'},names[i]));
  svg.appendChild(printSvgEl(doc,'rect',{x:158,y,width:350,height:22,rx:6,fill:'#e5edf3'}));
  svg.appendChild(printSvgEl(doc,'rect',{x:158,y,width:(350*data.counts[i]/max).toFixed(1),height:22,rx:6,fill:colors[i]}));
  svg.appendChild(printSvgEl(doc,'text',{x:582,y:y+16,'font-size':14,'text-anchor':'end',fill:'#16445f','font-family':'Arial, sans-serif'},`${data.counts[i]} (${pct.toFixed(1)} %) `));
 }
 wrap.appendChild(svg);
}
function printTopChart(doc,data,parent){
 const wrap=printEl(doc,'article','print-chart-card',null,parent);
 printEl(doc,'h2','', 'Órganos con mayor número de obligaciones',wrap);
 const svg=printSvgEl(doc,'svg',{viewBox:'0 0 600 270',role:'img','aria-label':'Órganos con mayor número de obligaciones'});
 const max=Math.max(1,...data.rows.map(r=>r.total));
 data.rows.forEach((r,i)=>{
  const y=13+i*31;const nombre=r.nombre.length>35?r.nombre.slice(0,33)+'…':r.nombre;
  svg.appendChild(printSvgEl(doc,'text',{x:10,y:y+17,'font-size':12,fill:'#16445f','font-family':'Arial, sans-serif'},nombre));
  svg.appendChild(printSvgEl(doc,'rect',{x:310,y:y+4,width:235,height:17,rx:5,fill:'#e3edf3'}));
  svg.appendChild(printSvgEl(doc,'rect',{x:310,y:y+4,width:(235*r.total/max).toFixed(1),height:17,rx:5,fill:'#1593bd'}));
  svg.appendChild(printSvgEl(doc,'text',{x:570,y:y+18,'font-size':13,'text-anchor':'end',fill:'#16445f','font-family':'Arial, sans-serif'},r.total));
 });
 wrap.appendChild(svg);
}
function printDashboard04(doc){
 const data=printRankingData();
 const title=root.querySelector('.dash-head h1')?.textContent||'Dashboard 04 · DJIBR';
 const summary=printEl(doc,'section','print-page print-page--04',null,doc.body);
 printHeader(doc,summary,title);
 const kpis=printEl(doc,'section','print-kpis',null,summary);
 const originales=[...root.querySelectorAll('.dash-ranking-kpis article')];
 if(originales.length!==4)throw new Error('Indicadores del ranking incompletos.');
 originales.forEach(card=>{
  const dest=printEl(doc,'article','print-kpi',null,kpis);
  printEl(doc,'small','',card.querySelector('small')?.textContent||'',dest);
  printEl(doc,'strong','',card.querySelector('strong')?.textContent||'',dest);
 });
 const chartGrid=printEl(doc,'section','print-04-grid',null,summary);
 printStateChart(doc,data,chartGrid);
 printTopChart(doc,data,chartGrid);
 printEl(doc,'p','print-note',`Universo del año: ${data.total.toLocaleString('es-PE')} obligaciones. Los conteos corresponden a declaraciones de Inicio, Periódica y Cese; no representan personas únicas.`,summary);
 printFooter(doc,summary,'Dashboard 04 · Resumen visual');
 const details=printEl(doc,'section','print-page print-page--detail',null,doc.body);
 printEl(doc,'h2','print-detail-title','Detalle por órgano y unidad orgánica · '+(root.querySelector('.dash-head h1')?.textContent?.match(/\b20\d{2}\b/)?.[0]||''),details);
 const tabla=doc.importNode(data.table,true);
 tabla.classList.add('print-ranking-table');
 const scroll=printEl(doc,'div','print-table-wrap',null,details);scroll.appendChild(tabla);
 printEl(doc,'p','print-note', '«Sin asignación» contiene obligaciones sin un vínculo verificable con el catálogo CORE. En períodos históricos, el directorio refleja la asignación actualmente registrada.',details);
 printFooter(doc,details,'Dashboard 04 · Detalle de obligaciones');
}
function imprimirAnalitico(){
 if(open)toggle();
 let impresión;
 try{
  impresión=printFramePage();
  const {frame,d}=impresión;
  if(root.dataset.vista==='03')printDashboard03(d);
  else if(root.dataset.vista==='04')printDashboard04(d);
  else throw new Error('Vista del Dashboard no identificada.');
  const link=d.createElement('link');
  link.rel='stylesheet';link.href=new URL(PRINT_CSS,window.location.origin).href;
  link.addEventListener('load',()=>{
   frame.contentWindow.requestAnimationFrame(()=>frame.contentWindow.requestAnimationFrame(()=>{
    frame.contentWindow.focus();frame.contentWindow.print();
   }));
  },{once:true});
  link.addEventListener('error',()=>{
   frame.remove();window.alert('No se cargó la hoja de impresión DJIBR. El PDF no se generó para evitar un documento sin diseño.');
  },{once:true});
  frame.contentWindow.addEventListener('afterprint',()=>{
   setTimeout(()=>frame.remove(),1000);
  },{once:true});
  d.head.appendChild(link);
 }catch(error){
  impresión?.frame?.remove();
  window.alert('No se pudo preparar el PDF DJIBR: '+(error?.message||'verificación fallida'));
 }
}
printer?.addEventListener('click',imprimirAnalitico);
})();
