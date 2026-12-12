<?php
namespace App\Support;

final class CallRoom
{
    public static function allowed($user): bool
    {
        if (!$user || !$user->is_active || !$user->mobile_verified_at) return false;
        $id = (string) config('callroom.owner_id');
        $mobile = preg_replace('/^(?:\\+98|0098|98)(?=9[0-9]{9}$)/','0',trim((string)$user->mobile));
        if (preg_match('/^9[0-9]{9}$/',$mobile)) $mobile='0'.$mobile;
        $name = strtr(trim($user->first_name).' '.trim($user->last_name),['ي'=>'ی','ك'=>'ک']);
        $expected = (string) config('callroom.owner_mobile');
        return $id !== '' && $id === (string) $user->getAuthIdentifier()
            && $name==='امید اسماعیلی'
            && preg_match('/^09[0-9]{9}$/D',$expected) && hash_equals($expected,$mobile);
    }

    public const AREAS = [
        '011'=>'مازندران','013'=>'گیلان','017'=>'گلستان','021'=>'تهران','023'=>'سمنان','024'=>'زنجان','025'=>'قم','026'=>'البرز','028'=>'قزوین',
        '031'=>'اصفهان','034'=>'کرمان','035'=>'یزد','038'=>'چهارمحال و بختیاری','041'=>'آذربایجان شرقی','044'=>'آذربایجان غربی','045'=>'اردبیل',
        '051'=>'خراسان رضوی','054'=>'سیستان و بلوچستان','056'=>'خراسان جنوبی','058'=>'خراسان شمالی','061'=>'خوزستان','066'=>'لرستان','071'=>'فارس',
        '074'=>'کهگیلویه و بویراحمد','076'=>'هرمزگان','077'=>'بوشهر','081'=>'همدان','083'=>'کرمانشاه','084'=>'ایلام','086'=>'مرکزی','087'=>'کردستان'
    ];

    public static function coverage(iterable $records, array $rules): array
    {
        $normalize = static fn($s) => preg_replace('/^استان|[\s‌ـ]+/u','',strtr(trim($s),['ي'=>'ی','ك'=>'ک','آ'=>'ا']));
        $map = [];
        foreach ($records as $p) $map[$normalize($p->name)][]=$p;
        $rows = [];
        foreach(self::AREAS as $code=>$name){
            $hits=$map[$normalize($name)]??[];
            $p=count($hits)===1 ? $hits[0] : null;
            $site=$p?->is_active === null ? null : (bool)$p->is_active;
            $mode=$rules[$code]??'auto';
            $effective=match($mode){'on'=>true,'off'=>false,default=>$site};
            $rows[]=compact('code','name','site','mode','effective');
        }
        return $rows;
    }
}