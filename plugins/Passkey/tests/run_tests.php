<?php
require __DIR__.'/../Libraries/WebAuthn.php';
use Passkey\Libraries\WebAuthn;
$pass=0;$fail=0;
function check($name,$cond){global $pass,$fail;if($cond){$pass++;echo "PASS $name\n";}else{$fail++;echo "FAIL $name\n";}}
function cborHead($major,$n){if($n<24)return chr(($major<<5)|$n);if($n<256)return chr(($major<<5)|24).chr($n);return chr(($major<<5)|25).pack('n',$n);}
function cborInt($n){return $n>=0?cborHead(0,$n):cborHead(1,-1-$n);}
function cborBytes($b){return cborHead(2,strlen($b)).$b;}
function cborText($t){return cborHead(3,strlen($t)).$t;}
function cborMap($pairs){$o=cborHead(5,count($pairs));foreach($pairs as $k=>$v)$o.=(is_int($k)?cborInt($k):cborText($k)).$v;return $o;}

// EC keypair
$res=openssl_pkey_new(array('curve_name'=>'prime256v1','private_key_type'=>OPENSSL_KEYTYPE_EC));
$details=openssl_pkey_get_details($res);
$x=str_pad($details['ec']['x'],32,"\x00",STR_PAD_LEFT);$y=str_pad($details['ec']['y'],32,"\x00",STR_PAD_LEFT);
$cose=cborMap(array(1=>cborInt(2),3=>cborInt(-7),-1=>cborInt(1),-2=>cborBytes($x),-3=>cborBytes($y)));
$credId=random_bytes(32);$rpId='intern.digi5.net';$origin='https://intern.digi5.net';
$challenge=WebAuthn::b64uEncode(random_bytes(32));
$authData=hash('sha256',$rpId,true).chr(0x45).pack('N',0).str_repeat("\x00",16).pack('n',strlen($credId)).$credId.$cose;
$att=cborMap(array('fmt'=>cborText('none'),'attStmt'=>cborMap(array()),'authData'=>cborBytes($authData)));
$clientData=json_encode(array('type'=>'webauthn.create','challenge'=>$challenge,'origin'=>$origin,'crossOrigin'=>false));
try{$cred=WebAuthn::verifyAttestation(WebAuthn::b64uEncode($att),$clientData,$challenge,$origin,$rpId,true);
 check('attestation none verifies',$cred['credential_id']===WebAuthn::b64uEncode($credId));
 check('pem valid',openssl_pkey_get_public($cred['public_key_pem'])!==false);
}catch(Throwable $e){check('attestation none verifies ('.$e->getMessage().')',false);}

// assertion
$challenge2=WebAuthn::b64uEncode(random_bytes(32));
$authData2=hash('sha256',$rpId,true).chr(0x05).pack('N',5);
$cd2=json_encode(array('type'=>'webauthn.get','challenge'=>$challenge2,'origin'=>$origin,'crossOrigin'=>false));
openssl_sign($authData2.hash('sha256',$cd2,true),$sig,$res,OPENSSL_ALGO_SHA256);
try{$sc=WebAuthn::verifyAssertion(WebAuthn::b64uEncode($authData2),$cd2,WebAuthn::b64uEncode($sig),$challenge2,$origin,$rpId,$cred['public_key_pem'],-7,0,true);
 check('assertion verifies',$sc===5);}catch(Throwable $e){check('assertion verifies ('.$e->getMessage().')',false);}
// wrong challenge rejected
try{WebAuthn::verifyAssertion(WebAuthn::b64uEncode($authData2),$cd2,WebAuthn::b64uEncode($sig),'wrong',$origin,$rpId,$cred['public_key_pem'],-7,0);check('wrong challenge rejected',false);}catch(Throwable $e){check('wrong challenge rejected',true);}
// sign count regression rejected
try{WebAuthn::verifyAssertion(WebAuthn::b64uEncode($authData2),$cd2,WebAuthn::b64uEncode($sig),$challenge2,$origin,$rpId,$cred['public_key_pem'],-7,5);check('sign count regression rejected',false);}catch(Throwable $e){check('sign count regression rejected',true);}
// tampered signature rejected
try{WebAuthn::verifyAssertion(WebAuthn::b64uEncode($authData2),$cd2,WebAuthn::b64uEncode(strrev($sig)),$challenge2,$origin,$rpId,$cred['public_key_pem'],-7,0);check('tampered sig rejected',false);}catch(Throwable $e){check('tampered sig rejected',true);}
// wrong origin rejected
try{WebAuthn::verifyAttestation(WebAuthn::b64uEncode($att),$clientData,$challenge,'https://evil.example',$rpId);check('wrong origin rejected',false);}catch(Throwable $e){check('wrong origin rejected',true);}
// RSA cose
$rsa=openssl_pkey_new(array('private_key_bits'=>2048,'private_key_type'=>OPENSSL_KEYTYPE_RSA));
$rd=openssl_pkey_get_details($rsa);
$rcose=cborMap(array(1=>cborInt(3),3=>cborInt(-257),-1=>cborBytes($rd['rsa']['n']),-2=>cborBytes($rd['rsa']['e'])));
$off=0;$parsed=WebAuthn::cborDecode($rcose,$off);
try{$rpem=WebAuthn::coseToPem($parsed);check('rsa cose to pem',openssl_pkey_get_public($rpem)!==false);}catch(Throwable $e){check('rsa cose ('.$e->getMessage().')',false);}

echo "\n$pass passed, $fail failed\n";exit($fail?1:0);
