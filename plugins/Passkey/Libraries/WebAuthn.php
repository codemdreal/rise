<?php
namespace Passkey\Libraries;
/** Minimal, dependency-free WebAuthn verification (ES256 + RS256, attestation "none"/packed self). */
class WebAuthn {
    public static function b64uEncode($bin){return rtrim(strtr(base64_encode($bin),'+/','-_'),'=');}
    public static function b64uDecode($s){$s=strtr((string)$s,'-_','+/');$p=strlen($s)%4;if($p)$s.=str_repeat('=',4-$p);$r=base64_decode($s,true);return $r===false?null:$r;}

    /** Minimal CBOR decoder -> PHP values (int keys preserved). */
    public static function cborDecode($bin,&$off=0){
        $len=strlen($bin); if($off>=$len) throw new \Exception('cbor eof');
        $b=ord($bin[$off++]); $major=$b>>5; $ai=$b&31;
        if($ai<24)$n=$ai; elseif($ai===24)$n=ord($bin[$off++]);
        elseif($ai===25){$n=unpack('n',substr($bin,$off,2))[1];$off+=2;}
        elseif($ai===26){$n=unpack('N',substr($bin,$off,4))[1];$off+=4;}
        elseif($ai===27){$hi=unpack('N',substr($bin,$off,4))[1];$lo=unpack('N',substr($bin,$off+4,4))[1];$off+=8;$n=$hi*4294967296+$lo;}
        elseif($ai===31) throw new \Exception('indefinite cbor unsupported');
        else throw new \Exception('bad cbor ai');
        switch($major){
            case 0: return $n;
            case 1: return -1-$n;
            case 2: case 3: $v=substr($bin,$off,$n);$off+=$n;return $v;
            case 4: $a=array();for($i=0;$i<$n;$i++)$a[]=self::cborDecode($bin,$off);return $a;
            case 5: $a=array();for($i=0;$i<$n;$i++){$k=self::cborDecode($bin,$off);$a[$k]=self::cborDecode($bin,$off);}return $a;
            case 6: return self::cborDecode($bin,$off);
            case 7:
                if($ai===20)return false; if($ai===21)return true; if($ai===22)return null;
                return $n;
        }
        throw new \Exception('bad cbor major');
    }

    public static function parseAuthData($authData,$withAttested=false){
        if(strlen($authData)<37) throw new \Exception('authData too short');
        $rpIdHash=substr($authData,0,32); $flags=ord($authData[32]);
        $signCount=unpack('N',substr($authData,33,4))[1];
        $out=array('rpIdHash'=>$rpIdHash,'flags'=>$flags,'up'=>(bool)($flags&1),'uv'=>(bool)($flags&4),'signCount'=>$signCount);
        if($withAttested){
            if(!($flags&64)) throw new \Exception('no attested credential data');
            if(strlen($authData)<55) throw new \Exception('attested data too short');
            $credIdLen=unpack('n',substr($authData,53,2))[1];
            $out['aaguid']=substr($authData,37,16);
            $out['credentialId']=substr($authData,55,$credIdLen);
            $off=55+$credIdLen;
            $out['coseKey']=self::cborDecode($authData,$off);
        }
        return $out;
    }

    /** COSE_Key -> PEM public key. Supports EC2 P-256 (-7) and RSA (-257). */
    public static function coseToPem($cose){
        $kty=$cose[1]??null; $alg=$cose[3]??null;
        if($kty===2){ // EC2
            if(($cose[-1]??null)!==1) throw new \Exception('only P-256 supported');
            $x=$cose[-2]??''; $y=$cose[-3]??'';
            if(strlen($x)!==32||strlen($y)!==32) throw new \Exception('bad EC point');
            $point="\x04".$x.$y;
            // SubjectPublicKeyInfo: id-ecPublicKey + prime256v1
            $spki=self::derSeq("\x30\x13\x06\x07\x2a\x86\x48\xce\x3d\x02\x01\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07"
                .self::derBitString($point));
            return self::pem($spki);
        }
        if($kty===3){ // RSA
            $n=$cose[-1]??''; $e=$cose[-2]??'';
            if($n===''||$e==='') throw new \Exception('bad RSA key');
            $rsa=self::derSeq(self::derInt($n).self::derInt($e));
            $spki=self::derSeq("\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00".self::derBitString($rsa));
            return self::pem($spki);
        }
        throw new \Exception('unsupported key type');
    }
    private static function pem($der){return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der),64,"\n")."-----END PUBLIC KEY-----\n";}
    private static function derLen($l){if($l<128)return chr($l);$b='';while($l>0){$b=chr($l&255).$b;$l>>=8;}return chr(128|strlen($b)).$b;}
    private static function derSeq($c){return "\x30".self::derLen(strlen($c)).$c;}
    private static function derBitString($c){$c="\x00".$c;return "\x03".self::derLen(strlen($c)).$c;}
    private static function derInt($bin){$bin=ltrim($bin,"\x00");if($bin===''||(ord($bin[0])&128))$bin="\x00".$bin;return "\x02".self::derLen(strlen($bin)).$bin;}

    public static function verifyClientData($clientDataJSON,$expectedType,$expectedChallengeB64u,$expectedOrigin){
        $cd=json_decode($clientDataJSON,true);
        if(!is_array($cd)) throw new \Exception('bad clientData');
        if(($cd['type']??'')!==$expectedType) throw new \Exception('clientData type mismatch');
        if(!hash_equals($expectedChallengeB64u,(string)($cd['challenge']??''))) throw new \Exception('challenge mismatch');
        if(($cd['origin']??'')!==$expectedOrigin) throw new \Exception('origin mismatch');
        return $cd;
    }

    /** Verify registration attestation. Returns credential array. */
    public static function verifyAttestation($attestationObjectB64u,$clientDataJSON,$challengeB64u,$origin,$rpId,$requireUv=false){
        self::verifyClientData($clientDataJSON,'webauthn.create',$challengeB64u,$origin);
        $bin=self::b64uDecode($attestationObjectB64u); if($bin===null) throw new \Exception('bad attestation encoding');
        $off=0; $att=self::cborDecode($bin,$off);
        $fmt=$att['fmt']??''; $authData=$att['authData']??'';
        if(!is_string($authData)||$authData==='') throw new \Exception('missing authData');
        $parsed=self::parseAuthData($authData,true);
        if(!hash_equals(hash('sha256',$rpId,true),$parsed['rpIdHash'])) throw new \Exception('rpId mismatch');
        if(!$parsed['up']) throw new \Exception('user presence required');
        if($requireUv&&!$parsed['uv']) throw new \Exception('user verification required');
        $pem=self::coseToPem($parsed['coseKey']);
        if($fmt==='packed'){
            $stmt=$att['attStmt']??array();
            if(!empty($stmt['x5c'])) throw new \Exception('packed x5c attestation not supported; use none');
            $sig=$stmt['sig']??''; $alg=$stmt['alg']??null;
            self::verifySignature($pem,$alg,$authData.hash('sha256',$clientDataJSON,true),$sig);
        } elseif($fmt!=='none'){
            throw new \Exception('unsupported attestation format: '.$fmt);
        }
        return array(
            'credential_id'=>self::b64uEncode($parsed['credentialId']),
            'public_key_pem'=>$pem,
            'alg'=>isset($parsed['coseKey'][3])?(int)$parsed['coseKey'][3]:-7,
            'sign_count'=>$parsed['signCount'],
            'aaguid'=>bin2hex($parsed['aaguid']),
        );
    }

    /** Verify login assertion against stored PEM. Returns new signCount. */
    public static function verifyAssertion($authenticatorDataB64u,$clientDataJSON,$signatureB64u,$challengeB64u,$origin,$rpId,$pem,$alg,$storedSignCount,$requireUv=false){
        self::verifyClientData($clientDataJSON,'webauthn.get',$challengeB64u,$origin);
        $authData=self::b64uDecode($authenticatorDataB64u); $sig=self::b64uDecode($signatureB64u);
        if($authData===null||$sig===null) throw new \Exception('bad assertion encoding');
        $parsed=self::parseAuthData($authData,false);
        if(!hash_equals(hash('sha256',$rpId,true),$parsed['rpIdHash'])) throw new \Exception('rpId mismatch');
        if(!$parsed['up']) throw new \Exception('user presence required');
        if($requireUv&&!$parsed['uv']) throw new \Exception('user verification required');
        self::verifySignature($pem,(int)$alg,$authData.hash('sha256',$clientDataJSON,true),$sig);
        if($parsed['signCount']>0 && $storedSignCount>0 && $parsed['signCount']<=$storedSignCount)
            throw new \Exception('sign count regression (possible cloned authenticator)');
        return $parsed['signCount'];
    }

    public static function verifySignature($pem,$alg,$data,$sig){
        if($alg===-7){ // ES256: authenticator sig is raw r||s in packed, DER in assertion per spec assertion is DER
            $ok=openssl_verify($data,$sig,$pem,OPENSSL_ALGO_SHA256);
            if($ok!==1 && strlen($sig)===64){ // try raw
                $r=ltrim(substr($sig,0,32),"\x00"); $s=ltrim(substr($sig,32,32),"\x00");
                if($r===''||(ord($r[0])&128))$r="\x00".$r;
                if($s===''||(ord($s[0])&128))$s="\x00".$s;
                $der=self::derSeq(self::derInt($r).self::derInt($s));
                $ok=openssl_verify($data,$der,$pem,OPENSSL_ALGO_SHA256);
            }
        } elseif($alg===-257){
            $ok=openssl_verify($data,$sig,$pem,OPENSSL_ALGO_SHA256);
        } else throw new \Exception('unsupported alg');
        if($ok!==1) throw new \Exception('signature verification failed');
    }
}
