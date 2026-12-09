/* =====================================================================
   สมุดเมนูเฉาก๊วย — หน้าแรก
   เครื่องพลิกหน้า แว่นขยาย ซูม และสารบัญ ยกมาจาก ThreeUI
   <MengToSketchbookLandingPage /> (meng-to-sketchbook.html, SHA-256 e0330548b1ac)
   โดยคงอัลกอริทึมเดิมทุกส่วน สิ่งที่เปลี่ยนคือ "หน้าสมุด": ต้นฉบับใช้ภาพวาด
   สิงคโปร์ 9 ภาพ ส่วนที่นี่วาดหน้าสมุดแต่ละคู่ขึ้นใหม่บน canvas จากเมนูจริง
   ในฐานข้อมูล (รูปสินค้า ชื่อ หมวด คำอธิบาย ราคา) แล้วส่งเป็นภาพให้เครื่องพลิกหน้า
   The leaf that turns is a real curved surface: a chain of nested strips
   whose tangent sweeps through an arc, so the page bends the way paper
   bends instead of pivoting like a flat door.
   ===================================================================== */
(function () {
'use strict';
const DATA=JSON.parse(document.getElementById('sbData').textContent);
const Q=new URLSearchParams(location.search);

/* หน้าแรกของสมุดเป็นปก + สารบัญ ตามด้วยเมนูละหนึ่งคู่หน้า */
const PAGES=[{kind:'cover',title:DATA.coverTitle,place:'',href:DATA.menuUrl,price:null}]
  .concat(DATA.items.map(it=>({kind:'item',title:it.name,place:it.category,href:it.href,price:it.price,item:it})));
const M=PAGES.length, LAND=0;

const wrap=document.getElementById('sbWrap');
const stage=document.getElementById('sbStage');
const sb3d=document.getElementById('sb3d');
const book=document.getElementById('sbBook');
const capBox=document.getElementById('sbCaptions');
const hint=document.getElementById('sbHint');
const cta=document.getElementById('sbCta');
const REDUCED=matchMedia('(prefers-reduced-motion: reduce)').matches;
let READY=false;
if(matchMedia('(pointer: coarse)').matches&&DATA.hintTouch)hint.textContent=DATA.hintTouch;

/* =====================================================================
   หน้าสมุด: วาดคู่หน้าขนาด 1760×1240 ให้กระดาษอยู่ตำแหน่งเดียวกับภาพต้นฉบับ
   (ขอบกระดาษ x 5.1%–94.9%, y 21.8%–78.2%) เพื่อให้เงา ม้วนกระดาษ และแว่นขยาย
   ของเครื่องเดิมตรงกับขอบกระดาษพอดี
   ===================================================================== */
const W=1760,H=1240;
const PX0=Math.round(W*.051),PX1=Math.round(W*.949),PY0=Math.round(H*.218),PY1=Math.round(H*.782),GX=W/2;
const INK='#2b2721',INK_SOFT='rgba(43,39,33,.72)',INK_FAINT='rgba(43,39,33,.42)',EARTH='#8b5e34';
const DISPLAY='"Instrument Serif","Noto Serif Thai",Georgia,serif';
const THAI='"Noto Serif Thai","Newsreader",Georgia,serif';
const HAND='"Sriracha","Noto Serif Thai",cursive';
const SEG=(typeof Intl!=='undefined'&&Intl.Segmenter)?new Intl.Segmenter('th',{granularity:'word'}):null;

function rng(seed){return function(){seed|=0;seed=seed+0x6D2B79F5|0;let t=Math.imul(seed^seed>>>15,1|seed);
  t=t+Math.imul(t^t>>>7,61|t)^t;return((t^t>>>14)>>>0)/4294967296;}}
function loadImg(src){
  return new Promise(res=>{if(!src){res(null);return;}const im=new Image();im.decoding='async';
    im.onload=()=>res(im);im.onerror=()=>res(null);im.src=src;});
}
function fontsReady(){
  if(!document.fonts||!document.fonts.load)return Promise.resolve();
  const want=['400 40px "Noto Serif Thai"','600 40px "Noto Serif Thai"','400 40px "Instrument Serif"',
    'italic 400 40px "Instrument Serif"','400 40px "Newsreader"','400 40px "Sriracha"'];
  return Promise.all(want.map(f=>document.fonts.load(f,'กขฅ฿ Aa12()').catch(()=>{}))).then(()=>{});
}
function priceText(p){p=Number(p);return '฿'+(Number.isInteger(p)?String(p):p.toFixed(2));}
function pageNo(n){return String(n).padStart(2,'0');}

function tokens(text){
  if(SEG)return Array.from(SEG.segment(text),s=>s.segment);
  return text.split(/(\s+)/).filter(Boolean);
}
/* ตัดบรรทัดภาษาไทยตามคำ (Intl.Segmenter) ไม่ให้คำขาดกลาง */
function wrapLines(ctx,text,maxW,maxLines){
  const tk=tokens(String(text||'').replace(/\s+/g,' ').trim());
  const lines=[];let line='',i=0;
  for(;i<tk.length;i++){
    const test=line+tk[i];
    if(!line||ctx.measureText(test).width<=maxW){line=test;continue;}
    lines.push(line.trimEnd());line=tk[i].trimStart();
    if(lines.length===maxLines){line='';break;}
  }
  if(line&&lines.length<maxLines)lines.push(line);
  if(i<tk.length&&lines.length){
    let last=lines[lines.length-1];
    while(last&&ctx.measureText(last+'…').width>maxW)last=last.slice(0,-1);
    lines[lines.length-1]=last.trimEnd()+'…';
  }
  return lines;
}
function drawCover(ctx,img,x,y,w,h,fx,fy){
  const r=Math.max(w/img.naturalWidth,h/img.naturalHeight),sw=w/r,sh=h/r;
  ctx.drawImage(img,(img.naturalWidth-sw)*(fx==null?.5:fx),(img.naturalHeight-sh)*(fy==null?.5:fy),sw,sh,x,y,w,h);
}
function scribble(ctx,x,y,w,rnd,color,lw){
  ctx.save();ctx.beginPath();ctx.moveTo(x,y);
  const seg=7;
  for(let i=1;i<=seg;i++)ctx.quadraticCurveTo(x+w*(i-.5)/seg,y+(rnd()-.5)*9,x+w*i/seg,y+(rnd()-.5)*4);
  ctx.lineWidth=lw;ctx.strokeStyle=color;ctx.lineCap='round';ctx.stroke();ctx.restore();
}
function tape(ctx,x,y,w,h,ang,color,rnd){
  ctx.save();ctx.translate(x,y);ctx.rotate(ang);
  ctx.beginPath();ctx.moveTo(-w/2,-h/2);
  for(let k=1;k<=5;k++)ctx.lineTo(-w/2+(k%2?3:-3)*rnd(),-h/2+h*k/5);
  ctx.lineTo(w/2,h/2);
  for(let k=4;k>=0;k--)ctx.lineTo(w/2+(k%2?3:-3)*rnd(),-h/2+h*k/5);
  ctx.closePath();ctx.fillStyle=color;ctx.fill();
  ctx.globalAlpha=.18;ctx.fillStyle='#fff';ctx.fillRect(-w/2,-h/2,w,h*.28);
  ctx.restore();
}
function handText(ctx,text,x,y,size,ang,color,align){
  ctx.save();ctx.translate(x,y);ctx.rotate(ang);
  ctx.font='400 '+size+'px '+HAND;ctx.fillStyle=color;ctx.textAlign=align||'left';ctx.textBaseline='alphabetic';
  ctx.fillText(text,0,0);ctx.restore();
}

let GRAIN=null;
function grain(){
  if(GRAIN)return GRAIN;
  const c=document.createElement('canvas');c.width=c.height=384;
  const g=c.getContext('2d'),r=rng(7);
  for(let i=0;i<7000;i++){
    const d=r()<.7;g.fillStyle=d?'rgba(96,74,44,'+(r()*.09).toFixed(3)+')':'rgba(255,253,246,'+(r()*.25).toFixed(3)+')';
    g.fillRect(r()*384,r()*384,r()<.9?1:2,r()<.9?1:2);
  }
  g.strokeStyle='rgba(120,96,60,.06)';g.lineWidth=1;
  for(let i=0;i<70;i++){const x=r()*384,y=r()*384,a=r()*Math.PI;g.beginPath();g.moveTo(x,y);
    g.lineTo(x+Math.cos(a)*(6+r()*14),y+Math.sin(a)*(6+r()*14));g.stroke();}
  return GRAIN=c;
}
function pagePath(ctx,side){
  const r=7;ctx.beginPath();
  if(side==='l'){ctx.moveTo(GX,PY0);ctx.lineTo(PX0+r,PY0);ctx.quadraticCurveTo(PX0,PY0,PX0,PY0+r);
    ctx.lineTo(PX0,PY1-r);ctx.quadraticCurveTo(PX0,PY1,PX0+r,PY1);ctx.lineTo(GX,PY1);}
  else{ctx.moveTo(GX,PY0);ctx.lineTo(PX1-r,PY0);ctx.quadraticCurveTo(PX1,PY0,PX1,PY0+r);
    ctx.lineTo(PX1,PY1-r);ctx.quadraticCurveTo(PX1,PY1,PX1-r,PY1);ctx.lineTo(GX,PY1);}
  ctx.closePath();
}
/* กระดาษเปล่า: สันหนังสือด้านนอก เนื้อกระดาษ ร่องกลางเล่ม */
function drawPaper(ctx){
  /* ความหนาของปึกกระดาษ เห็นเฉพาะขอบนอกซ้าย-ขวา (นอกช่วงที่ใบกระดาษพลิก) */
  const tones=['#d9cfbb','#e2d9c6','#ebe3d2'];
  for(let k=3;k>=1;k--){
    ctx.fillStyle=tones[3-k];
    ctx.beginPath();ctx.moveTo(PX0+2,PY0+k*1.5);ctx.lineTo(PX0-k*4.2,PY0+k*3.2);
    ctx.lineTo(PX0-k*4.2,PY1+k*2.6);ctx.lineTo(PX0+2,PY1+k*1.2);ctx.closePath();ctx.fill();
    ctx.beginPath();ctx.moveTo(PX1-2,PY0+k*1.5);ctx.lineTo(PX1+k*4.2,PY0+k*3.2);
    ctx.lineTo(PX1+k*4.2,PY1+k*2.6);ctx.lineTo(PX1-2,PY1+k*1.2);ctx.closePath();ctx.fill();
  }
  for(const side of ['l','r']){
    ctx.save();pagePath(ctx,side);ctx.clip();
    ctx.fillStyle=side==='l'?'#f4eee1':'#f6f0e4';ctx.fillRect(0,0,W,H);
    ctx.globalAlpha=.9;ctx.fillStyle=ctx.createPattern(grain(),'repeat');ctx.fillRect(0,0,W,H);ctx.globalAlpha=1;
    /* ร่องกลางเล่มมืดลงเล็กน้อย ขอบนอกสว่างกว่า */
    const g=side==='l'?ctx.createLinearGradient(GX,0,GX-170,0):ctx.createLinearGradient(GX,0,GX+150,0);
    g.addColorStop(0,'rgba(84,62,32,.26)');g.addColorStop(.18,'rgba(84,62,32,.10)');g.addColorStop(1,'rgba(84,62,32,0)');
    ctx.fillStyle=g;ctx.fillRect(0,0,W,H);
    const v=ctx.createRadialGradient(side==='l'?(PX0+GX)/2:(GX+PX1)/2,(PY0+PY1)/2,200,side==='l'?(PX0+GX)/2:(GX+PX1)/2,(PY0+PY1)/2,620);
    v.addColorStop(0,'rgba(255,252,244,0)');v.addColorStop(1,'rgba(120,92,52,.08)');
    ctx.fillStyle=v;ctx.fillRect(0,0,W,H);
    ctx.restore();
  }
  ctx.fillStyle='rgba(70,50,24,.28)';ctx.fillRect(GX-.75,PY0,1.5,PY1-PY0);
}
function folio(ctx,n){
  ctx.save();ctx.font='italic 400 26px '+DISPLAY;ctx.fillStyle=INK_FAINT;ctx.textAlign='center';
  ctx.fillText('— '+(2*n+1)+' —',(PX0+GX)/2,PY1-34);
  ctx.fillText('— '+(2*n+2)+' —',(GX+PX1)/2,PY1-34);ctx.restore();
}
function botanyCorner(ctx,img,side,alpha){
  if(!img)return;
  ctx.save();pagePath(ctx,side);ctx.clip();ctx.globalAlpha=alpha||.2;
  const w=230,h=w*img.naturalHeight/img.naturalWidth;
  if(side==='l')ctx.drawImage(img,PX0-30,PY1-h+40,w,h);
  else ctx.drawImage(img,PX1-w+30,PY1-h+50,w,h);
  ctx.restore();
}
/* ไม่มีรูปสินค้า: วาดถ้วยเฉาก๊วยด้วยลายเส้นแทน */
function cupDoodle(ctx,cx,cy,rnd){
  ctx.save();ctx.strokeStyle=INK;ctx.lineWidth=3;ctx.lineCap='round';ctx.lineJoin='round';
  ctx.beginPath();ctx.ellipse(cx,cy-60,170,38,0,0,Math.PI*2);ctx.stroke();
  ctx.beginPath();ctx.moveTo(cx-170,cy-60);ctx.bezierCurveTo(cx-160,cy+110,cx+160,cy+110,cx+170,cy-60);ctx.stroke();
  ctx.fillStyle='rgba(43,39,33,.82)';
  for(let i=0;i<7;i++){const x=cx-110+i*36+(rnd()-.5)*10,y=cy-64+(rnd()-.5)*18;
    ctx.save();ctx.translate(x,y);ctx.rotate((rnd()-.5)*.6);ctx.fillRect(-14,-12,28,24);ctx.restore();}
  ctx.restore();
}

function spreadCanvas(){const c=document.createElement('canvas');c.width=W;c.height=H;return c;}
function drawItemSpread(ctx,page,n,art){
  const it=page.item,rnd=rng(it.id*977+13);
  drawPaper(ctx);
  botanyCorner(ctx,art.botanyL,'l');

  /* หน้าซ้าย: รูปเมนูแปะเทป */
  const lcx=(PX0+GX)/2,lcy=PY0+300,pw=540,ph=380,ang=(-2.4+rnd()*2.2)*Math.PI/180;
  const photo=art.photos[it.id];
  ctx.save();ctx.translate(lcx,lcy);ctx.rotate(ang);
  if(photo){
    ctx.shadowColor='rgba(52,36,14,.30)';ctx.shadowBlur=26;ctx.shadowOffsetY=10;
    ctx.fillStyle='#fbf8f1';ctx.fillRect(-pw/2-16,-ph/2-16,pw+32,ph+32);
    ctx.shadowColor='transparent';
    drawCover(ctx,photo,-pw/2,-ph/2,pw,ph,.5,.56);
    ctx.strokeStyle='rgba(43,39,33,.10)';ctx.lineWidth=1;ctx.strokeRect(-pw/2,-ph/2,pw,ph);
  }else{
    cupDoodle(ctx,0,10,rnd);
  }
  ctx.restore();
  if(photo){
    tape(ctx,lcx-pw/2+18,lcy-ph/2-8,150,40,-.62+rnd()*.15,'rgba(176,186,146,.62)',rnd);
    tape(ctx,lcx+pw/2-14,lcy-ph/2-6,150,40,.58-rnd()*.15,'rgba(214,194,150,.64)',rnd);
  }
  handText(ctx,'~ '+it.category+' ~',lcx,PY0+575,34,-.03,EARTH,'center');

  /* หน้าขวา: ชื่อ คำอธิบาย ราคา */
  const x0=GX+78,maxW=PX1-GX-150;
  ctx.save();ctx.textBaseline='alphabetic';
  ctx.font='400 25px '+THAI;ctx.fillStyle=INK_FAINT;
  ctx.fillText('เมนูที่ '+pageNo(n)+'   ·   '+it.category,x0,PY0+92);
  ctx.font='600 60px '+DISPLAY;ctx.fillStyle=INK;
  const tl=wrapLines(ctx,it.name,maxW,2);
  let y=PY0+176;
  tl.forEach(l=>{ctx.fillText(l,x0,y);y+=80;});
  scribble(ctx,x0,y-46,190,rnd,'rgba(139,94,52,.75)',3.2);
  ctx.font='400 28px '+THAI;ctx.fillStyle=INK_SOFT;
  const dl=wrapLines(ctx,it.description,maxW-20,tl.length>1?3:4);
  y+=8;dl.forEach(l=>{ctx.fillText(l,x0,y);y+=50;});
  ctx.font='400 104px '+DISPLAY;ctx.fillStyle=INK;
  const pt=priceText(it.price);ctx.fillText(pt,x0,PY1-104);
  const pw2=ctx.measureText(pt).width;
  ctx.restore();
  handText(ctx,'ทำสดใหม่ทุกวัน',x0+pw2+34,PY1-128,32,-.06,EARTH,'left');
  scribble(ctx,x0+pw2+34,PY1-112,200,rnd,'rgba(139,94,52,.6)',2.4);
  folio(ctx,n);
}
function drawCoverSpread(ctx,art){
  const rnd=rng(2026);
  drawPaper(ctx);
  botanyCorner(ctx,art.botanyL,'l');
  botanyCorner(ctx,art.botanyR,'r',.12);

  /* หน้าซ้าย: ภาพร้านในกรอบโค้งแบบซุ้มประตู */
  const cx=(PX0+GX)/2,aw=360,ah=480,ax=cx-aw/2,ay=PY0+80;
  const arch=(c,x,y,w,h)=>{c.beginPath();c.moveTo(x,y+h);c.lineTo(x,y+w/2);c.arc(x+w/2,y+w/2,w/2,Math.PI,0);c.lineTo(x+w,y+h);c.closePath();};
  if(art.hero){
    ctx.save();ctx.shadowColor='rgba(52,36,14,.22)';ctx.shadowBlur=24;ctx.shadowOffsetY=8;
    arch(ctx,ax,ay,aw,ah);ctx.fillStyle='#efe6d4';ctx.fill();ctx.restore();
    ctx.save();arch(ctx,ax,ay,aw,ah);ctx.clip();drawCover(ctx,art.hero,ax,ay,aw,ah,.5,.5);ctx.restore();
  }else{cupDoodle(ctx,cx,ay+ah/2,rnd);}
  ctx.save();ctx.strokeStyle='rgba(43,39,33,.55)';ctx.lineWidth=1.6;arch(ctx,ax-16,ay-16,aw+32,ah+32);ctx.stroke();ctx.restore();
  handText(ctx,DATA.coverNote,cx,ay+ah+74,34,-.035,EARTH,'center');

  /* หน้าขวา: ชื่อร้าน + สารบัญ */
  const x0=GX+78,x1=PX1-78;
  handText(ctx,'สมุดเมนู',x0,PY0+92,40,-.04,EARTH,'left');
  ctx.save();ctx.textBaseline='alphabetic';
  ctx.font='600 58px '+DISPLAY;ctx.fillStyle=INK;ctx.fillText(DATA.shopName,x0,PY0+170);
  ctx.font='400 26px '+THAI;ctx.fillStyle=INK_SOFT;ctx.fillText(DATA.tagline,x0,PY0+218);
  ctx.restore();
  scribble(ctx,x0,PY0+246,180,rnd,'rgba(139,94,52,.75)',3);
  const items=DATA.items,top=PY0+300,bottom=PY1-86;
  const rowH=Math.min(50,(bottom-top)/Math.max(1,items.length));
  const nameSize=Math.max(18,Math.min(27,rowH*.56));
  ctx.save();ctx.textBaseline='alphabetic';
  items.forEach((it,i)=>{
    const y=top+rowH*(i+.72);
    ctx.font='400 '+Math.round(nameSize*.82)+'px '+DISPLAY;ctx.fillStyle=INK_FAINT;ctx.textAlign='left';
    ctx.fillText(pageNo(i+1),x0,y);
    ctx.font='400 '+Math.round(nameSize)+'px '+THAI;ctx.fillStyle=INK;
    let name=it.name;const nx=x0+52,priceW=110;
    while(name.length>1&&ctx.measureText(name).width>x1-nx-priceW-24)name=name.slice(0,-1);
    if(name!==it.name)name=name.trimEnd()+'…';
    ctx.fillText(name,nx,y);
    const nw=ctx.measureText(name).width;
    ctx.font='400 '+Math.round(nameSize*1.15)+'px '+DISPLAY;ctx.textAlign='right';
    const pt=priceText(it.price),pw=ctx.measureText(pt).width;
    ctx.fillText(pt,x1,y);
    ctx.fillStyle='rgba(43,39,33,.30)';
    for(let d=nx+nw+14;d<x1-pw-12;d+=11)ctx.fillRect(d,y-4,2.2,2.2);
  });
  ctx.restore();
  handText(ctx,'พลิกหน้าถัดไป →',x1,PY1-44,30,-.03,EARTH,'right');
}
function toURL(canvas){
  return new Promise(res=>{
    try{canvas.toBlob(b=>res(b?URL.createObjectURL(b):canvas.toDataURL('image/png')),'image/webp',.92);}
    catch(e){res(null);}
  });
}
const nextFrame=()=>new Promise(r=>requestAnimationFrame(()=>r()));
async function buildPages(onCover){
  await fontsReady();
  const [botanyL,botanyR,hero]=await Promise.all([loadImg(DATA.art.botanyL),loadImg(DATA.art.botanyR),loadImg(DATA.art.hero)]);
  const art={botanyL,botanyR,hero,photos:{}};
  let c=spreadCanvas();drawCoverSpread(c.getContext('2d'),art);
  PAGES[0].url=await toURL(c);
  onCover();
  const photos=await Promise.all(DATA.items.map(it=>loadImg(it.image)));
  DATA.items.forEach((it,i)=>{art.photos[it.id]=photos[i];});
  for(let i=1;i<M;i++){
    await nextFrame();
    c=spreadCanvas();drawItemSpread(c.getContext('2d'),PAGES[i],i,art);
    PAGES[i].url=await toURL(c);
  }
}

/* ------------------------------------------------ the turning leaf */
const N=18;            /* strips — enough for a smooth curve          */
const SPAN=0.449;      /* gutter → outer page edge, as a fraction     */
const BETA=0.60;       /* peak curl of the arc, radians              */
let idx=0, turn=null;  /* turn = {dir, from, to, t}                   */
let strips=[];         /* the chain, kept for per-frame lighting       */

function el(t,c){const e=document.createElement(t);if(c)e.className=c;return e}
function imgEl(i,side){
  const im=new Image();im.className='sb-half-img '+side;
  im.draggable=false;im.alt='';im.src=PAGES[i].url;return im;
}

function halfEl(pos,i){
  const d=el('div','sb-half '+pos);
  d.appendChild(imgEl(i,pos));
  d.appendChild(el('div','gutter-shade '+pos));
  return d;
}
/* build the strip chain once per turn; background offsets are pure
   geometry, so they never need touching again while it animates */
function buildCurl(dir,from,to){
  strips=[];
  const c=el('div','curl '+dir);
  c.style.setProperty('--n',N);
  c.style.setProperty('--span',SPAN);
  let host=c;
  for(let i=0;i<N;i++){
    const s=el('div','strip');
    s.style.setProperty('--i',i);
    const gut='calc(var(--bw) * 0.5)';
    const sw='calc(var(--bw) * '+SPAN+' / '+N+')';
    const A='calc(-1 * ('+gut+' + '+i+' * '+sw+'))';         /* faces the from-page  */
    const B='calc('+(i+1)+' * '+sw+' - '+gut+')';            /* faces the to-page    */
    const f=el('div','face front'), b=el('div','face back');
    const dress=(e,url,px)=>{
      e.style.backgroundImage='url('+url+')';
      e.style.backgroundPositionX=px;
    };
    dress(f,PAGES[from].url, dir==='next'?A:B);
    dress(b,PAGES[to].url,   dir==='next'?B:A);
    f.appendChild(el('div','sh'));f.appendChild(el('div','gl'));
    b.appendChild(el('div','sh'));b.appendChild(el('div','gl'));
    s.appendChild(f);s.appendChild(b);
    if(i===N-1)s.classList.add('edge');
    host.appendChild(s);host=s;
    strips.push(s);
  }
  return c;
}
function applyTurn(t){
  const th=Math.PI*t;                       /* how far the leaf has swung */
  const beta=BETA*Math.sin(Math.PI*t);      /* it is flat at both ends    */
  const D=180/Math.PI;
  const tt=th+beta, td=2*beta/N;
  sb3d.style.setProperty('--tt',(tt*D).toFixed(2)+'deg');
  sb3d.style.setProperty('--td',(td*D).toFixed(3)+'deg');
  sb3d.style.setProperty('--shade',Math.sin(Math.PI*t).toFixed(3));
  fadeCaption(t);
  for(let i=0;i<strips.length;i++){
    const l1=Math.abs(Math.cos(tt-i*td));        /* facing at this strip's near edge */
    const l2=Math.abs(Math.cos(tt-(i+1)*td));    /* ...and at its far edge           */
    const st=strips[i].style;
    st.setProperty('--lit',l1.toFixed(3));
    st.setProperty('--a1',((1-l1)*.62).toFixed(3));
    st.setProperty('--a2',((1-l2)*.62).toFixed(3));
  }
}
function paint(){
  book.textContent='';
  if(!turn){
    const f=el('div','sb-full');
    const im=new Image();im.src=PAGES[idx].url;im.alt=PAGES[idx].title;
    im.draggable=false;
    f.appendChild(im);book.appendChild(f);
    sb3d.style.setProperty('--shade','0');
  }else{
    const next=turn.dir==='next';
    book.appendChild(halfEl('left', next?turn.from:turn.to));
    book.appendChild(halfEl('right',next?turn.to:turn.from));
    book.appendChild(buildCurl(turn.dir,turn.from,turn.to));
    applyTurn(turn.t);
  }
  const a=el('button','sb-zone sb-prev'),b=el('button','sb-zone sb-next');
  a.setAttribute('aria-label','หน้าก่อนหน้า');b.setAttribute('aria-label','หน้าถัดไป');
  book.appendChild(a);book.appendChild(b);
  layout();
  caption();
  marks();
  syncCta();
  if(typeof syncZoomLayer==='function')syncZoomLayer();
  if(typeof placeLoupe==='function')placeLoupe();
}
function caption(){
  capBox.textContent='';
  capOut=capIn=null;
  if(turn){
    capOut=el('p','sb-caption live');capOut.textContent=PAGES[turn.from].title;capBox.appendChild(capOut);
    capIn=el('p','sb-caption live');capIn.textContent=PAGES[turn.to].title;capBox.appendChild(capIn);
    fadeCaption(turn.t);
  }else{
    const p=el('p','sb-caption');p.textContent=PAGES[idx].title;capBox.appendChild(p);
  }
}
/* ลิงก์สั่งเมนูของหน้าที่เปิดอยู่ ซ่อนระหว่างพลิกหน้า */
function syncCta(){
  if(!cta)return;
  if(turn){cta.classList.add('wait');return;}
  const p=PAGES[idx];
  cta.href=p.href;
  cta.querySelector('.price').textContent=p.price!=null?priceText(p.price):'';
  cta.querySelector('.label').textContent=p.kind==='cover'?DATA.coverCta:DATA.itemCta;
  cta.setAttribute('aria-label',p.kind==='cover'?DATA.coverCta:(DATA.itemCta+' '+p.title));
  cta.classList.remove('wait');
}
let capOut=null,capIn=null;
function fadeCaption(t){
  if(!capOut||!capIn)return;
  /* the old title is gone before the new one arrives, so they never
     sit on top of each other mid-drag */
  const out=1-Math.max(0,Math.min(1,(t-0.10)/0.28));
  const inn=Math.max(0,Math.min(1,(t-0.56)/0.30));
  capOut.style.opacity=out.toFixed(3);
  capIn.style.opacity=inn.toFixed(3);
}
function layout(){
  sb3d.style.setProperty('--bw',book.clientWidth+'px');
}
addEventListener('resize',layout);

/* ------------------------------------------------------ spring loop */
let spring=null;
function animateTo(target,onDone,stiff,damp){
  spring={kind:'spring',v:0,target:target,done:onDone,k:stiff||150,c:damp||22};
  kick();
}
/* the riffle wants a fixed tempo, not a spring settling time */
function tweenTo(target,dur,onDone){
  spring={kind:'tween',from:turn?turn.t:0,target:target,dur:dur,e:0,done:onDone};
  kick();
}
let raf=null,last=0;
function tick(now){
  raf=null;
  const dt=Math.min(0.032,(now-last)/1000||0.016);last=now;
  if(spring&&turn){
    const s=spring;
    if(s.kind==='tween'){
      s.e+=dt;
      const k=Math.min(1,s.e/s.dur);
      turn.t=s.from+(s.target-s.from)*k;
      applyTurn(turn.t);
      if(k>=1){spring=null;const d=s.done;d&&d();}
    }else{
      const x=turn.t-s.target;
      s.v+= (-s.k*x - s.c*s.v)*dt;
      turn.t+=s.v*dt;
      if(Math.abs(turn.t-s.target)<0.002&&Math.abs(s.v)<0.02){
        turn.t=s.target;spring=null;
        applyTurn(turn.t);
        const d=s.done;d&&d();
      }else applyTurn(turn.t);
    }
  }
  viewSpring();
  const lmoved=loupeEase();
  /* kick() may already have queued the next frame from a done-callback */
  if((spring||viewActive||lmoved)&&raf===null) raf=requestAnimationFrame(tick);
}
function kick(){ if(raf===null){last=performance.now();raf=requestAnimationFrame(tick);} }

/* ------------------------------------------- tilt + zoom of the book */
const TILT_X=4.5, TILT_Y=7;      /* degrees — deliberately restrained   */
const ZOOM_MIN=0.9, ZOOM_MAX=1.5;
const view={rx:0,ry:0,z:1, trx:0,try_:0,tz:1};
let viewActive=false;
let lastZ=1;
function applyView(){
  sb3d.style.setProperty('--rx',view.rx.toFixed(2)+'deg');
  sb3d.style.setProperty('--ry',view.ry.toFixed(2)+'deg');
  sb3d.style.setProperty('--zoom',view.z.toFixed(3));
  /* the glass stays put, but the page under it has moved */
  if(view.z!==lastZ){lastZ=view.z;if(typeof placeLoupe==='function')placeLoupe();}
}
function viewSpring(){
  const e=0.14;
  let moved=false;
  for(const [k,t] of [['rx','trx'],['ry','try_'],['z','tz']]){
    const d=view[t]-view[k];
    if(Math.abs(d)>0.0006){view[k]+=d*e;moved=true;}
    else view[k]=view[t];
  }
  if(moved)applyView();
  viewActive=moved;
  return moved;
}
function setView(rx,ry,z){
  view.trx=Math.max(-TILT_X,Math.min(TILT_X,rx));
  view.try_=Math.max(-TILT_Y,Math.min(TILT_Y,ry));
  view.tz=Math.max(ZOOM_MIN,Math.min(ZOOM_MAX,z));
  viewActive=true;kick();
  if(typeof syncZoom==='function')syncZoom();
}
/* the book leans toward the cursor — no dragging, and never far */
function tiltTo(cx,cy){
  if(drag)return;                       /* hold still while a page is being turned */
  const r=book.getBoundingClientRect();
  if(!r.width)return;
  const nx=Math.max(-1,Math.min(1,(cx-(r.left+r.width/2))/(r.width*0.62)));
  const ny=Math.max(-1,Math.min(1,(cy-(r.top+r.height/2))/(r.height*0.9)));
  setView(-ny*TILT_X, nx*TILT_Y, view.tz);
}
addEventListener('pointermove',e=>{
  if(e.pointerType==='touch')return;
  tiltTo(e.clientX,e.clientY);
},{passive:true});
addEventListener('pointerout',e=>{if(!e.relatedTarget)setView(0,0,view.tz)});
addEventListener('blur',()=>setView(0,0,view.tz));
/* the wheel belongs to the page — zoom is on the toolbar, or a double click
   to come back to 100% */
stage.addEventListener('dblclick',()=>setView(view.trx,view.try_,1));

/* ------------------------------------------------------- pointer work */
let drag=null;
function bookRect(){return book.getBoundingClientRect()}
function hideHint(){hint.classList.add('gone')}

stage.addEventListener('pointerdown',e=>{
  if(e.button!==0)return;
  e.preventDefault();                     /* no text selection, no image drag */
  const onBook=e.target.closest('.sb-zone');
  stage.setPointerCapture(e.pointerId);
  hideHint();
  if(!onBook||introOn||!READY||M<2)return;
  const r=bookRect();
  const dir=(e.clientX-r.left)/r.width>0.5?'next':'prev';
  startTurn(dir,0);
  drag={dir:dir,x0:e.clientX,w:r.width,moved:0,vel:0,tPrev:performance.now()};
});
stage.addEventListener('pointermove',e=>{
  if(!drag)return;
  const dx=e.clientX-drag.x0;
  drag.moved=Math.max(drag.moved,Math.abs(dx));
  const raw=(drag.dir==='next'? -dx : dx)/(drag.w*0.62);
  const t=Math.max(0,Math.min(1,raw));
  const now=performance.now();
  drag.vel=(t-(turn?turn.t:0))/Math.max(0.001,(now-drag.tPrev)/1000);
  drag.tPrev=now;
  if(turn){turn.t=t;applyTurn(t);}
});
function endDrag(e){
  if(!drag)return;
  const d=drag;drag=null;
  if(!turn)return;
  if(d.moved<6){                              /* a tap, not a drag */
    commit();return;
  }
  const go = turn.t>0.42 || d.vel>1.1;
  if(go)commit(); else cancel();
}
stage.addEventListener('dragstart',e=>e.preventDefault());
stage.addEventListener('selectstart',e=>e.preventDefault());
stage.addEventListener('pointerup',endDrag);
stage.addEventListener('pointercancel',endDrag);

/* ------------------------------------------------------ turn control */
function startTurn(dir,t){
  spring=null;
  if(turn){idx=turn.to;turn=null;}      /* settle anything still in flight */
  if(typeof shoveLoupe==='function')shoveLoupe(dir);
  const from=idx;
  turn={dir:dir,from:from,to:dir==='next'?(from+1)%M:(from-1+M)%M,t:t||0};
  paint();
}
function commit(){
  if(!turn)return;
  if(REDUCED){idx=turn.to;turn=null;paint();return;}
  animateTo(1,()=>{idx=turn.to;turn=null;paint();},170,26);
  kick();
}
function cancel(){
  if(!turn)return;
  animateTo(0,()=>{turn=null;paint();},150,24);
  kick();
}
function step(dir){
  if(!READY||M<2)return;
  if(introOn)endIntro();
  if(turn){ /* finish whatever is in flight first */ idx=turn.to;turn=null; }
  startTurn(dir,0);commit();
}
function goTo(i){
  if(!READY)return;
  if(introOn)endIntro();
  if(i===idx)return;
  if(turn){idx=turn.to;turn=null;}
  const fwd=(i-idx+M)%M, back=(idx-i+M)%M;
  if(Math.min(fwd,back)===1){step(fwd===1?'next':'prev');return;}
  idx=i;paint();
}
document.getElementById('sbLeft').onclick=()=>step('prev');
document.getElementById('sbRight').onclick=()=>step('next');
addEventListener('keydown',e=>{
  if(e.key!=='ArrowLeft'&&e.key!=='ArrowRight')return;
  if(e.metaKey||e.ctrlKey||e.altKey)return;
  const t=e.target;
  if(t&&(t.tagName==='INPUT'||t.tagName==='TEXTAREA'||t.tagName==='SELECT'||t.isContentEditable))return;
  e.preventDefault();hideHint();
  step(e.key==='ArrowRight'?'next':'prev');
});
document.getElementById('heroDown').onclick=()=>{
  document.getElementById('about').scrollIntoView({behavior:'smooth',block:'start'});
};

/* --------------------------------------------------- loupe + controls */
const loupe=document.getElementById('loupe');
const lens=document.getElementById('loupeLens');
const mag=document.getElementById('loupeMag');
const zRead=document.getElementById('zRead');
const loupeBtn=document.getElementById('loupeBtn');
const zInBtn=document.getElementById('zIn'), zOutBtn=document.getElementById('zOut');
const MAG=2.3;
const DESK=getComputedStyle(document.documentElement).getPropertyValue('--paper').trim()||'#ece7dc';
let loupeOn=true, lx=null, ly=null, lgrab=null, lTarget=null;

function loupeSize(){return Math.round(Math.max(165,Math.min(262,book.clientWidth*0.235)));}
/* the loupe's own coordinate space: stage pixels in live mode (it sits
   outside the book's transform), book pixels otherwise */
function bookBox(){
  return {x:0,y:0,w:book.clientWidth,h:book.clientHeight};
}
/* park it on the desk at the lower right, half off the book */
function restLoupe(){
  const b=bookBox();
  lx=b.x+b.w*0.88; ly=b.y+b.h*0.855;
  placeLoupe();
}
/* The glass sits above the tilt, in the book's untransformed pixels, so the
   lean of the page never nudges it.  What the tilt does change is which part
   of the paper is under the glass, and only the scale matters enough to
   correct for: the book is drawn about its own centre. */
const zoomWrap=document.getElementById('zoomWrap');
const zoomInner=document.getElementById('zoomInner');
/* mirror whatever the book is currently showing into the magnified copy */
function syncZoomLayer(){
  zoomInner.textContent='';
  for(const c of book.children){
    if(c.classList.contains('sb-zone'))continue;      /* hit targets need no copy */
    zoomInner.appendChild(c.cloneNode(true));
  }
}
function placeLoupe(){
  if(lx===null)return;
  const B=bookBox(), bw=B.w, bh=B.h;
  if(!bw)return;
  const R=loupeSize()/2, bez=R*2*0.058;
  loupe.style.setProperty('--lr',R*2+'px');
  loupe.style.transform='translate3d('+(lx-R).toFixed(1)+'px,'+(ly-R).toFixed(1)+'px,0)';
  if(loupeOn)loupe.classList.add('on');

  /* where the paper's edges actually land once the book is scaled */
  const z=view.z, cx=bw/2, cy=bh/2;
  const x0=cx+(bw*.051-cx)*z, x1=cx+(bw*.949-cx)*z;
  const y0=cy+(bh*.218-cy)*z, y1=cy+(bh*.782-cy)*z;
  /* How far the glass's own centre is inside the paper.  The copy fades out
     as it wanders off the sheet, so you are left looking through plain
     glass rather than at a sliver of page on flat desk. */
  const nx=Math.max(x0,Math.min(lx,x1));
  const ny=Math.max(y0,Math.min(ly,y1));
  const inside=(lx>x0&&lx<x1&&ly>y0&&ly<y1)
    ? Math.min(lx-x0, x1-lx, ly-y0, y1-ly)
    : -Math.hypot(lx-nx,ly-ny);
  const k=Math.max(0,Math.min(1,(inside+R*0.30)/(R*0.55)));

  zoomWrap.style.opacity=(loupeOn?k:0).toFixed(3);
  if(k<=0.002)return;
  const r=(R-bez).toFixed(1);
  const mask='radial-gradient(circle '+r+'px at '+lx.toFixed(1)+'px '+ly.toFixed(1)+'px,'
    +'#000 calc(100% - 1px),transparent 100%)';
  zoomWrap.style.webkitMaskImage=mask;
  zoomWrap.style.maskImage=mask;
  /* the page point beneath the glass, magnified about that same spot so the
     lens keeps showing MAG times whatever is on screen */
  const px=cx+(lx-cx)/z, py=cy+(ly-cy)/z, s=MAG*z;
  zoomInner.style.transform='translate('+(lx-px*s).toFixed(1)+'px,'+(ly-py*s).toFixed(1)+'px) '
    +'scale('+s.toFixed(4)+')';
}
/* the leaf shoves the glass aside as it sweeps past */
function shoveLoupe(dir){
  if(!loupeOn||lx===null||lgrab)return;
  const b=bookBox();
  /* which page point the glass covers, once the book's scale is undone */
  const nx=(b.w/2+(lx-b.x-b.w/2)/view.z)/b.w, ny=(b.h/2+(ly-b.y-b.h/2)/view.z)/b.h;
  if(nx<0.02||nx>0.98||ny<0.17||ny>0.83)return;      /* already clear of the page */
  lTarget={x:b.x+b.w*(dir==='next'?0.12:0.88), y:b.y+b.h*0.855};
  kick();
}
function loupeEase(){
  if(!lTarget)return false;
  if(lgrab){lTarget=null;return false;}
  const dx=lTarget.x-lx, dy=lTarget.y-ly;
  if(Math.abs(dx)<0.5&&Math.abs(dy)<0.5){lx=lTarget.x;ly=lTarget.y;lTarget=null;placeLoupe();return false;}
  lx+=dx*0.17;ly+=dy*0.17;placeLoupe();
  return true;
}
loupe.addEventListener('pointerdown',e=>{
  if(!loupeOn||e.button!==0)return;
  e.preventDefault();e.stopPropagation();     /* never starts a page turn */
  lTarget=null;
  lgrab={cx:e.clientX,cy:e.clientY,lx0:lx,ly0:ly};
  loupe.classList.add('held');
  loupe.setPointerCapture(e.pointerId);
  hideHint();
});
loupe.addEventListener('pointermove',e=>{
  if(!lgrab)return;
  const b=bookBox(), R=loupeSize()/2;
  /* the glass carries none of the book's transform, so the cursor maps 1:1 */
  lx=Math.max(b.x-R*0.7,Math.min(b.x+b.w+R*0.7, lgrab.lx0+(e.clientX-lgrab.cx)));
  ly=Math.max(b.y-R*0.7,Math.min(b.y+b.h+R*1.0, lgrab.ly0+(e.clientY-lgrab.cy)));
  placeLoupe();
});
function dropLoupe(){lgrab=null;loupe.classList.remove('held');}
loupe.addEventListener('pointerup',dropLoupe);
loupe.addEventListener('pointercancel',dropLoupe);
loupeBtn.onclick=()=>{
  loupeOn=!loupeOn;
  loupeBtn.setAttribute('aria-pressed',String(loupeOn));
  loupe.classList.toggle('on',loupeOn);
  if(loupeOn&&lx===null)restLoupe();
};
addEventListener('resize',()=>{lx=null;restLoupe();});

function syncZoom(){
  zRead.textContent=Math.round(view.tz*100)+'%';
  zOutBtn.disabled=view.tz<=ZOOM_MIN+0.001;
  zInBtn.disabled=view.tz>=ZOOM_MAX-0.001;
}
zInBtn.onclick=()=>{setView(view.trx,view.try_,view.tz*1.16);hideHint();};
zOutBtn.onclick=()=>{setView(view.trx,view.try_,view.tz/1.16);hideHint();};

/* --------------------------------------------------------- the index */
/* สารบัญใต้สมุด: เมนูลำดับที่ i อยู่บนหน้าสมุดคู่ที่ i (คู่ที่ 0 คือปก) */
const plateList=document.getElementById('plateList');
PAGES.forEach((p,i)=>{
  if(p.kind!=='item')return;
  const li=el('li');
  const b=el('button','plate');
  b.type='button';
  b.innerHTML='<span class="n">'+pageNo(i)+'</span>'+
              '<span class="t"></span><span class="p"><span class="c"></span><b></b></span>';
  b.querySelector('.t').textContent=p.title;
  b.querySelector('.c').textContent=p.place;
  b.querySelector('b').textContent=priceText(p.price);
  b.dataset.page=i;
  b.onclick=()=>{goTo(i);document.getElementById('sketchbook').scrollIntoView({behavior:'smooth',block:'center'});};
  li.appendChild(b);plateList.appendChild(li);
});
function marks(){
  const cur=turn?turn.to:idx;
  plateList.querySelectorAll('.plate').forEach(b=>b.setAttribute('aria-current',Number(b.dataset.page)===cur?'true':'false'));
}

/* ---------------------------------------------------------- the riffle */
let riffle=null,riffleAt=0,introOn=false;
function endIntro(){
  introOn=false;wrap.classList.remove('intro','b2');
}
function riffleStep(){
  const s=riffle[riffleAt];
  wrap.classList.toggle('b2',s.bell>0.55);
  startTurn('next',0);
  tweenTo(1,s.dur,()=>{
    idx=turn.to;turn=null;
    riffleAt++;
    if(introOn&&riffleAt<riffle.length){paint();riffleStep();}
    else{endIntro();paint();}
  });
}
function startIntro(){
  const coarse=matchMedia('(max-width: 640px), (pointer: coarse)').matches;
  if(coarse||REDUCED||Q.has('nointro')||M<2){idx=LAND;paint();return;}
  const steps=M+LAND;
  riffle=[];
  for(let r=0;r<steps;r++){
    const bell=Math.sin(Math.PI*(r/(steps-1)));
    riffle.push({bell:bell,dur:0.26-0.19*bell});
  }
  riffleAt=0;introOn=true;wrap.classList.add('intro');
  riffleStep();
}

/* ------------------------------------------------------------- boot */
(async function boot(){
  idx=Q.has('shot')?(parseInt(Q.get('shot'),10)||0)%M:0;
  book.classList.add('loading');
  cta.classList.add('wait');
  applyView();
  await buildPages(()=>{
    book.classList.remove('loading');
    const keep=idx;idx=0;paint();idx=keep;
    cta.classList.add('wait');
  });
  await Promise.all(PAGES.map(p=>{
    const im=new Image();im.src=p.url;
    return im.decode?im.decode().catch(()=>{}):new Promise(r=>{im.onload=im.onerror=r});
  }));
  READY=true;
  paint();
  syncZoom();restLoupe();
  document.body.dataset.ready='1';
  if(Q.has('shot')){
    if(Q.has('t')){startTurn(Q.get('dir')||'next',parseFloat(Q.get('t')));}
    return;
  }
  setTimeout(startIntro,220);
})();
})();
