'use strict';
{
const N='El gallo,El diablito,La dama,El catrín,El paraguas,La sirena,La escalera,La botella,El barril,El árbol,El melón,El valiente,El gorrito,La muerte,La pera,La bandera,El bandolón,El violoncello,La garza,El pájaro,La mano,La bota,La luna,El cotorro,El borracho,El negrito,El corazón,La sandía,El tambor,El camarón,Las jaras,El músico,La araña,El soldado,La estrella,El cazo,El mundo,El apache,El nopal,El alacrán,La rosa,La calavera,La campana,El cantarito,El venado,El sol,La corona,La chalupa,El pino,El pescado,La palma,La maceta,El arpa,La rana'.split(',');
const $=i=>document.getElementById(i),esc=s=>String(s).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt()+';');
const img=(c,alt=N[c-1])=>`<img src="cartas/${String(c).padStart(2,'0')}.jpg" alt="${alt}" draggable="false">`;

// ---- solo se gana con la tabla llena ----
const llena=(t,set)=>t.every(c=>set.has(c));


// ---- guardado en el navegador ----
const lee=(k,c=sessionStorage)=>{try{return JSON.parse(c.getItem('loteria:'+k))}catch{return null}};
const guarda=(k,v,c=sessionStorage)=>{try{v===null?c.removeItem('loteria:'+k):c.setItem('loteria:'+k,JSON.stringify(v))}catch{}};

// ---- servidor ----
let S=null;      // último estado que mandó el servidor
let quien=null;  // {sala,id,clave}: mi lugar en la sala
let paso=null;   // antes de tener nombre: {crear:true} o {sala:'ABC123'}
let sub=null,reloj=null,turno=0,fallas=0;
async function pide(accion,mas={}){
  let r,d;try{r=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({accion,...quien,...mas}),signal:AbortSignal.timeout?.(12000)});d=await r.json()}
  catch{throw Object.assign(Error('No hay conexión con el servidor.'),{red:true})}
  if(!r.ok)throw Object.assign(Error(d.error||'Error del servidor.'),{http:r.status});return d}
/** Manda una acción y pinta el estado nuevo. El turno descarta respuestas viejas que lleguen tarde. */
async function haz(accion,mas,aviso){const t=++turno;
  try{const d=await pide(accion,mas);if(t===turno&&quien)recibe(d);return true}
  catch(e){if((e.http===403&&e.message.startsWith('Ya no'))||e.http===404)sal(e.message);else if(aviso)aviso(e.message);else red(e.message);return false}}
function recibe(d){fallas=0;red('');S=d;pinta()}
const red=t=>{$('red').hidden=!t;$('red').textContent=t};
async function late(){clearTimeout(reloj);if(!quien)return;const t=turno;
  try{const d=await pide('estado');if(quien&&t===turno)recibe(d)}
  catch(e){if(quien){if(e.http===403||e.http===404)return sal(e.http===403?'El líder te sacó de la sala.':e.message);if(++fallas>2)red('Sin conexión. Reconectando…')}}
  clearTimeout(reloj);if(quien)reloj=setTimeout(late,1000)}
document.addEventListener('visibilitychange',()=>{if(!document.hidden)late()});
function entra(d){quien={sala:d.sala,id:d.yo.id,clave:d.clave??quien.clave};guarda('quien',quien);guarda('quien',quien,localStorage);paso=null;
  history.replaceState(null,'','#sala-'+d.sala);turno++;recibe(d);late()}
function sal(t=''){clearTimeout(reloj);quien=S=paso=sub=null;turno++;guarda('quien',null);guarda('quien',null,localStorage);red('');if($('fin').open)$('fin').close();
  history.replaceState(null,'',location.pathname);pinta();$('en-msg').textContent=t}

// ---- líder ----
$('iniciar').onclick=()=>haz('iniciar');
$('sacar').onclick=async e=>{e.target.disabled=true;await haz('sacar');if(S?.estado==='juego')e.target.disabled=S.cantadas.length>53};
$('ritmo').onchange=e=>haz('ritmo',{ritmo:+e.target.value});
$('pausa').onclick=()=>haz('pausa',{pausa:!S.pausa});
$('terminar').onclick=()=>haz('terminar');
$('forma').onchange=e=>haz('fisico',{fisico:e.target.value==='1'});
$('gente').onclick=e=>{const b=e.target.closest('[data-quita]');if(b)haz('quitar',{quien:b.dataset.quita})};

// ---- armar o generar tabla ----
let azarT=null,E=lee('armando')??Array(16).fill(0);
async function pintaAzar(){$('a-jugar').disabled=true;try{azarT=(await pide('azar')).propuesta;$('a-tabla').innerHTML=azarT.map(c=>`<div class="carta">${img(c)}</div>`).join('');$('a-jugar').disabled=false}catch(e){red(e.message)}}
$('a-otra').onclick=pintaAzar;
const usa=async(t,aviso)=>{if(await haz('tabla',{tabla:t},aviso)){sub=null;pinta();scrollTo(0,0)}};
$('a-jugar').onclick=()=>usa(azarT);
const revuelve=a=>{for(let i=a.length-1;i>0;i--){const j=Math.floor(Math.random()*(i+1));[a[i],a[j]]=[a[j],a[i]]}return a};
$('todas').innerHTML=N.map((n,i)=>`<button class="carta" data-c="${i+1}" aria-label="${n}">${img(i+1,'')}</button>`).join('');
function pintaElegir(){const n=E.filter(Boolean).length;guarda('armando',E);
  $('e-tabla').innerHTML=E.map((c,i)=>c?`<button class="carta" data-i="${i}" aria-label="Quitar ${N[c-1]}">${img(c,'')}</button>`:`<div class="hueco">${i+1}</div>`).join('');
  document.querySelectorAll('#todas .carta').forEach(b=>b.setAttribute('aria-pressed',E.includes(+b.dataset.c)));
  $('e-cuenta').textContent=`${n} de 16 cartas`;$('e-jugar').disabled=n<16;$('e-llenar').disabled=n>15;$('e-mover').disabled=n<2;$('e-vaciar').disabled=!n}
$('todas').onclick=e=>{const b=e.target.closest('.carta');if(!b)return;const c=+b.dataset.c,i=E.indexOf(c),h=E.indexOf(0);$('e-msg').textContent='';
  if(i>=0)E[i]=0;else if(h>=0)E[h]=c;else $('e-msg').textContent='Ya tienes 16. Quita una para cambiarla.';pintaElegir()};
$('e-tabla').onclick=e=>{const b=e.target.closest('[data-i]');if(b){E[b.dataset.i]=0;$('e-msg').textContent='';pintaElegir()}};
$('e-llenar').onclick=()=>{const q=revuelve([...Array(54).keys()].map(i=>i+1)).filter(c=>!E.includes(c));E=E.map(c=>c||q.pop());pintaElegir()};
$('e-mover').onclick=()=>{for(let i=15;i>0;i--){const j=Math.floor(Math.random()*(i+1));[E[i],E[j]]=[E[j],E[i]]}pintaElegir()};
$('e-vaciar').onclick=()=>{E=Array(16).fill(0);$('e-msg').textContent='';pintaElegir()};
$('e-jugar').onclick=()=>usa([...E],t=>{$('e-msg').textContent=t});
document.addEventListener('click',e=>{const b=e.target.closest('[data-sub]');if(!b)return;sub=b.dataset.sub||null;if(sub==='azar')pintaAzar();if(sub==='elegir'){$('e-msg').textContent='';pintaElegir()}pinta();scrollTo(0,0)});
$('cambiar').onclick=()=>haz('tabla',{tabla:null});
$('listo').onclick=()=>haz('listo',{listo:!S.yo.listo});

// ---- pantallas ----
const V=['entrada','nombre-v','sala','azar','elegir','juego'];
const enMesa=()=>S.yo.juega&&(S.estado==='juego'||(S.estado==='fin'&&S.yo.viendo));
const nomForma=()=>S.fisico?'Las cartas se cantan en casa con la baraja de verdad.':'La app canta y va contando las cartas.';
const enlace=()=>location.origin+location.pathname+'#sala-'+S.sala;
let antes='';
function pinta(){const v=S?(enMesa()?'juego':sub||'sala'):paso?'nombre-v':'entrada';
  for(const i of V)$(i).hidden=i!==v;$('t-sala').hidden=v==='entrada';$('t-cod').textContent=S?.sala??paso?.sala??'nueva';
  if(v==='sala')pintaSala();if(v==='juego')pintaJuego();else if($('fin').open)$('fin').close();
  if(v!==antes){antes=v;scrollTo(0,0)}}
function pintaSala(){const en=S.estado==='juego',yo=S.yo,p=S.gente.filter(g=>!g.listo);
  $('c-grande').textContent=S.sala;$('g-t').textContent=`En la sala (${S.gente.length})`;
  $('wa').href='https://wa.me/?text='+encodeURIComponent('Vamos a jugar Lotería Mexicana. Entra aquí: '+enlace()+' (código '+S.sala+')');
  const h=S.gente.map(g=>`<li><b>${esc(g.n)}${g.id===yo.id?' (tú)':''}${g.lider?', líder':''}</b><span class="row" style="flex:none">${g.listo&&g.conectado?'<span class="ok">Listo</span>':`<small>${!g.conectado?'Sin conexión':en&&g.juega?'Jugando':g.viendo?'Viendo el resultado':g.tabla?'Con tabla':'Eligiendo tabla'}</small>`}${yo.lider&&g.id!==yo.id?`<button class="sec" data-quita="${esc(g.id)}" aria-label="Quitar a ${esc(g.n)}">Quitar</button>`:''}</span></li>`).join('');
  if($('gente')._h!==h){$('gente')._h=h;$('gente').innerHTML=h}
  $('s-aviso').hidden=!en;$('s-aviso').textContent=en?'Hay una partida en curso. Entras en la siguiente.':'';
  $('ops').hidden=!!yo.tabla;$('mia').hidden=!yo.tabla;if(yo.tabla&&$('m-tabla').dataset.k!==yo.tabla.join()){$('m-tabla').dataset.k=yo.tabla.join();$('m-tabla').innerHTML=yo.tabla.map(c=>`<div class="carta">${img(c)}</div>`).join('')}
  $('listo').textContent=yo.listo?'Ya no estoy listo':'Estoy listo';$('listo').className=yo.listo?'sec':'';$('cambiar').hidden=yo.listo;
  $('forma').hidden=!yo.lider;$('forma-t').hidden=yo.lider;$('forma-t').textContent=nomForma();$('forma').querySelectorAll('input').forEach(x=>{x.checked=x.value===(S.fisico?'1':'0');x.disabled=en});
  $('iniciar').hidden=!yo.lider;$('iniciar').disabled=en||S.gente.length<2||p.length>0;
  pintaScore($('score'));
  $('ini-t').textContent=en?'':S.gente.length<2?'Faltan jugadores: se necesitan al menos dos.':p.length?'Faltan por estar listos: '+p.map(g=>g.n).join(', ')+'.':yo.lider?'Todos están listos.':'Todos están listos. El líder inicia la partida.'}
/** Marcador de la sala: los que han ganado y los que están ahora, aunque lleven cero. */
function pintaScore(el){const m=new Map(S.marcador.map(x=>[x.n,x.g]));for(const g of S.gente)if(!m.has(g.n))m.set(g.n,0);
  const l=[...m].sort((a,b)=>b[1]-a[1]),top=l[0]?.[1]||0,aqui=new Set(S.gente.map(g=>g.n));
  const h=l.map(([n,g])=>`<li class="${g&&g===top?'top':''}${aqui.has(n)?'':' fuera'}"><b>${esc(n)}${n===S.yo.n?' (tú)':''}</b><span>${g} ${g===1?'ganada':'ganadas'}</span></li>`).join('');
  if(el._h!==h){el._h=h;el.innerHTML=h}}
const kF=()=>`frijoles-${S.sala}-${S.ronda}`;let dicha=null,festejo=null,conVoz=false,verTabla=false;
const marcas=()=>{const m=lee(kF(),localStorage);return new Set(m?.id===S.yo.id?m.c:[])};
function canta(t){if(!conVoz)return;try{speechSynthesis.cancel();const u=new SpeechSynthesisUtterance(t);u.lang='es-MX';u.rate=.95;speechSynthesis.speak(u)}catch{}}
$('voz').onclick=e=>{conVoz=!conVoz;e.target.setAttribute('aria-pressed',conVoz);e.target.textContent=conVoz?'Quitar la voz':'Cantar con voz';const u=S.cantadas.at(-1);canta(u?N[u-1]:'Corre y se va')};
function pintaJuego(){const yo=S.yo,fin=S.estado==='fin',fis=S.fisico,m=marcas(),cs=S.cantadas,u=cs.at(-1),t=$('mi-tabla'),k=kF()+yo.id;
  if(t.dataset.k!==k){t.dataset.k=k;sub=null;verTabla=false;$('j-msg').textContent=fis?'Cuando canten una de tus cartas, tócala para ponerle su frijol. Así queda anotada para todos.':'Cuando salga una de tus cartas, tócala para ponerle su frijol.';t.innerHTML=yo.tabla.map(x=>`<button class="carta" data-c="${x}" aria-label="${N[x-1]}">${img(x,'')}</button>`).join('')}
  t.classList.toggle('fin',fin);t.querySelectorAll('.carta').forEach(b=>{const c=+b.dataset.c;b.setAttribute('aria-pressed',m.has(c));const paso=cs.includes(c)&&!m.has(c);b.classList.toggle('pendiente',!fin&&paso);b.classList.toggle('sepaso',fin&&paso);b.disabled=fin});
  const de=c=>fis&&S.pico[c]?`<small>La picó ${esc(S.pico[c])}</small>`:'';
  const kk=k+cs.length;if(dicha!==kk){if(u&&!fis)canta(N[u-1]);dicha=kk;
    $('ultima').innerHTML=u?`<div class="mini">${img(u,'')}</div><div><p>${fis?'Última que picaron':'Salió'}</p><h2>${N[u-1]}</h2>${de(u)}<p>${cs.length} de 54</p></div>`
      :`<h3>${fis?'¡Corre y se va! Canten la primera carta.':'Corre y se va…'}</h3>`;
    $('s-t').textContent=`Cartas que ya salieron (${cs.length})`;
    $('s-ayuda').textContent=cs.length?(fis?'Aquí se guarda cada carta que alguien picó, para que a nadie se le pase.':'La más nueva va primero.'):'Todavía no sale ninguna.';
    $('s-cartas').innerHTML=[...cs].reverse().map(x=>`<figure class="mini" data-c="${x}">${img(x)}${fis&&S.pico[x]?`<figcaption>${esc(S.pico[x])}</figcaption>`:''}</figure>`).join('')}
  $('s-cartas').querySelectorAll('.mini').forEach(f=>f.classList.toggle('falta',!fin&&yo.tabla.includes(+f.dataset.c)&&!m.has(+f.dataset.c)));
  const pausa=!fin&&!fis&&S.pausa;$('j-pausa').hidden=!pausa;
  $('mando').hidden=!yo.lider;$('m-app').hidden=fis;$('sacar').disabled=fin||pausa||cs.length>53;$('ritmo').disabled=fin||cs.length>53;if(document.activeElement!==$('ritmo')||!S.ritmo)$('ritmo').value=S.ritmo;
  $('pausa').hidden=!S.ritmo&&!S.pausa;$('pausa').disabled=fin;$('pausa').textContent=S.pausa?'Seguir':'Pausa';$('pausa').setAttribute('aria-pressed',S.pausa);
  $('voz').hidden=fis;$('j-modos').textContent='Se gana con tabla llena. '+nomForma();pintaScore($('j-score'));
  const w=S.ganador,yaGane=fin&&w.id===yo.id;$('j-fin').hidden=!fin||!verTabla;
  if(fin){const n=yo.tabla.filter(c=>cs.includes(c)&&!m.has(c)).length;$('jf-t').textContent=yaGane?'¡Ganaste!':'Ganó '+w.n;
    $('jf-paso').textContent=n?`; en naranja ${n===1?'la que salió':'las '+n+' que salieron'} y no marcaste`:''}
  if(fin&&!verTabla&&!$('fin').open){$('f-n').textContent=yaGane?'¡Ganaste, '+w.n+'!':'Ganó '+w.n;$('f-m').textContent='Con la tabla llena.';
    $('f-cartas').innerHTML=w.cartas.map(c=>`<div class="mini">${img(c)}</div>`).join('');pintaScore($('f-score'));$('fin').showModal();
    if(festejo!==k){festejo=k;canta('¡Lotería! '+$('f-n').textContent)}}
  if((!fin||verTabla)&&$('fin').open)$('fin').close()}
$('ver-tabla').onclick=()=>{verTabla=true;pinta();scrollTo(0,0)};
$('jf-res').onclick=()=>{verTabla=false;pinta()};
$('jf-otra').onclick=()=>{verTabla=false;haz('otra')};
$('mi-tabla').onclick=e=>{const b=e.target.closest('.carta');if(!b||S?.estado!=='juego')return;const c=+b.dataset.c,m=marcas();
  if(m.has(c))m.delete(c);else if(!S.fisico&&!S.cantadas.includes(c)){$('j-msg').textContent='Todavía no sale: '+N[c-1]+'.';return}else m.add(c);
  guarda(kF(),{id:S.yo.id,c:[...m]},localStorage);$('j-msg').textContent='';b.setAttribute('aria-pressed',m.has(c));b.classList.remove('pendiente');
  if(llena(S.yo.tabla,m)){$('j-msg').textContent='¡Lotería! Avisando a la sala…';haz('loteria',{marcadas:[...m]},t=>{$('j-msg').textContent=t+' Toca otra vez tu última carta.'})}
  else if(S.fisico&&m.has(c)&&!S.cantadas.includes(c))haz('pico',{carta:c},t=>{$('j-msg').textContent=t})};
$('otra').onclick=()=>{$('fin').close();haz('otra')};
$('fin').oncancel=e=>e.preventDefault();
$('f-salir').onclick=$('salir').onclick=()=>{if(quien)pide('salir').catch(()=>{});sal(S?'Saliste de la sala.':'')};

// ---- entrada ----
$('fila').innerHTML=[4,6,23,27,46,54].map(c=>`<div class="carta">${img(c,'')}</div>`).join('');
$('muestra').innerHTML=revuelve([...Array(54).keys()]).slice(0,16).map(c=>`<span class="carta">${img(c+1,'')}</span>`).join('');
{const si=new Set([3,8,10,15,17,22,26,30,33]);$('abanico').innerHTML=N.slice(0,36).map((_,i)=>`<span class="carta ${si.has(i)?'si':''}">${img(i+1,'')}</span>`).join('')}
let ocupado=false;const una=async f=>{if(ocupado)return;ocupado=true;try{await f()}finally{ocupado=false}};
function pideNombre(p){paso=p;$('en-msg').textContent='';$('nom-err').hidden=true;pinta();$('nombre').value=lee('nombre',localStorage)??'';$('nombre').focus()}
$('crear').onclick=()=>pideNombre({crear:true});
const RE=/^[A-HJ-KM-NP-Z2-9]{6}$/;
const busca=c=>una(async()=>{if(!RE.test(c)){$('en-msg').textContent='El código tiene seis letras o números. Revísalo con el líder.';return}
  try{await pide('existe',{sala:c});pideNombre({sala:c})}catch(e){$('en-msg').textContent=e.message}});
$('unir').onsubmit=e=>{e.preventDefault();busca($('codigo').value.trim().toUpperCase())};
$('f-nombre').onsubmit=e=>{e.preventDefault();una(async()=>{const nombre=$('nombre').value.trim();
  try{const d=await pide(paso.crear?'crear':'unir',{nombre,sala:paso.sala});guarda('nombre',nombre,localStorage);entra(d)}catch(x){$('nom-err').hidden=false;$('nom-err').textContent=x.message}})};
async function alPortapapeles(t){try{await navigator.clipboard.writeText(t);return true}catch{ // sin HTTPS no hay portapapeles moderno
  const a=document.createElement('textarea');a.value=t;a.style.cssText='position:fixed;opacity:0';document.body.append(a);a.select();const ok=document.execCommand('copy');a.remove();return ok}}
const copia=(b,t)=>async()=>{const o=b.textContent;b.textContent=await alPortapapeles(t())?'Copiado':'No se pudo copiar';setTimeout(()=>b.textContent=o,1500)};
$('cop-c').onclick=copia($('cop-c'),()=>S.sala);$('cop-l').onclick=copia($('cop-l'),enlace);
async function arranca(){const h=/^#sala-([A-Z2-9]{6})$/i.exec(location.hash)?.[1]?.toUpperCase();pinta();
  for(const [caja,accion] of [[sessionStorage,'estado'],[localStorage,'volver']]){const g=lee('quien',caja);if(!g||(h&&h!==g.sala))continue;
    quien=g;try{return entra(await pide(accion))}catch(e){quien=null;if(e.red){$('en-msg').textContent=e.message;break}}}
  if(h){$('codigo').value=h;busca(h)}}
addEventListener('hashchange',()=>{if(!quien)arranca()});
arranca();
}
