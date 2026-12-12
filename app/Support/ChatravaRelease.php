<?php
namespace App\Support;

use InvalidArgumentException;

final class ChatravaRelease
{
    public const SIGNER = '9fe61d250620b66cfbf2133cab9b4c243a8a3d0f13f55df13da13e01a5c97eeb';
    public const VERSION = '/\A(?:0|[1-9]\d{0,4})(?:\.(?:0|[1-9]\d{0,4})){3}\z/D';

    public static function verify(string $json, string $file, string $pin = self::SIGNER): array
    {
        $m = json_decode($json, true);
        foreach (['version','sha256','modulus','exponent','signature'] as $key) {
            if (!is_string($m[$key] ?? null)) throw new InvalidArgumentException();
        }
        $mod = base64_decode($m['modulus'], true);
        $sig = base64_decode($m['signature'], true);
        if (count($m) !== 5 || strlen($json)>4096 || !preg_match(self::VERSION, $m['version'])
            || max(array_map('intval',explode('.', $m['version']))) > 65535
            || !$mod || strlen($mod)!==384 || !hash_equals($pin,hash('sha256',$mod))
            || $m['exponent'] !== 'AQAB' || !$sig || strlen($sig)!==384
            || !hash_equals(hash_file('sha256',$file),$m['sha256'])) throw new InvalidArgumentException();

        // SubjectPublicKeyInfo for a 3072-bit RSA modulus with exponent 65537.
        $der = hex2bin('308201a2300d06092a864886f70d01010105000382018f003082018a0282018100').$mod.hex2bin('0203010001');
        $pem = "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der),64,"\n")."-----END PUBLIC KEY-----\n";
        $message = "TamirOnline ChatrAva Setup v2\n".$m['version']."\n".$m['sha256'];
        if (!$pem || openssl_verify($message,$sig,$pem,OPENSSL_ALGO_SHA256)!==1) throw new InvalidArgumentException();
        return $m;
    }
}