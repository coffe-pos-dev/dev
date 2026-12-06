<?php
declare(strict_types=1);
require __DIR__.'/config.php';
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>((($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'))]);
session_set_save_handler(new PdoSessionHandler($pdo), true);
session_start();
header('Content-Type: application/json; charset=utf-8');
$in=json_decode(file_get_contents('php://input')?:'',true)?:[];
$a=$_GET['a']??'';
function out($d,int $c=200){http_response_code($c);echo json_encode($d,JSON_UNESCAPED_UNICODE);exit;}
function q(string $sql,array $p=[]){global $pdo;$s=$pdo->prepare($sql);$s->execute($p);return $s;}
function need(array $r){if(!in_array($_SESSION['role']??'',$r,true))out(['error'=>'forbidden'],403);}
function emit(string $ev,array $d=[]){$base=rtrim((string)getenv('WS_URL'),'/');$secret=(string)getenv('WS_SECRET');if($base===''||$secret==='')return;$c=curl_init($base.'/emit');curl_setopt_array($c,[CURLOPT_POST=>1,CURLOPT_POSTFIELDS=>json_encode(['secret'=>$secret,'event'=>$ev,'data'=>$d]),CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_TIMEOUT=>2,CURLOPT_RETURNTRANSFER=>1]);curl_exec($c);curl_close($c);}
function wsToken(){return hash_hmac('sha256',$_SESSION['uid'].'|'.$_SESSION['role'],(string)getenv('WS_SECRET'));}
function meInfo(){return ['id'=>$_SESSION['uid'],'name'=>$_SESSION['name'],'role'=>$_SESSION['role'],'csrf'=>$_SESSION['csrf'],'ws_token'=>wsToken(),'ws'=>(string)getenv('WS_PUBLIC')];}
if($_SERVER['REQUEST_METHOD']==='POST'&&!in_array($a,['login','setup'],true)){
  if(!hash_equals($_SESSION['csrf']??'',$_SERVER['HTTP_X_CSRF']??''))out(['error'=>'csrf'],419);}
if($a!=='me'&&$a!=='login'&&$a!=='setup'&&empty($_SESSION['uid']))out(['error'=>'auth'],401);
function recalc(int $bid){
  $s=q('SELECT status FROM order_items WHERE batch_id=?',[$bid])->fetchAll(PDO::FETCH_COLUMN);
  $st=!in_array('new',$s)&&!in_array('making',$s)?'done':(in_array('making',$s)||in_array('done',$s)?'making':'new');
  q('UPDATE batches SET status=? WHERE id=?',[$st,$bid]);return $st;}
function afterItem(int $bid){
  $st=recalc($bid);emit('batch:update',['batch_id'=>$bid]);
  if($st==='done'){$b=q('SELECT t.name tname FROM batches b JOIN orders o ON o.id=b.order_id JOIN tables t ON t.id=o.table_id WHERE b.id=?',[$bid])->fetch();
    emit('batch:done',['batch_id'=>$bid,'table'=>$b['tname']]);}}
try{switch($a){
case 'setup':
  if((int)q('SELECT COUNT(*) FROM users')->fetchColumn()>0)out(['error'=>'done'],403);
  $pw=(string)($in['password']??'');if(strlen($pw)<8)out(['error'=>'Mật khẩu tối thiểu 8 ký tự'],422);
  foreach([['admin','Quản lý',1],['staff','Nhân viên',2],['barista','Pha chế',3]] as $u)
    q('INSERT INTO users(username,name,password_hash,role_id) VALUES(?,?,?,?)',[$u[0],$u[1],password_hash($pw,PASSWORD_DEFAULT),$u[2]]);
  out(['ok'=>1]);
case 'login':
  $u=q('SELECT u.*,r.name rname FROM users u JOIN roles r ON r.id=u.role_id WHERE username=?',[trim((string)($in['username']??''))])->fetch();
  if(!$u||!password_verify((string)($in['password']??''),$u['password_hash'])){usleep(400000);out(['error'=>'Sai tài khoản hoặc mật khẩu'],401);}
  session_regenerate_id(true);
  $_SESSION=['uid'=>(int)$u['id'],'name'=>$u['name'],'role'=>$u['rname'],'csrf'=>bin2hex(random_bytes(16))];
  out(meInfo());
case 'me':
  if(empty($_SESSION['uid']))out(['error'=>'auth','needs_setup'=>(int)q('SELECT COUNT(*) FROM users')->fetchColumn()===0],401);
  out(meInfo());
case 'logout':session_destroy();out(['ok'=>1]);
case 'tables':out(q('SELECT * FROM tables ORDER BY area,sort,id')->fetchAll());
case 'menu':out(['categories'=>q('SELECT * FROM categories ORDER BY sort')->fetchAll(),
  'products'=>q('SELECT * FROM products'.(($_SESSION['role']??'')==='admin'?'':' WHERE active=1').' ORDER BY sort,id')->fetchAll()]);
case 'table_save':need(['admin']);
  $n=trim((string)($in['name']??''));if($n==='')out(['error'=>'Thiếu tên'],422);
  if(!empty($in['id']))q('UPDATE tables SET name=?,area=?,sort=?,status=COALESCE(?,status) WHERE id=?',[$n,trim((string)($in['area']??'Tầng 1')),(int)($in['sort']??0),in_array($in['status']??null,['free','busy','pay'],true)?$in['status']:null,(int)$in['id']]);
  else q('INSERT INTO tables(name,area,sort) VALUES(?,?,?)',[$n,trim((string)($in['area']??'Tầng 1')),(int)($in['sort']??0)]);
  emit('tables:changed');out(['ok'=>1]);
case 'table_delete':need(['admin']);
  if(q('SELECT COUNT(*) FROM orders WHERE table_id=?',[(int)$in['id']])->fetchColumn())out(['error'=>'Bàn đã có lịch sử đơn, không thể xóa'],409);
  q('DELETE FROM tables WHERE id=?',[(int)$in['id']]);emit('tables:changed');out(['ok'=>1]);
case 'product_save':need(['admin']);
  $f=[(int)$in['category_id'],trim((string)$in['name']),max(0,(int)$in['price']),trim((string)($in['image']??''))?:null,empty($in['active'])?0:1,(int)($in['sort']??0)];
  if($f[1]==='')out(['error'=>'Thiếu tên'],422);
  if(!empty($in['id']))q('UPDATE products SET category_id=?,name=?,price=?,image=?,active=?,sort=? WHERE id=?',[...$f,(int)$in['id']]);
  else q('INSERT INTO products(category_id,name,price,image,active,sort) VALUES(?,?,?,?,?,?)',$f);
  emit('menu:changed');out(['ok'=>1]);
case 'product_delete':need(['admin']);
  try{q('DELETE FROM products WHERE id=?',[(int)$in['id']]);}catch(PDOException){q('UPDATE products SET active=0 WHERE id=?',[(int)$in['id']]);}
  emit('menu:changed');out(['ok'=>1]);
case 'order_get':need(['staff','admin']);
  $o=q("SELECT * FROM orders WHERE table_id=? AND status='open'",[(int)($_GET['table_id']??0)])->fetch();
  if(!$o)out(['order'=>null,'items'=>[],'total'=>0]);
  $it=q('SELECT i.*,b.seq FROM order_items i JOIN batches b ON b.id=i.batch_id WHERE i.order_id=? ORDER BY i.id',[$o['id']])->fetchAll();
  out(['order'=>$o,'items'=>$it,'total'=>array_sum(array_map(fn($i)=>$i['price']*$i['qty'],$it))]);
case 'send':need(['staff','admin']);
  $items=$in['items']??[];$tid=(int)($in['table_id']??0);$key=(string)($in['client_key']??'');
  if(!is_array($items)||!$items||!$tid||!preg_match('/^[\w-]{8,36}$/',$key))out(['error'=>'invalid'],422);
  if(q('SELECT id FROM batches WHERE client_key=?',[$key])->fetch())out(['ok'=>1,'dup'=>1]);
  $pdo->beginTransaction();
  try{
    $o=q("SELECT id FROM orders WHERE table_id=? AND status='open' FOR UPDATE",[$tid])->fetch();
    if($o)$oid=(int)$o['id'];else{q('INSERT INTO orders(code,table_id,staff_id) VALUES(?,?,?)',['DH'.date('ymdHis').random_int(10,99),$tid,$_SESSION['uid']]);$oid=(int)$pdo->lastInsertId();}
    $seq=(int)q('SELECT COUNT(*)+1 FROM batches WHERE order_id=?',[$oid])->fetchColumn();
    q('INSERT INTO batches(order_id,seq,client_key,staff_id) VALUES(?,?,?,?)',[$oid,$seq,$key,$_SESSION['uid']]);$bid=(int)$pdo->lastInsertId();
    foreach($items as $i){$p=q('SELECT * FROM products WHERE id=? AND active=1',[(int)($i['product_id']??0)])->fetch();if(!$p)throw new RuntimeException('product');
      q('INSERT INTO order_items(order_id,batch_id,product_id,name,price,qty,note) VALUES(?,?,?,?,?,?,?)',[$oid,$bid,$p['id'],$p['name'],$p['price'],max(1,min(99,(int)($i['qty']??1))),mb_substr(trim((string)($i['note']??'')),0,200)]);}
    q("UPDATE tables SET status='busy' WHERE id=?",[$tid]);
    $pdo->commit();
  }catch(PDOException $e){$pdo->rollBack();if($e->getCode()==='23000')out(['ok'=>1,'dup'=>1]);throw $e;}
  catch(Throwable $e){$pdo->rollBack();out(['error'=>'Gửi đơn thất bại'],500);}
  emit('batch:new',['batch_id'=>$bid]);emit('tables:changed');out(['ok'=>1,'batch_id'=>$bid]);
case 'kitchen_list':need(['barista','admin']);
  $b=q("SELECT b.id,b.seq,b.status,b.created_at,o.code,t.name tname,u.name staff FROM batches b JOIN orders o ON o.id=b.order_id JOIN tables t ON t.id=o.table_id JOIN users u ON u.id=b.staff_id WHERE b.status<>'done' OR DATE(b.created_at)=CURDATE() ORDER BY b.id")->fetchAll();
  $ids=array_column($b,'id');$by=[];
  if($ids){foreach(q('SELECT id,batch_id,name,qty,note,status FROM order_items WHERE batch_id IN ('.implode(',',array_map('intval',$ids)).') ORDER BY id')->fetchAll() as $i)$by[$i['batch_id']][]=$i;}
  foreach($b as &$x)$x['items']=$by[$x['id']]??[];out($b);
case 'batch_start':need(['barista','admin']);
  q("UPDATE order_items SET status='making' WHERE batch_id=? AND status='new'",[(int)$in['id']]);afterItem((int)$in['id']);out(['ok'=>1]);
case 'item_status':need(['barista','admin']);
  $st=in_array($in['status']??'',['making','done'],true)?$in['status']:'done';
  $i=q('SELECT batch_id FROM order_items WHERE id=?',[(int)$in['id']])->fetch();if(!$i)out(['error'=>'404'],404);
  q('UPDATE order_items SET status=? WHERE id=?',[$st,(int)$in['id']]);afterItem((int)$i['batch_id']);out(['ok'=>1]);
case 'batch_done':need(['barista','admin']);
  q("UPDATE order_items SET status='done' WHERE batch_id=?",[(int)$in['id']]);afterItem((int)$in['id']);out(['ok'=>1]);
case 'alerts':need(['staff','admin']);
  $r=q("SELECT b.id,b.seq,t.name tname FROM batches b JOIN orders o ON o.id=b.order_id JOIN tables t ON t.id=o.table_id WHERE b.status='done' AND b.received=0 ORDER BY b.id")->fetchAll();
  foreach($r as &$x)$x['items']=q('SELECT name,qty,note FROM order_items WHERE batch_id=?',[$x['id']])->fetchAll();out($r);
case 'ack':need(['staff','admin']);q('UPDATE batches SET received=1 WHERE id=?',[(int)$in['id']]);out(['ok'=>1]);
case 'pay':need(['staff','admin']);
  $pdo->beginTransaction();
  $o=q("SELECT * FROM orders WHERE id=? AND status='open' FOR UPDATE",[(int)$in['order_id']])->fetch();
  if(!$o){$pdo->rollBack();out(['error'=>'Đơn không còn mở'],409);}
  $tot=(int)q('SELECT COALESCE(SUM(price*qty),0) FROM order_items WHERE order_id=?',[$o['id']])->fetchColumn();
  $rc=(int)($in['received']??0);if($rc<$tot){$pdo->rollBack();out(['error'=>'Tiền khách đưa chưa đủ'],422);}
  q('INSERT INTO payments(order_id,amount,received,change_amt,user_id) VALUES(?,?,?,?,?)',[$o['id'],$tot,$rc,$rc-$tot,$_SESSION['uid']]);
  q("UPDATE orders SET status='paid',paid_at=NOW() WHERE id=?",[$o['id']]);
  q("UPDATE tables SET status='free' WHERE id=?",[$o['table_id']]);$pdo->commit();
  emit('tables:changed');out(['ok'=>1,'change'=>$rc-$tot]);
case 'orders':need(['admin']);
  $f=['open','paid'];$s=$_GET['status']??'';
  $r=q('SELECT o.id,o.code,o.status,o.created_at,t.name tname,COALESCE((SELECT SUM(price*qty) FROM order_items WHERE order_id=o.id),0) total FROM orders o JOIN tables t ON t.id=o.table_id'.(in_array($s,$f,true)?' WHERE o.status=?':'').' ORDER BY o.id DESC LIMIT 200',in_array($s,$f,true)?[$s]:[])->fetchAll();
  out(['orders'=>$r,'revenue'=>q('SELECT DATE(created_at) d,SUM(amount) total,COUNT(*) n FROM payments GROUP BY d ORDER BY d DESC LIMIT 14')->fetchAll()]);
default:out(['error'=>'unknown'],404);
}}catch(Throwable $e){error_log($e->getMessage());out(['error'=>'Lỗi hệ thống'],500);}
