const http=require('http'),crypto=require('crypto');
const {Server}=require('socket.io');
const SECRET=process.env.WS_SECRET||'',PORT=process.env.PORT||3001;
const eq=(a,b)=>{a=Buffer.from(String(a));b=Buffer.from(String(b));return a.length===b.length&&crypto.timingSafeEqual(a,b)};
const srv=http.createServer((q,r)=>{
  if(q.method==='POST'&&q.url==='/emit'){let b='';
    q.on('data',d=>{b+=d;if(b.length>1e5)q.destroy()});
    q.on('end',()=>{try{const j=JSON.parse(b);if(!eq(j.secret,SECRET)){r.writeHead(403);return r.end()}
      io.to('auth').emit(j.event,j.data||{});r.end('ok')}catch{r.writeHead(400);r.end()}});
  }else{r.writeHead(404);r.end()}});
const io=new Server(srv,{cors:{origin:process.env.ORIGIN||'*'}});
io.use((s,next)=>{const a=s.handshake.auth||{};
  const t=crypto.createHmac('sha256',SECRET).update(a.uid+'|'+a.role).digest('hex');
  eq(a.token,t)?next():next(new Error('unauthorized'))});
io.on('connection',s=>s.join('auth'));
srv.listen(PORT,()=>console.log('realtime on',PORT));
