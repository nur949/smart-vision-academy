<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * One bKash / Nagad / Rocket / bank transaction ID may pay for one thing only.
 * Checks course admissions, book orders and training registrations together,
 * so the same screenshot cannot be reused across modules.
 */
class TrxGuard
{
    /** table => statuses that release the ID (rejected or cancelled submissions) */
    protected const SOURCES = [
        'enrollments' => ['rejected', 'cancelled'],
        'orders' => ['cancelled'],
        'training_registrations' => ['rejected', 'cancelled'],
        'enrollment_installments' => ['unpaid', 'cancelled'],
        'exam_purchases' => ['failed', 'cancelled'],
        'wallet_recharges' => ['failed', 'cancelled'],
    ];

    public static function inUse(?string $trx, ?string $exceptTable = null, ?int $exceptId = null): bool
    {
        $trx = strtoupper(trim((string) $trx));
        if ($trx === '') {
            return false;
        }
        foreach (self::SOURCES as $table => $released) {
            $q = DB::table($table)->where('transaction_id', $trx)->whereNotIn('status', $released);
            if ($table === $exceptTable && $exceptId) {
                $q->where('id', '!=', $exceptId);
            }
            if ($q->exists()) {
                return true;
            }
        }
        return false;
    }

    /**
     * Transaction IDs (from the given list) that appear on more than one
     * active record anywhere. Used to flag possible fraud on the verification screen.
     *
     * @return array<string, int> trx => number of records using it
     */
    public static function duplicates(iterable $ids): array
    {
        $ids = collect($ids)->filter()->map(fn ($v) => strtoupper((string) $v))->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }
        $counts = [];
        foreach (self::SOURCES as $table => $released) {
            DB::table($table)->whereIn('transaction_id', $ids)->whereNotIn('status', $released)
                ->selectRaw('UPPER(transaction_id) as trx, COUNT(*) as n')->groupBy('trx')->get()
                ->each(function ($r) use (&$counts) { $counts[$r->trx] = ($counts[$r->trx] ?? 0) + $r->n; });
        }
        return array_filter($counts, fn ($n) => $n > 1);
    }
}
