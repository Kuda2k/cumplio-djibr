/* F44 V5.7.5 — Dashboard 02: tendencias reales del servidor; paridad visual con Gráfico 6 del Dashboard 01. */
(() => {
 'use strict';
 const root=document.querySelector('[data-testid="dashboard-historico"]');
 if(!root)return;
 let history=[];
 try{history=JSON.parse(root.querySelector('#dash-historico-data').textContent);}catch(_e){return;}
 if(!Array.isArray(history))return;
 const NS='http://www.w3.org/2000/svg';
 const safe=n=>typeof n==='number'&&Number.isFinite(n)&&n>=0&&n<=100?n:null;
 function render(card){
   const plot=card.querySelector('.dash-history-plot');if(!plot)return;
   const key=card.dataset.historyChart;
   const svg=document.createElementNS(NS,'svg');
   const W=Math.max(690,history.length*100),H=264,left=60,right=W-60,top=29,bottom=219;
   svg.setAttribute('viewBox',`0 0 ${W} ${H}`);svg.setAttribute('role','img');
   svg.setAttribute('aria-label',`Dos tendencias ${key}: dentro del plazo y total presentado, por año`);
   svg.classList.add('dash-history-svg');
   const suffix=`dual-${key}`;
   const defs=document.createElementNS(NS,'defs');
   defs.innerHTML=`<filter id="${suffix}-line-shadow" x="-30%" y="-60%" width="160%" height="240%"><feGaussianBlur stdDeviation="1.05"/></filter>
     <filter id="${suffix}-dot-shadow" x="-65%" y="-65%" width="230%" height="230%"><feGaussianBlur stdDeviation="1"/></filter>
     <radialGradient id="${suffix}-green" cx="29%" cy="23%" r="79%"><stop offset="0" stop-color="#fff"/><stop offset=".25" stop-color="#c7f9db"/><stop offset=".57" stop-color="#009c4e"/><stop offset="1" stop-color="#00632f"/></radialGradient>
     <radialGradient id="${suffix}-blue" cx="29%" cy="23%" r="79%"><stop offset="0" stop-color="#fff"/><stop offset=".25" stop-color="#d5ebff"/><stop offset=".57" stop-color="#087bc7"/><stop offset="1" stop-color="#073d66"/></radialGradient>`;
   svg.appendChild(defs);
   const add=(tag,attrs,text)=>{const e=document.createElementNS(NS,tag);Object.entries(attrs).forEach(([k,v])=>e.setAttribute(k,v));if(text!==undefined)e.textContent=text;svg.appendChild(e);return e;};
   const coords=history.map((row,i)=>({
     x:history.length===1?(left+right)/2:left+(right-left)*i/(history.length-1),
     year:String(row.anio),
     oportuno:safe(row[key]?.oportuno),total:safe(row[key]?.total)
   }));
   const y=n=>bottom-(n/100)*(bottom-top);
   add('line',{x1:left-13,y1:bottom,x2:right+13,y2:bottom,stroke:'#9cbdd1','stroke-width':1});
   coords.forEach(c=>{
     add('line',{x1:c.x,y1:bottom,x2:c.x,y2:top,stroke:'#c2dceb','stroke-width':1,'stroke-dasharray':'3 6'});
     add('text',{x:c.x,y:252,'font-size':14,'text-anchor':'middle',fill:'#214c68'},c.year);
   });
   const drawSerie=(nombre,color,gradient)=>{
     let previous=null;
     coords.forEach(c=>{
       const pct=c[nombre];
       if(pct===null){previous=null;return;}
       const cy=y(pct);
       if(previous){
         add('line',{x1:previous[0],y1:previous[1]+.8,x2:c.x,y2:cy+.8,stroke:color,'stroke-opacity':'.22','stroke-width':3.5,filter:`url(#${suffix}-line-shadow)`});
         add('line',{x1:previous[0],y1:previous[1],x2:c.x,y2:cy,stroke:color,'stroke-width':1.65,'stroke-linecap':'round'});
       }
       previous=[c.x,cy];
     });
     coords.forEach(c=>{
       const pct=c[nombre];if(pct===null)return;
       const cy=y(pct);
       add('circle',{cx:c.x+.7,cy:cy+1.3,r:4.3,fill:color,'fill-opacity':'.26',filter:`url(#${suffix}-dot-shadow)`});
       add('circle',{cx:c.x,cy:cy,r:3.7,fill:color});
       add('circle',{cx:c.x,cy:cy,r:3,fill:`url(#${suffix}-${gradient})`,stroke:color,'stroke-width':'.6'});
       add('circle',{cx:c.x-1,cy:cy-1.1,r:'.82',fill:'#fff','fill-opacity':'.75'});
     });
   };
   drawSerie('oportuno','#009c4e','green');
   drawSerie('total','#087bc7','blue');
   // Verde a la izquierda, azul a la derecha. Separación vertical adicional cuando coinciden.
   coords.forEach(c=>{
     if(c.oportuno===null&&c.total===null){add('text',{x:c.x,y:bottom-18,'font-size':14,'text-anchor':'middle',fill:'#8298a7'},'S/D');return;}
     const close=c.oportuno!==null&&c.total!==null&&Math.abs(y(c.oportuno)-y(c.total))<24;
     if(c.oportuno!==null){
       const dy=close?18:-12;
       add('text',{x:c.x-10,y:Math.min(bottom-6,Math.max(15,y(c.oportuno)+dy)),'font-size':14,'font-weight':600,'text-anchor':'end',fill:'#00894a'},c.oportuno.toFixed(2)+'%');
     }
     if(c.total!==null){
       add('text',{x:c.x+10,y:Math.max(16,y(c.total)-14),'font-size':14,'font-weight':600,'text-anchor':'start',fill:'#087bc7'},c.total.toFixed(2)+'%');
     }
   });
   plot.replaceChildren(svg);
 }
 root.querySelectorAll('[data-history-chart]').forEach(render);
 const immersive=root.querySelector('[data-historico-immersive]');
 const printer=root.querySelector('[data-historico-print]');
 const placeholder=document.createComment('Dashboard 02 original position');
 let immersiveOpen=false;
 function toggleImmersive(open){
   if(open===immersiveOpen)return;
   if(open){root.parentNode.insertBefore(placeholder,root);document.body.appendChild(root);root.classList.add('dash-is-immersive');}
   else{root.classList.remove('dash-is-immersive');placeholder.parentNode?.insertBefore(root,placeholder);placeholder.remove();}
   immersiveOpen=open;
   if(immersive)immersive.textContent=open?'Cerrar pantalla completa':'Pantalla completa';
   document.body.classList.toggle('dash-history-body-immersive',open);
 }
 immersive?.addEventListener('click',()=>toggleImmersive(!immersiveOpen));
 document.addEventListener('keydown',event=>{if(event.key==='Escape'&&immersiveOpen)toggleImmersive(false);});
 function printHistory(){
   if(immersiveOpen)toggleImmersive(false);
   const frame=document.createElement('iframe');
   frame.className='dash-print-frame';
   // Dimension real A4 horizontal antes del reflujo de los cuatro gráficos.
   frame.style.setProperty('width','297mm','important');
   frame.style.setProperty('height','210mm','important');
   frame.style.setProperty('min-width','297mm','important');
   frame.style.setProperty('min-height','210mm','important');frame.setAttribute('title','Dashboard 02 PDF A4 horizontal');
   frame.setAttribute('aria-hidden','true');document.body.appendChild(frame);
   const doc=frame.contentDocument,head=doc.head;
   const m=doc.createElement('meta');m.charset='utf-8';head.append(m);
   doc.title='Dashboard 02 DJIBR';
   const sharedCss=new URL('djibr/dashboard/dashboard-demo.css?v=5713',location.origin).href;
   const printCss=new URL('djibr/dashboard/dashboard-historico-print.css?v=5713',location.origin).href;
   const styles=[sharedCss,printCss];
   const loading=styles.map(href=>new Promise(resolve=>{const l=doc.createElement('link');l.rel='stylesheet';l.href=href;l.onload=resolve;l.onerror=resolve;head.append(l);}));
   const paper=doc.createElement('main');paper.className='djibr-dash-v3 dash-historico-paper';
   const title=doc.createElement('header');title.className='dash-head';
   title.innerHTML='<h1></h1>';
   title.querySelector('h1').textContent=root.querySelector('.dash-head h1')?.textContent||'Dashboard 02';paper.append(title);
   const grid=doc.createElement('section');grid.className='dash-historico-print-grid';
   root.querySelectorAll('.dash-history-card').forEach(card=>grid.appendChild(doc.importNode(card,true)));
   paper.append(grid);
   const liveSource=root.querySelector('.dash-history-source');
   const src=liveSource?doc.importNode(liveSource,true):doc.createElement('div');src.className='dash-historico-source';paper.append(src);
   const foot=doc.createElement('footer');foot.className='dash-print-footer';
   const now=new Date(),date=[String(now.getDate()).padStart(2,'0'),String(now.getMonth()+1).padStart(2,'0'),now.getFullYear()].join('/');
   for(const [cl,value] of [['dash-print-footer-left','www.cumplio.pe'],['dash-print-footer-center',`Reporte al ${date} | Pág. 1 de 1`],['dash-print-footer-right','Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR)']]){const e=doc.createElement('span');e.className=cl;e.textContent=value;foot.append(e);}paper.append(foot);
   doc.body.appendChild(paper);
   let cleaned=false;
   function cleanup(){if(cleaned)return;cleaned=true;setTimeout(()=>frame.remove(),1000);}
   frame.contentWindow.addEventListener('afterprint',cleanup,{once:true});
   Promise.all(loading).then(async()=>{try{await doc.fonts.ready;}catch(_e){}await new Promise(r=>frame.contentWindow.requestAnimationFrame(r));try{frame.contentWindow.focus();frame.contentWindow.print();}catch(_e){cleanup();alert('No se pudo abrir la impresión.');}});
 }
 printer?.addEventListener('click',printHistory);
})();
