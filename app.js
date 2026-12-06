const $=s=>document.querySelector(s),esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const vnd=n=>Number(n).toLocaleString('vi-VN')+'đ',S={csrf:'',me:null},root=$('#app');
const IC={out:'<svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>',
 plus:'<svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>',bell:'<svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/></svg>'};
async function api(a,b){const r=await fetch('api.php?a='+a,{method:b?'POST':'GET',headers:{'Content-Type':'application/json','X-CSRF':S.csrf},body:b?JSON.stringify(b):undefined,credentials:'same-origin'});
 const j=await r.json().catch(()=>({error:'Mất kết nối'}));if(!r.ok)throw j;return j}
const fail=e=>alert(e.error||'Lỗi');
function beep(f=880){try{const c=new AudioContext(),o=c.createOscillator(),g=c.createGain();o.frequency.value=f;o.connect(g);g.connect(c.destination);g.gain.setValueAtTime(.3,c.currentTime);g.gain.exponentialRampToValueAtTime(.001,c.currentTime+.7);o.start();o.stop(c.currentTime+.7)}catch{}}
function realtime(on){const s=document.createElement('script');s.src=S.me.ws+'/socket.io/socket.io.js';
 s.onload=()=>{const k=io(S.me.ws,{auth:{uid:S.me.id,role:S.me.role,token:S.me.ws_token},reconnection:true,reconnectionDelayMax:5000});
  k.on('connect',()=>on('sync'));k.onAny((e,d)=>on(e,d))};document.head.append(s)}
const shell=(t,body)=>{root.innerHTML=`<header><b>${t}</b><div class="row"><span class="mu">${esc(S.me.name)}</span><button id="lo">${IC.out}</button></div></header><main>${body}</main>`;
 $('#lo').onclick=async()=>{await api('logout',{});location.reload()}};
async function boot(){try{S.me=await api('me');S.csrf=S.me.csrf;
  ({staff:staff,barista:kitchen,admin:admin})[S.me.role]()}catch(e){login(e.needs_setup)}}
function login(setup){root.innerHTML=`<main style="max-width:380px"><h2>Coffee POS</h2><div class="card row" style="flex-direction:column;align-items:stretch">
 ${setup?'<p class="mu">Lần đầu: đặt mật khẩu chung cho 3 tài khoản admin / staff / barista (đổi sau).</p><input id="pw" type="password" placeholder="Mật khẩu (>= 8 ký tự)"><button class="p" id="go">Tạo tài khoản</button>'
 :'<input id="u" placeholder="Tài khoản" autocapitalize="none"><input id="pw" type="password" placeholder="Mật khẩu"><button class="p" id="go">Đăng nhập</button>'}</div></main>`;
 $('#go').onclick=async()=>{try{if(setup){await api('setup',{password:$('#pw').value});location.reload()}else{S.me=await api('login',{username:$('#u').value,password:$('#pw').value});location.reload()}}catch(e){fail(e)}}}
/* ---------- KITCHEN ---------- */
function kitchen(){shell('Pha chế','<div id="kl" class="grid" style="grid-template-columns:repeat(auto-fill,minmax(300px,1fr))"></div>');
 const L={new:'CHỜ PHA CHẾ',making:'ĐANG PHA CHẾ',done:'HOÀN THÀNH'};
 async function load(){const b=await api('kitchen_list'),ord={making:0,new:1,done:2};b.sort((x,y)=>ord[x.status]-ord[y.status]||x.id-y.id);
  $('#kl').innerHTML=b.map(x=>`<div class="card k ${x.status}"><div class="row" style="justify-content:space-between"><span class="big">${esc(x.tname)}</span><span class="mu">${esc(x.code)} #${x.seq}</span></div>
  <div class="mu">${x.created_at.slice(11,16)} - ${esc(x.staff)} - ${L[x.status]}</div><div style="margin:10px 0">${x.items.map(i=>`<div class="row" style="justify-content:space-between;padding:6px 0;border-top:1px solid var(--line)">
  <div><div class="big">${i.qty} x ${esc(i.name)}</div>${i.note?`<div style="color:var(--wa)">${esc(i.note)}</div>`:''}</div>
  ${i.status==='done'?'<span style="color:var(--ok)">XONG</span>':`<button class="g" data-i="${i.id}">DONE</button>`}</div>`).join('')}</div>
  ${x.status==='new'?`<button class="p" style="width:100%" data-s="${x.id}">BẮT ĐẦU PHA CHẾ</button>`:''}
  ${x.status!=='done'?`<button style="width:100%;margin-top:8px" data-d="${x.id}">HOÀN THÀNH TẤT CẢ</button>`:''}</div>`).join('')||'<p class="mu">Chưa có đơn.</p>';
  document.querySelectorAll('[data-i]').forEach(e=>e.onclick=()=>api('item_status',{id:+e.dataset.i,status:'done'}).catch(fail));
  document.querySelectorAll('[data-s]').forEach(e=>e.onclick=()=>api('batch_start',{id:+e.dataset.s}).catch(fail));
  document.querySelectorAll('[data-d]').forEach(e=>e.onclick=()=>api('batch_done',{id:+e.dataset.d}).catch(fail))}
 realtime((e)=>{if(e==='batch:new')beep(660);if(['sync','batch:new','batch:update','batch:done'].includes(e))load().catch(()=>{})});load()}
/* ---------- STAFF ---------- */
function staff(){let T=[],M={categories:[],products:[]},cur=null,cart=[],cat=0,qs='',od={items:[],total:0,order:null},al=[],key=crypto.randomUUID();
 const notes=['Ít đường','Không đá','Thêm sữa','Ít sữa','Nhiều đá'];
 shell('Nhân viên',`<div id="al"></div><div class="split"><div><div id="tl" class="grid"></div><div id="mn"></div></div><div id="rt"></div></div>`);
 const tot=()=>cart.reduce((s,i)=>s+i.price*i.qty,0);
 async function loadT(){T=await api('tables');drawT()}async function loadA(){al=await api('alerts');drawA()}
 async function loadO(){od=cur?await api('order_get&table_id='+cur.id):{items:[],total:0,order:null};drawR()}
 const cls={free:'free',busy:'busy',pay:'pay'},lb={free:'Trống',busy:'Đang phục vụ',pay:'Chờ thanh toán'};
 function drawT(){$('#tl').innerHTML=T.map(t=>`<button class="tb ${cls[t.status]}" data-t="${t.id}"><div class="big">${esc(t.name)}</div><div class="mu">${esc(t.area)} - ${lb[t.status]}</div></button>`).join('');
  document.querySelectorAll('[data-t]').forEach(b=>b.onclick=()=>{cur=T.find(t=>t.id==b.dataset.t);cart=[];key=crypto.randomUUID();drawM();loadO()})}
 function drawA(){$('#al').innerHTML=al.map(a=>`<div class="bar row" style="justify-content:space-between;margin-bottom:8px"><span>${IC.bell} Đồ uống bàn số ${esc(a.tname)} đã hoàn thành: ${a.items.map(i=>i.qty+' '+esc(i.name)).join(', ')}</span><button data-a="${a.id}">Đã nhận</button></div>`).join('');
  document.querySelectorAll('[data-a]').forEach(b=>b.onclick=async()=>{await api('ack',{id:+b.dataset.a});loadA()})}
 function drawM(){if(!cur){$('#mn').innerHTML='';return}
  const p=M.products.filter(p=>(!cat||p.category_id==cat)&&p.name.toLowerCase().includes(qs.toLowerCase()));
  $('#mn').innerHTML=`<h3>${esc(cur.name)}</h3><input id="q" placeholder="Tìm món" value="${esc(qs)}" style="width:100%"><div class="row" style="margin:10px 0"><button class="chip ${cat?'':'on'}" data-c="0">Tất cả</button>${M.categories.map(c=>`<button class="chip ${cat==c.id?'on':''}" data-c="${c.id}">${esc(c.name)}</button>`).join('')}</div>
  <div class="grid">${p.map(p=>`<button data-p="${p.id}"><b>${esc(p.name)}</b><div class="mu">${vnd(p.price)}</div></button>`).join('')}</div>`;
  $('#q').oninput=e=>{qs=e.target.value;const x=e.target.selectionStart;drawM();$('#q').focus();$('#q').setSelectionRange(x,x)};
  document.querySelectorAll('[data-c]').forEach(b=>b.onclick=()=>{cat=+b.dataset.c;drawM()});
  document.querySelectorAll('[data-p]').forEach(b=>b.onclick=()=>{const pr=M.products.find(x=>x.id==b.dataset.p),l=cart.find(c=>c.product_id==pr.id&&!c.note);l?l.qty++:cart.push({product_id:pr.id,name:pr.name,price:pr.price,qty:1,note:''});drawR()})}
 function drawR(){if(!cur){$('#rt').innerHTML='<p class="mu">Chọn bàn để gọi món.</p>';return}
  $('#rt').innerHTML=`<div class="card"><h3>Đơn mới</h3>${cart.map((c,i)=>`<div style="padding:8px 0;border-top:1px solid var(--line)"><div class="row" style="justify-content:space-between"><b>${esc(c.name)}</b><span>${vnd(c.price*c.qty)}</span></div>
  <div class="row"><button data-m="${i}">-</button><b>${c.qty}</b><button data-pl="${i}">+</button><button class="d" data-x="${i}">Xóa</button></div>
  <div class="row" style="margin-top:6px">${notes.map(n=>`<button class="chip ${c.note.includes(n)?'on':''}" data-n="${i}|${n}">${n}</button>`).join('')}</div>
  <input data-nt="${i}" placeholder="Ghi chú riêng" value="${esc(c.note)}" style="width:100%;margin-top:6px"></div>`).join('')||'<p class="mu">Chưa chọn món.</p>'}
  <div class="row" style="justify-content:space-between;margin:10px 0"><span>Tạm tính</span><span class="big">${vnd(tot())}</span></div>
  <button class="p" id="sd" style="width:100%" ${cart.length?'':'disabled'}>GỬI PHA CHẾ</button></div>
  <div class="card" style="margin-top:12px"><h3>Đã gọi</h3>${od.items.map(i=>`<div class="row" style="justify-content:space-between"><span>${i.qty} x ${esc(i.name)} ${i.note?'('+esc(i.note)+')':''} <span class="mu">lượt ${i.seq} - ${i.status}</span></span><span>${vnd(i.price*i.qty)}</span></div>`).join('')||'<p class="mu">Chưa có.</p>'}
  <div class="row" style="justify-content:space-between;margin:10px 0"><span>Tổng</span><span class="big">${vnd(od.total)}</span></div>
  ${od.order?`<input id="rc" type="number" inputmode="numeric" placeholder="Khách đưa" style="width:100%"><div id="ch" class="mu" style="margin:6px 0">Tiền thừa: 0đ</div><button class="g" id="py" style="width:100%">XÁC NHẬN THANH TOÁN</button>`:''}</div>`;
  const R=$('#rt');R.querySelectorAll('[data-m]').forEach(b=>b.onclick=()=>{const c=cart[b.dataset.m];if(--c.qty<1)cart.splice(b.dataset.m,1);drawR()});
  R.querySelectorAll('[data-pl]').forEach(b=>b.onclick=()=>{cart[b.dataset.pl].qty++;drawR()});R.querySelectorAll('[data-x]').forEach(b=>b.onclick=()=>{cart.splice(b.dataset.x,1);drawR()});
  R.querySelectorAll('[data-n]').forEach(b=>b.onclick=()=>{const[i,n]=b.dataset.n.split('|'),c=cart[i];c.note=c.note.includes(n)?c.note.replace(n,'').replace(/^[,\s]+|[,\s]+$/g,''):(c.note?c.note+', ':'')+n;drawR()});
  R.querySelectorAll('[data-nt]').forEach(b=>b.onchange=()=>{cart[b.dataset.nt].note=b.value});
  const sd=$('#sd');if(sd)sd.onclick=async()=>{sd.disabled=true;try{await api('send',{table_id:cur.id,client_key:key,items:cart.map(({product_id,qty,note})=>({product_id,qty,note}))});cart=[];key=crypto.randomUUID();await loadO()}catch(e){fail(e);sd.disabled=false}};
  const rc=$('#rc');if(rc){rc.oninput=()=>{$('#ch').textContent='Tiền thừa: '+vnd(Math.max(0,rc.value-od.total))};$('#py').onclick=async()=>{try{const r=await api('pay',{order_id:od.order.id,received:+rc.value});alert('Tiền thừa: '+vnd(r.change));cur=null;drawM();loadO();loadT()}catch(e){fail(e)}}}}
 api('menu').then(m=>{M=m;drawM()});loadT();loadA();drawR();
 realtime(e=>{if(e==='batch:done')beep(990);if(['sync','tables:changed','batch:done'].includes(e)){loadT();loadA();if(cur)loadO()}if(e==='menu:changed')api('menu').then(m=>{M=m;drawM()})})}
/* ---------- ADMIN ---------- */
function admin(){let tab='tables';shell('Quản lý',`<div class="row" id="tabs"></div><div id="v" style="margin-top:12px"></div>`);
 const tabs={tables:'Bàn',menu:'Thực đơn',orders:'Đơn hàng'};
 const draw=async()=>{$('#tabs').innerHTML=Object.entries(tabs).map(([k,v])=>`<button class="chip ${tab==k?'on':''}" data-tab="${k}">${v}</button>`).join('');
  document.querySelectorAll('[data-tab]').forEach(b=>b.onclick=()=>{tab=b.dataset.tab;draw()});await V[tab]()};
 const V={async tables(){const T=await api('tables');$('#v').innerHTML=`<div class="card row"><input id="tn" placeholder="Tên bàn"><input id="ta" placeholder="Khu vực" value="Tầng 1"><button class="p" id="add">${IC.plus} Thêm bàn</button></div>
  <p class="mu">${T.length} bàn - ${T.filter(t=>t.status=='free').length} trống</p><div class="grid">${T.map(t=>`<div class="card ${t.status}" style="border-width:2px"><b>${esc(t.name)}</b><div class="mu">${esc(t.area)}</div>
  <select data-st="${t.id}"><option value="free">Trống</option><option value="busy">Đang phục vụ</option><option value="pay">Chờ thanh toán</option></select><div class="row" style="margin-top:6px"><button data-rn="${t.id}">Sửa</button><button class="d" data-dl="${t.id}">Xóa</button></div></div>`).join('')}</div>`;
  T.forEach(t=>$(`[data-st="${t.id}"]`).value=t.status);
  $('#add').onclick=()=>api('table_save',{name:$('#tn').value,area:$('#ta').value}).then(draw).catch(fail);
  document.querySelectorAll('[data-st]').forEach(s=>s.onchange=()=>{const t=T.find(x=>x.id==s.dataset.st);api('table_save',{...t,status:s.value}).then(draw).catch(fail)});
  document.querySelectorAll('[data-rn]').forEach(b=>b.onclick=()=>{const t=T.find(x=>x.id==b.dataset.rn),n=prompt('Tên bàn',t.name),a=prompt('Khu vực',t.area);if(n)api('table_save',{...t,name:n,area:a||t.area}).then(draw).catch(fail)});
  document.querySelectorAll('[data-dl]').forEach(b=>b.onclick=()=>confirm('Xóa bàn?')&&api('table_delete',{id:+b.dataset.dl}).then(draw).catch(fail))},
 async menu(){const m=await api('menu');$('#v').innerHTML=`<div class="card row"><input id="pn" placeholder="Tên món"><input id="pp" type="number" placeholder="Giá"><select id="pc">${m.categories.map(c=>`<option value="${c.id}">${esc(c.name)}</option>`).join('')}</select><input id="pi" placeholder="URL hình"><button class="p" id="add">${IC.plus} Thêm món</button></div>
  <table>${m.products.map(p=>`<tr><td>${esc(p.name)}</td><td>${vnd(p.price)}</td><td><button data-tg="${p.id}">${p.active==1?'Đang bán':'Tắt'}</button></td><td><button data-ed="${p.id}">Sửa</button> <button data-up="${p.id}">Lên</button> <button class="d" data-dl="${p.id}">Xóa</button></td></tr>`).join('')}</table>`;
  $('#add').onclick=()=>api('product_save',{name:$('#pn').value,price:+$('#pp').value,category_id:+$('#pc').value,image:$('#pi').value,active:1,sort:m.products.length+1}).then(draw).catch(fail);
  const g=id=>m.products.find(p=>p.id==id);
  document.querySelectorAll('[data-tg]').forEach(b=>b.onclick=()=>{const p=g(b.dataset.tg);api('product_save',{...p,active:p.active==1?0:1}).then(draw)});
  document.querySelectorAll('[data-ed]').forEach(b=>b.onclick=()=>{const p=g(b.dataset.ed),n=prompt('Tên',p.name),pr=prompt('Giá',p.price);if(n&&pr)api('product_save',{...p,name:n,price:+pr}).then(draw).catch(fail)});
  document.querySelectorAll('[data-up]').forEach(b=>b.onclick=()=>{const p=g(b.dataset.up);api('product_save',{...p,sort:p.sort-1}).then(draw)});
  document.querySelectorAll('[data-dl]').forEach(b=>b.onclick=()=>confirm('Xóa món?')&&api('product_delete',{id:+b.dataset.dl}).then(draw))},
 async orders(){const r=await api('orders');$('#v').innerHTML=`<div class="card"><b>Doanh thu theo ngày</b><table>${r.revenue.map(d=>`<tr><td>${d.d}</td><td>${d.n} đơn</td><td>${vnd(d.total)}</td></tr>`).join('')}</table></div>
  <table style="margin-top:12px">${r.orders.map(o=>`<tr><td>${esc(o.code)}</td><td>${esc(o.tname)}</td><td>${o.created_at}</td><td>${o.status=='paid'?'Đã thanh toán':'Đang mở'}</td><td>${vnd(o.total)}</td></tr>`).join('')}</table>`}};
 draw();realtime(e=>{if(e==='tables:changed'&&tab==='tables')draw()})}
boot();
