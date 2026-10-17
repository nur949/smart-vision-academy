<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Human-friendly unique reference numbers. */
class Numbering
{
    /** Sequential per year, for example SVA-EN-26-00012. */
    public static function next(string $table, string $column, string $prefix): string
    {
        $base = $prefix.'-'.now()->timezone('Asia/Dhaka')->format('y').'-';
        $last = DB::table($table)->where($column, 'like', $base.'%')->orderByDesc('id')->value($column);
        $n = $last ? ((int) substr($last, strlen($base))) + 1 : 1;
        do {
            $ref = $base.str_pad((string) $n++, 5, '0', STR_PAD_LEFT);
        } while (DB::table($table)->where($column, $ref)->exists());
        return $ref;
    }

    public static function enrollment(): string
    {
        return self::next('enrollments', 'enrollment_no', 'SVA-EN');
    }

    public static function order(): string
    {
        return self::next('orders', 'order_no', 'SVA');
    }

    public static function training(): string
    {
        return self::next('training_registrations', 'registration_no', 'SVA-TR');
    }

    public static function inquiry(): string
    {
        return self::next('inquiries', 'reference', 'SVA-IQ');
    }

    /** Short attempt id for public test results, for example T7K2M9QX. */
    public static function attempt(): string
    {
        do {
            $code = Str::upper(Str::random(8));
        } while (DB::table('exam_attempts')->where('attempt_code', $code)->exists());
        return $code;
    }
}
