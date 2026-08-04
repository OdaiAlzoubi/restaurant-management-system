<?php

namespace App\Shared\Helpers;

use Closure;
use Illuminate\Support\Facades\DB;

class OrderNumberGenerator
{
    public static function generate(string $prefix, Closure $existsChecker): string
    {
        $date = now()->format('Ymd');
        $like = $prefix.'-'.$date.'-%';

        $max = DB::table('orders')
            ->where('order_number', 'like', $like)
            ->max('order_number');

        $next = $max === null ? 1 : ((int) substr((string) $max, -4)) + 1;

        do {
            $candidate = sprintf('%s-%s-%04d', $prefix, $date, $next);
            $next++;
        } while ($existsChecker($candidate));

        return $candidate;
    }
}
