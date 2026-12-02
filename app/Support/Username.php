<?php

namespace App\Support;

use Illuminate\Validation\Rule;

class Username
{
    public const PATTERN = '/\A[\pL\pN][\pL\pN._-]*\z/u';

    public static function normalize(string $value): string
    {
        return mb_strtolower(trim($value));
    }

    public static function rules(?int $ignoreId = null): array
    {
        return ['required', 'string', 'min:3', 'max:64', 'regex:'.self::PATTERN, Rule::unique('users', 'username')->ignore($ignoreId)];
    }

    public static function legacy(?string $email, int $id, array &$used): string
    {
        $base = explode('@', $email ?? '')[0];
        $base = preg_replace('/[^\pL\pN._-]+/u', '', self::normalize($base));
        $base = ltrim($base, '._-');
        $base = mb_strlen($base) < 3 ? 'user'.$id : mb_substr($base, 0, 52);
        $candidate = $base;
        $suffix = 0;
        while (isset($used[$candidate])) {
            $candidate = $base.'_'.$id.($suffix > 0 ? '_'.$suffix : '');
            $suffix++;
        }
        $used[$candidate] = true;

        return $candidate;
    }
}
