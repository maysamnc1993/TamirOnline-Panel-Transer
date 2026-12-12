<?php
use App\Support\CallRoom;
use App\Support\ChatravaRelease;
require __DIR__.'/../app/Support/CallRoom.php';
require __DIR__.'/../app/Support/ChatravaRelease.php';
function check($bool) { if(!$bool) throw new Exception('failed check at '.debug_backtrace()[0]['line']); }
function config($name){return $GLOBALS['settings'][$name]??null;}
$owner=new class {public $id='55'; public $mobile,$is_active,$mobile_verified_at,$first_name,$last_name; function getAuthIdentifier(){return $this->id;}};
foreach(['mobile'=>'09000000001','is_active'=>true,'mobile_verified_at'=>'yes','first_name'=>'امید','last_name'=>'اسماعیلی'] as $k=>$v)$owner->$k=$v;
check(!CallRoom::allowed($owner));
$settings=['callroom.owner_id'=>'55','callroom.owner_mobile'=>'09000000001'];
check(CallRoom::allowed($owner));check(!CallRoom::allowed(null));
foreach(['id'=>'54','mobile'=>'00000000000','is_active'=>false,'mobile_verified_at'=>null,'first_name'=>'شخص','last_name'=>'دیگر'] as $k=>$v){
  $u=clone $owner;$u->$k=$v;check(!CallRoom::allowed($u));
}
$items=[];
foreach(CallRoom::AREAS as $k=>$name) $items[]=(object)['name'=>'استان '.$name,'is_active'=>$k!=='025'];
$rows=CallRoom::coverage($items,['026'=>'off','025'=>'on']);
check(count($rows)===31);
foreach($rows as $r){check($r['site']===($r['code']!=='025'));check($r['effective']===($r['code']!=='026'));}
check(CallRoom::coverage([],[])[0]['effective']===null);
$items[]=$items[0];check(CallRoom::coverage($items,[])[0]['site']===null);
$key=openssl_pkey_new(['private_key_bits'=>3072,'private_key_type'=>OPENSSL_KEYTYPE_RSA]);
$mod=openssl_pkey_get_details($key)['rsa']['n'];$fp=hash('sha256',$mod);
$m=['version'=>'1.5.13.16','modulus'=>base64_encode($mod),'exponent'=>'AQAB','sha256'=>hash_file('sha256',__FILE__)];
openssl_sign("TamirOnline ChatrAva Setup v2\n1.5.13.16\n".$m['sha256'],$sig,$key,OPENSSL_ALGO_SHA256);
$m['signature']=base64_encode($sig);
check(ChatravaRelease::verify(json_encode($m),__FILE__,$fp)===$m);
foreach([['version'=>'1.5.13.17'],['sha256'=>str_repeat('a',64)],['signature'=>'invalid'],['version'=>'../bad'],['extra'=>'1'],[]] as $alter){
    try{ChatravaRelease::verify(json_encode($alter+$m),__FILE__,$alter?$fp:ChatravaRelease::SIGNER);throw new Exception('accepted');}catch(InvalidArgumentException){}
}
echo "PASS access, 31 provinces, overrides, missing/duplicate, release signature, tampering, wrong key\n";