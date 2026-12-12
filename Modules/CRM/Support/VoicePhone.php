<?php

namespace Modules\CRM\Support;

final class VoicePhone
{
    public static function canonical(string $value): ?string
    {
        $digits = strtr(trim($value), array_combine(
            preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY),
            str_split('01234567890123456789')
        ));
        $number = preg_replace('/[\s().\-\x{200C}\x{200E}\x{200F}]+/u', '', $digits);
        if ($number === null) return null;
        $number = preg_replace('/^(?:\+98|0098|98)(?=[1-9]\d{9}$)/D', '0', $number);
        if (preg_match('/^9\d{9}$/D', $number)) $number = '0'.$number;
        return preg_match('/^0[1-9]\d{9}$/D', $number) ? $number : null;
    }

    public static function variants(string $number): array
    {
        $body = substr($number, 1);
        $all = [$number, $body, '+98'.$body, '98'.$body, '0098'.$body];
        foreach (['۰۱۲۳۴۵۶۷۸۹', '٠١٢٣٤٥٦٧٨٩'] as $alphabet) {
            $map = array_combine(str_split('0123456789'), preg_split('//u', $alphabet, -1, PREG_SPLIT_NO_EMPTY));
            $all[] = strtr($number, $map);
        }
        return $all;
    }
}
