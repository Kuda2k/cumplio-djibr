/* F44 V5.7 DJIBR DEV · Solo datos calculados por ReporteService en servidor; ningún sample ni porcentajes fijos. */
(() => {
  'use strict';
  const root = document.querySelector('[data-testid="dashboard-visual-demo"]');
  if (!root) return;
  const source = root.querySelector('.dash-live-data');
  if (!source) return;
  let d;
  try { d = JSON.parse(source.textContent); } catch (_e) { return; }
  if (!d || !Number.isInteger(d.anio) || typeof d.fuentes!=='object') return;
  const year=d.anio;
  const months=['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Set','Oct','Nov','Dic'];
  const names=['Inicio','Periódica','Cese'];
  const sum=xs=>xs.reduce((s,v)=>s+(Number(v)||0),0);
  const value=n=>n===null||n===undefined?'—':String(n);
  const shades={green:'#02a852',orange:'#ed850a',red:'#db1618',blue:'#087bc7',grey:'#9baebb'};
  // F44 V5.7.3: acabado del dashboard, los números siempre provienen del backend.
  // No modifica el componente original compartido <x-djibr.gauge> ni sus cálculos.
  const gaugeValues={
    inicio:d.fuentes?.inicio?.pct,
    periodica:d.fuentes?.periodica?.pct,
    cese:d.fuentes?.cese?.pct,
    observatorio:d.observatorio?.avance_exacto
  };
  const gaugePalette={
    inicio:['#0a5c9c','#087bc7','#6bbce9'],
    periodica:['#b35b08','#ed7806','#ffcb6f'],
    cese:['#911c23','#c82227','#f3897d'],
    observatorio:['#087a3d','#15a04b','#78d595']
  };
  const polishGauges=(scope=root)=>{
    scope.querySelectorAll('.dash-ring-card[data-ring]').forEach(card=>{
      const kind=card.getAttribute('data-ring');
      const raw=gaugeValues[kind];
      const pct=Number(raw);
      const gauge=card.querySelector('svg.djibr-gauge__svg');
      if(!gauge || gauge.querySelector('[data-djibr-solid-progress]'))return;
      const ns='http://www.w3.org/2000/svg';
      // Eliminar SOLO en esta instancia del dashboard los círculos centrales
      // semitransparentes (r=19 y r=18), que provocaban el halo blanco doble.
      [...gauge.querySelectorAll('circle')].filter(node=>
        node.getAttribute('cx')==='32' && node.getAttribute('cy')==='32' &&
        ['18','19'].includes(node.getAttribute('r'))
      ).forEach(node=>node.remove());
      if(raw===null||raw===undefined||!Number.isFinite(pct)||pct<0||pct>100)return;
      const arc=gauge.querySelector('path[stroke-width]');
      let radius=25;
      if(arc && typeof arc.getPointAtLength==='function'){
        try{
          const p=arc.getPointAtLength(0),r=Math.hypot(p.x-32,p.y-32);
          if(Number.isFinite(r)&&r>=19&&r<=28)radius=r;
        }catch(_ignored){}
      }
      const stroke=Number.parseFloat(arc?.getAttribute('stroke-width')||'6');
      const width=Math.max(5.5,Math.min(9,stroke+1.15));
      const colors=gaugePalette[kind];if(!colors)return;
      const uid=`djibr573-${kind}`;
      const defs=document.createElementNS(ns,'defs');
      defs.innerHTML=`<linearGradient id="${uid}-fill" x1=".15" y1="0" x2=".85" y2="1">
        <stop offset="0" stop-color="${colors[2]}"/>
        <stop offset=".24" stop-color="${colors[1]}"/>
        <stop offset=".66" stop-color="${colors[0]}"/>
        <stop offset="1" stop-color="${colors[1]}"/></linearGradient>
        <linearGradient id="${uid}-sheen" x1="0" y1="0" x2=".12" y2="1">
        <stop offset="0" stop-color="#fff" stop-opacity=".55"/>
        <stop offset=".35" stop-color="#fff" stop-opacity=".10"/>
        <stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>
        <filter id="${uid}-relief" x="-35%" y="-35%" width="170%" height="170%">
        <feDropShadow dx=".2" dy=".45" stdDeviation=".5" flood-color="#103c56" flood-opacity=".30"/></filter>`;
      const group=document.createElementNS(ns,'g');
      group.setAttribute('data-djibr-solid-progress',kind);
      group.setAttribute('pointer-events','none');
      const circumference=2*Math.PI*radius;
      const length=circumference*Math.min(100,Math.max(0,pct))/100;
      const make=(type,attributes)=>{
        const node=document.createElementNS(ns,type);
        Object.entries(attributes).forEach(([key,val])=>node.setAttribute(key,String(val)));
        group.appendChild(node);return node;
      };
      if(pct>0){
        make('circle',{cx:32,cy:32,r:radius,fill:'none',stroke:`url(#${uid}-fill)`,'stroke-width':width,
          'stroke-dasharray':`${length} ${circumference}`,'stroke-linecap':'butt',transform:'rotate(-90 32 32)',filter:`url(#${uid}-relief)`});
        make('circle',{cx:32,cy:32,r:radius,fill:'none',stroke:`url(#${uid}-sheen)`,'stroke-width':width*.23,
          'stroke-dasharray':`${length} ${circumference}`,'stroke-linecap':'butt',transform:'rotate(-90 32 32)'});
        // 16 tramos conservados visualmente, con juntas mucho más finas que
        // las franjas blancas originales. Las juntas NO son transparentes.
        // Solo se dibujan dentro del arco de progreso, no más allá del avance.
        const steps=16;
        for(let i=1;i<steps;i++){
          const at=(100*i/steps);
          if(at>=pct-0.08)break;
          const angle=-Math.PI/2 + 2*Math.PI*i/steps;
          const inner=radius-width/2+.25,outer=radius+width/2-.25;
          const x1=32+inner*Math.cos(angle),y1=32+inner*Math.sin(angle);
          const x2=32+outer*Math.cos(angle),y2=32+outer*Math.sin(angle);
          make('line',{x1,y1,x2,y2,stroke:'#f2faff','stroke-opacity':'.48',
            'stroke-width':'.36','stroke-linecap':'round'});
        }
      }
      gauge.insertBefore(defs,gauge.firstChild);
      gauge.insertBefore(group,gauge.querySelector('text')||null);
      gauge.setAttribute('data-djibr-visual-f44','573');
    });
  };
  const gradients=`<defs>
    <linearGradient id="dv4-blue" x1="0" x2="0" y1="0" y2="1"><stop stop-color="#b9f0fb"/><stop offset=".18" stop-color="#4bcaf1"/><stop offset="1" stop-color="#006eae"/></linearGradient>
    <linearGradient id="dv4-green" x1="0" x2="0" y1="0" y2="1"><stop stop-color="#99ffc1"/><stop offset=".19" stop-color="#22d981"/><stop offset="1" stop-color="#008747"/></linearGradient>
    <linearGradient id="dv4-orange" x1="0" x2="0" y1="0" y2="1"><stop stop-color="#ffe3a3"/><stop offset=".18" stop-color="#ffa928"/><stop offset="1" stop-color="#c76b04"/></linearGradient>
    <linearGradient id="dv4-red" x1="0" x2="0" y1="0" y2="1"><stop stop-color="#ffa8a8"/><stop offset=".22" stop-color="#f93b30"/><stop offset="1" stop-color="#ae0707"/></linearGradient>
    <linearGradient id="dv4-grey" x1="0" x2="0" y1="0" y2="1"><stop stop-color="#d9e3e7"/><stop offset=".3" stop-color="#b8c9d0"/><stop offset="1" stop-color="#8599a4"/></linearGradient>
    <linearGradient id="dv4-pie-green" x1="0" x2=".75" y1="0" y2="1"><stop stop-color="#b6ffd2"/><stop offset=".4" stop-color="#3be693"/><stop offset="1" stop-color="#00874c"/></linearGradient>
    <linearGradient id="dv4-pie-orange" x1="0" x2=".72" y1="0" y2="1"><stop stop-color="#ffebaf"/><stop offset=".40" stop-color="#ffb93b"/><stop offset="1" stop-color="#d97900"/></linearGradient>
    <linearGradient id="dv4-pie-red" x1="0" x2=".72" y1="0" y2="1"><stop stop-color="#ffb7b7"/><stop offset=".40" stop-color="#fb7176"/><stop offset="1" stop-color="#ba0019"/></linearGradient>
    <filter id="dv4-drop" x="-30%" y="-30%" width="160%" height="160%"><feGaussianBlur stdDeviation="2"/></filter>
    <linearGradient id="dv4-programmed-line" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1b9af0"/><stop offset=".52" stop-color="#0677c6"/><stop offset="1" stop-color="#005ca9"/></linearGradient>
    <radialGradient id="dv4-programmed-dot" cx=".31" cy=".25" r=".88"><stop offset="0" stop-color="#f6fdff"/><stop offset=".26" stop-color="#7fd0ff"/><stop offset=".56" stop-color="#087bcb"/><stop offset="1" stop-color="#024f9c"/></radialGradient>
    <filter id="dv4-line-softshadow" x="-15%" y="-100%" width="130%" height="300%"><feDropShadow dx=".35" dy=".85" stdDeviation=".7" flood-color="#084a83" flood-opacity=".28"/></filter>
    <filter id="dv4-dot-shadow" x="-100%" y="-100%" width="300%" height="300%"><feDropShadow dx=".6" dy="1.2" stdDeviation=".8" flood-color="#033c69" flood-opacity=".43"/></filter>
  </defs>`;
  const svg=(w,h,children,label)=>`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${w} ${h}" role="img" aria-label="${label}">${gradients}${children}</svg>`;
  const label=(x,y,str,opts='')=>`<text x="${x}" y="${y}" ${opts}>${str}</text>`;
  const el=s=>root.querySelector(s);
  const put=(s,html)=>{const target=el(s);if(target)target.innerHTML=html;};
  const bar=(x,y,w,h,shade)=>`<rect x="${x}" y="${y}" width="${w}" height="${Math.max(0,h)}" rx="1.5" fill="url(#dv4-${shade})" stroke="#11729b38"/>`;
  const noData=s=>put(s,'<span class="dash-no-data">Sin datos</span>');
  const keys=['inicio','periodica','cese'];
  const sources=keys.map(k=>d.fuentes[k]);
  const complete=d.completo===true && sources.every(f=>f && Number.isInteger(f.total));
  const universe=()=>{
    if(!complete){noData('.dash-universe-chart');return;}
    const n=d.universo, height=140, base=164;
    put('.dash-universe-chart',svg(230,190,`<line x1="17" y1="${base}" x2="216" y2="${base}" stroke="#b5cbdb"/>`+
      (n>0?bar(86,base-height,60,height,'blue'):'')+
      label(116,base-height-8,n,'font-size="19" text-anchor="middle" fill="#066da5"')+
      label(116,184,year,'font-size="13" text-anchor="middle" fill="#254a64"'),`Universo de obligaciones DJIBR ${year}: ${n}`));
  };
  const byOpportunity=()=>{
    if(!complete){noData('.dash-state-chart');return;}
    const vals=sources.map(f=>f.total),max=Math.max(...vals,1),bottom=185;
    let nodes=`<line x1="8" y1="${bottom}" x2="285" y2="${bottom}" stroke="#b4cbdc"/>`;
    names.forEach((name,i)=>{
      const x=50+i*92, h=150*vals[i]/max;
      nodes+=bar(x-22,bottom-h,44,h,'blue')+label(x,bottom-h-9,vals[i],'text-anchor="middle" font-size="20" fill="#07466d"');
      nodes+=label(x,214,name==='Periódica'?'Periódica':name==='Inicio'?'Al inicio':'Al cesar','text-anchor="middle" font-size="15" fill="#164968"');
    });
    put('.dash-state-chart',svg(290,227,nodes,`Obligaciones DJIBR por oportunidad ${year}, total ${sum(vals)}`));
  };
  // SVG responsive: coordenadas = píxeles del lienzo real. Evita comprimir textos y dejar márgenes vacíos.
  const canvas=(scope,selector,minW=170,minH=110)=>{
    const node=scope.querySelector(selector);
    if(!node)return null;
    const box=node.getBoundingClientRect();
    return {node,w:Math.max(minW,Math.round(box.width||node.clientWidth||minW)),h:Math.max(minH,Math.round(box.height||node.clientHeight||minH))};
  };
  const replace=(node,w,h,content,description)=>{node.innerHTML=svg(w,h,content,description);};
  const byStateOpportunity=(scope=root)=>{
    if(!complete)return;
    const c=canvas(scope,'.dash-opportunity-chart');if(!c)return;
    const {node,w,h}=c;
    const hasOthers=sources.some(f=>f.otros>0);
    const states=['no_presentado','tardia','presentado',...(hasOthers?['otros']:[])];
    const colors=['red','orange','green',...(hasOthers?['grey']:[])];
    const vals=sources.flatMap(f=>states.map(s=>f[s]));
    const max=Math.max(...vals,1);
    const immersive=scope!==root;
    const bottom=h-27, top=25, plotH=Math.max(34,bottom-top);
    const band=(w-12)/3;
    const n=states.length, gap=3;
    const bw=Math.max(9,Math.min(24,(band-8-(n-1)*gap)/n));
    let nodes=`<line x1="5" y1="${bottom}" x2="${w-5}" y2="${bottom}" stroke="#c8dce9"/>`;
    sources.forEach((f,i)=>{
      const x0=6+i*band+(band-(n*bw+(n-1)*gap))/2;
      states.forEach((state,j)=>{
        const v=f[state],bh=Math.max(0,(plotH-8)*v/max),x=x0+j*(bw+gap);
        if(v>0)nodes+=bar(x,bottom-bh,bw,bh,colors[j]);
        nodes+=label(x+bw/2,Math.max(15,bottom-bh-6),v,`font-size="${immersive?(n===4?11.3:12.4):(n===4?11.4:12.5)}" text-anchor="middle" fill="#254b66"`);
      });
      nodes+=label(6+(i+.5)*band,h-7,names[i],`font-size="${immersive?11.8:13}" text-anchor="middle" fill="#173b53"`);
    });
    replace(node,w,h,nodes,`Estado y oportunidad DJIBR ${year}; total ${d.universo}`);
  };
  const consolidated=(scope=root)=>{
    if(!complete)return;
    const c=canvas(scope,'.dash-consolidated-chart');if(!c)return;
    const {node,w,h}=c;
    const hasOthers=d.estados.otros>0;
    const states=[['presentado','green',['Presentado']],['tardia','orange',['Tardía']],['no_presentado','red',['No','presentado']],...(hasOthers?[['otros','grey',['Otros','estados']]]:[])];
    const max=Math.max(1,...states.map(s=>d.estados[s[0]]));
    const immersive=scope!==root;
    const y0=h-35,band=(w-8)/states.length,plotH=Math.max(36,y0-26);
    let nodes=`<line x1="4" y1="${y0}" x2="${w-4}" y2="${y0}" stroke="#b4cbdc"/>`;
    states.forEach(([k,color,titles],i)=>{
      const x=4+(i+.5)*band,bh=plotH*d.estados[k]/max,bw=Math.min(37,band*.49);
      if(d.estados[k]>0)nodes+=bar(x-bw/2,y0-bh,bw,bh,color);
      nodes+=label(x,Math.max(14,y0-bh-7),d.estados[k],`text-anchor="middle" font-size="${immersive?12.6:14}" fill="#073c5e"`);
      titles.forEach((t,j)=>nodes+=label(x,y0+15+j*14,t,`font-size="${immersive?(states.length>3?10.2:11.3):(states.length>3?10.2:12)}" text-anchor="middle" fill="#153f59"`));
    });
    replace(node,w,h,nodes,`Estados DJIBR ${year}, total ${d.universo}`);
  };
  const percent=(scope=root)=>{
    if(!complete)return;
    const c=canvas(scope,'.dash-percent-chart');if(!c)return;
    const {node,w,h}=c;
    const counts=[d.estados.presentado,d.estados.tardia,d.estados.no_presentado,d.estados.otros].filter((v,i)=>i<3||v>0);
    const total=sum(counts);
    if(total===0){node.innerHTML='<span class="dash-no-data">Sin datos</span>';return;}
    const immersive=scope!==root;
    const r=Math.min(h*.42,w*.31),cx=r+5,cy=h/2;
    const colors=['url(#dv4-pie-green)','url(#dv4-pie-orange)','url(#dv4-pie-red)','#9baebb'];
    const solidColors=[shades.green,shades.orange,shades.red,shades.grey];
    const polar=a=>({x:cx+r*Math.cos(a*Math.PI/180),y:cy+r*Math.sin(a*Math.PI/180)});
    let a=-90,nodes='';
    counts.forEach((v,i)=>{
      const next=a+v/total*360;
      if(v>0){const p=polar(a),q=polar(next);
        // Un sector de 100 % no puede dibujarse como un arco con origen = destino.
        if(v===total)nodes+=`<circle cx="${cx}" cy="${cy}" r="${r}" fill="${colors[i]}"/>`;
        else nodes+=`<path d="M ${cx} ${cy} L ${p.x} ${p.y} A ${r} ${r} 0 ${next-a>180?1:0} 1 ${q.x} ${q.y} Z" fill="${colors[i]}" stroke="#ffffffb0" stroke-width=".8"/>`;
      }
      a=next;
    });
    const lx=cx+r+Math.max(12,(w-(cx+r)-56)*.20);
    const space=Math.min(40,(h-20)/counts.length),labelTop=h/2-(counts.length-1)*space/2;
    counts.forEach((v,i)=>{
      const y=labelTop+i*space;
      nodes+=`<rect x="${lx}" y="${y-10}" width="11" height="11" rx="2" fill="${solidColors[i]}"/>`;
      nodes+=label(lx+17,y,`${Math.round(v/total*100)}%`,`font-size="${immersive?12.5:14}" fill="#19445a"`);
    });
    replace(node,w,h,nodes,`Porcentajes consolidados ${year}: presentado, tardía, no presentado y otros estados, universo ${total}`);
  };
  const trend=(scope=root)=>{
    if(!complete || !d.tendencia)return;
    const c=canvas(scope,'.dash-trend-chart',500,190);if(!c)return;
    const {node,w,h}=c;
    const g=d.tendencia.presentado,o=d.tendencia.tardia,p=d.tendencia.programado;
    if(![g,o,p].every(x=>Array.isArray(x)&&x.length===12))return;
    const immersive=scope!==root;
    const max=Math.max(1,...g,...o,...p),top=immersive?15:24,bottom=h-(immersive?26:31);
    const usable=Math.max(60,bottom-top-(immersive?8:14)),left=immersive?29:34,right=w-(immersive?18:25),dx=(right-left)/11;
    const yy=n=>bottom-(Number(n)||0)*usable/max;
    const bw=Math.max(12,Math.min(immersive?29:24,dx*(immersive?.31:.27)));
    let nodes=`<line x1="10" y1="${bottom}" x2="${w-8}" y2="${bottom}" stroke="#93b0c3"/>`;
    for(let i=0;i<12;i++){
      const x=left+i*dx;
      nodes+=`<line x1="${x+dx/2}" y1="${top}" x2="${x+dx/2}" y2="${bottom}" stroke="#c8ddec" stroke-dasharray="3 6"/>`;
      for(const [v,color,off] of [[g[i],'green',-bw-3],[o[i],'orange',3]]){
        const bh=(Number(v)||0)*usable/max;
        if(v>0)nodes+=bar(x+off,yy(v),bw,bh,color)+label(x+off+bw/2,Math.max(15,yy(v)-6),v,`text-anchor="middle" font-size="${immersive?11.3:12.5}" fill="${color==='green'?'#008c43':'#ca6502'}"`);
      }
      nodes+=label(x,h-8,months[i],`font-size="${immersive?11.6:13}" text-anchor="middle" fill="#245270"`);
    }
    const linePoints=p.map((v,i)=>`${left+i*dx},${yy(v)}`).join(' ');
    nodes+=`<polyline class="dash-programmed-line" points="${linePoints}" fill="none" stroke="url(#dv4-programmed-line)" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" filter="url(#dv4-line-softshadow)"/>`;
    p.forEach((v,i)=>{
      const x=left+i*dx,y=yy(v);
      // Bisel premium discreto: sombra, contorno, núcleo radial y reflejo, sin cambiar datos.
      nodes+=`<circle cx="${x}" cy="${y}" r="3.7" fill="#065b97" filter="url(#dv4-dot-shadow)"/>`;
      nodes+=`<circle class="dash-programmed-dot" cx="${x}" cy="${y}" r="3.05" fill="url(#dv4-programmed-dot)" stroke="#07538d" stroke-width=".45"/>`;
      nodes+=`<circle cx="${x-1}" cy="${y-1.15}" r=".86" fill="#fff" fill-opacity=".72"/>`;
      nodes+=label(x+((v===g[i]||v===o[i])?9:0),Math.max(immersive?11:13,y-(immersive?8.6:10)),v,`font-size="${immersive?11.2:12.5}" text-anchor="middle" fill="#0566ba"`);
    });
    replace(node,w,h,nodes,`Tendencia mensual DJIBR ${year}; vencimiento programado y presentaciones según fecha`);
  };
  const redrawResponsive=(scope=root)=>{
    if(!complete)return;
    byStateOpportunity(scope);consolidated(scope);percent(scope);trend(scope);
  };
  // Las categorías residuales CGR no se eliminan: leyenda complementaria explícita.
  if (complete && d.estados && d.estados.otros > 0) {
    root.querySelectorAll('.dash-chart-legend').forEach(node=>{
      const span=document.createElement('span');
      const swatch=document.createElement('i');
      swatch.className='dash-swatch grey';
      span.append(swatch,document.createTextNode('Otros estados CGR'));
      node.appendChild(span);
    });
  }
  universe();byOpportunity();redrawResponsive();polishGauges();
  const immersive=el('#dash-immersive-dialog');
  const immersiveContent=el('[data-immersive-content]');
  // Portal DOM: showModal() must cover the full browser viewport, beyond CORE sidebar/header.
  if (immersive) {
    const overlayHost=document.createElement('div');
    overlayHost.className='djibr-dash-v3 dash-overlay-portal';
    overlayHost.setAttribute('data-djibr-overlay-host','');
    document.body.appendChild(overlayHost);
    overlayHost.appendChild(immersive);
  }
  const syncImmersive=()=>{
    const normal=el('[data-dash-view="normal"]');
    if(!normal || !immersiveContent)return;
    const clone=normal.cloneNode(true);
    clone.removeAttribute('data-dash-view');clone.setAttribute('data-dash-view','immersive');
    clone.querySelectorAll('[id]').forEach(node=>{if(!node.closest('svg'))node.removeAttribute('id');});
    clone.classList.add('dash-view--immersive-copy');
    // La misma distribución se usa en HTML, pantalla completa y PDF; no se reubican clones.
    // Los elementos del visor son una copia visual; el modelo de navegación es único.
    immersiveContent.replaceChildren(clone);
    // El visor tiene otras dimensiones: recalcular coordenadas SVG dentro de su lienzo.
    redrawResponsive(clone);polishGauges(clone);
  };
  const opener=el('[data-action="immersive"]');
  const closer=immersive?.querySelector('[data-action="close-immersive"]');
  if(opener&&immersive)opener.addEventListener('click',()=>{
    syncImmersive();
    if(typeof immersive.showModal==='function')immersive.showModal();
  });
  if(closer&&immersive)closer.addEventListener('click',()=>immersive.close());
  if(immersive){
    immersive.addEventListener('click',event=>{
      if(event.target===immersive)immersive.close();
      const tab=event.target.closest('.dash-year[data-year]');
      // El cambio de año navega al servidor mediante enlaces. Nunca se interpolan datos de muestra.
    });
    immersive.addEventListener('close',()=>immersiveContent.replaceChildren());
  }
  let scheduled=false;
  window.addEventListener('resize',()=>{
    if(scheduled)return;
    scheduled=true;
    requestAnimationFrame(()=>{
      scheduled=false;
      redrawResponsive(root);
      if(immersive?.open)redrawResponsive(immersiveContent);
    });
  },{passive:true});
  const pdf=el('[data-action="print-pdf"]');
  if(pdf)pdf.addEventListener('click',()=>{
    if(immersive?.open)immersive.close();
    const normal=el('[data-dash-view="normal"]');
    if(!normal)return;
    const copy=normal.cloneNode(true);
    copy.querySelectorAll('.dash-no-print').forEach(node=>node.remove());
    copy.querySelectorAll('[id]').forEach(node=>{if(!node.closest('svg'))node.removeAttribute('id');});
    // This is a clean print document: no CORE shell and no hidden DOM that consumes pages.
    const frame=document.createElement('iframe');
    frame.setAttribute('title','Impresión Dashboard DJIBR A4 horizontal');
    frame.setAttribute('aria-hidden','true');
    frame.className='dash-print-frame';
    // Dimension real A4 horizontal antes de calcular los SVG; evita viewport 1x1.
    frame.style.setProperty('width','297mm','important');
    frame.style.setProperty('height','210mm','important');
    frame.style.setProperty('min-width','297mm','important');
    frame.style.setProperty('min-height','210mm','important');
    document.body.appendChild(frame);
    const doc=frame.contentDocument;
    const styles=[...document.querySelectorAll('link[rel="stylesheet"]')].map(l=>l.href);
    const dashboardCss=new URL('djibr/dashboard/dashboard-demo.css?v=5710',location.origin).href;
    const printCss=new URL('djibr/dashboard/dashboard-print.css?v=5710',location.origin).href;
    const ordered=[...styles.filter(url=>url!==dashboardCss&&url!==printCss),dashboardCss,printCss];
    const head=doc.head;
    const meta=doc.createElement('meta');meta.setAttribute('charset','utf-8');head.append(meta);
    doc.title=`Dashboard DJIBR ${year}`;
    const loads=ordered.map(url=>new Promise(resolve=>{
      const l=doc.createElement('link');l.rel='stylesheet';l.href=url;
      l.onload=resolve;l.onerror=resolve;head.append(l);
    }));
    const paper=doc.createElement('main');paper.className='djibr-dash-v3 dash-export-root';
    paper.appendChild(doc.importNode(copy,true));
    // El pie existe exclusivamente en el PDF; reproduce el único formato aprobado.
    const footer=doc.createElement('footer');
    footer.className='dash-print-footer';
    footer.setAttribute('aria-label','Pie del reporte PDF');
    const today=new Date();
    const date=`${String(today.getDate()).padStart(2,'0')}/${String(today.getMonth()+1).padStart(2,'0')}/${today.getFullYear()}`;
    const left=doc.createElement('span');left.className='dash-print-footer-left';left.textContent='www.cumplio.pe';
    const mid=doc.createElement('span');mid.className='dash-print-footer-center';mid.textContent=`Reporte al ${date} | Pág. 1 de 1`;
    const right=doc.createElement('span');right.className='dash-print-footer-right';right.textContent='Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR)';
    footer.append(left,mid,right);
    paper.querySelector('.dash-view')?.appendChild(footer);
    doc.body.appendChild(paper);
    let finished=false;
    const cleanup=()=>{if(finished)return;finished=true;setTimeout(()=>frame.remove(),1200);};
    frame.contentWindow.addEventListener('afterprint',cleanup,{once:true});
    const ready=async()=>{
      await Promise.race([Promise.all(loads), new Promise(resolve=>setTimeout(resolve,2500))]);
      try{await doc.fonts.ready;}catch(_ignored){}
      await new Promise(resolve=>frame.contentWindow.requestAnimationFrame(()=>resolve()));
      // Recrear el SVG con el tamaño REAL de sus seis lienzos en A4.
      // Sin esto la impresión escalaba los SVG del escritorio y dejaba blancos.
      redrawResponsive(paper);
      await new Promise(resolve=>frame.contentWindow.requestAnimationFrame(()=>resolve()));
      try{frame.contentWindow.focus();frame.contentWindow.print();}
      catch(error){cleanup();alert('No se pudo abrir la impresión del Dashboard.');}
    };
    ready();
  });

})();
