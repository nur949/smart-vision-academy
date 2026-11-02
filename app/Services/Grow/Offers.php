<?php

namespace App\Services\Grow;

use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\EnrollmentGroup;
use App\Models\EnrollmentGroupMember;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\User;
use App\Models\UserCredit;
use App\Notifications\StudentNotice;
use Illuminate\Validation\ValidationException;

/**
 * Course fee offers at admission: referral code OR group code, then account
 * credit, then an optional installment plan. The fee math lives only here and
 * always runs on the server:
 *
 *   base     = course price (after the course's own discounted fee)
 *   promo    = referral discount, or group discount once the group is full
 *   credits  = min(balance, credit cap % of base)
 *   promo + credits never exceed the max discount % of base
 *   net      = base - promo - credits (whole taka)
 *   due now  = net, or the first installment when paying in installments
 *
 * Group members who joined before the group was full get the same discount
 * later as account credit, because they usually paid already.
 */
class Offers
{
    public static function on(string $feature): bool
    {
        return (string) setting('grow_'.$feature.'_enabled', '1') === '1';
    }

    public static function referralDiscount(float $base): float
    {
        $value = (float) setting('grow_referral_discount', 500);
        $d = setting('grow_referral_discount_type', 'fixed') === 'percent' ? $base * $value / 100 : $value;

        return round(max(0, min($d, $base)));
    }

    /**
     * @return array{base: float, promo: float, credits: float, net: float, due_now: float, plan: string,
     *               installments: array<int, array{amount: float, due: string}>, referral: ?array, group: ?array,
     *               balance: float, notes: array<int, string>, errors: array<string, string>}
     */
    public static function quote(Course $course, User $user, array $input, bool $strict = true): array
    {
        $base = round($course->price());
        $q = ['base' => $base, 'promo' => 0.0, 'credits' => 0.0, 'net' => $base, 'due_now' => $base, 'plan' => 'full',
            'installments' => [], 'referral' => null, 'group' => null, 'balance' => 0.0, 'notes' => [], 'errors' => []];
        if ($base <= 0) {
            return $q;
        }

        $refCode = strtoupper(trim((string) ($input['referral_code'] ?? '')));
        $groupCode = strtoupper(trim((string) ($input['group_code'] ?? '')));
        if ($refCode !== '' && $groupCode !== '') {
            $q['errors']['referral_code'] = __('Use either a referral code or a group code, not both.');
        } elseif ($refCode !== '') {
            $r = self::checkReferral($refCode, $user, $base);
            is_string($r) ? $q['errors']['referral_code'] = $r : $q['referral'] = $r;
        } elseif ($groupCode !== '') {
            $g = self::checkGroup($groupCode, $course, $user, $base);
            is_string($g) ? $q['errors']['group_code'] = $g : $q['group'] = $g;
        }

        $maxOff = round($base * min(100, max(0, (float) setting('grow_max_discount_percent', 50))) / 100);
        $q['promo'] = (float) min($q['referral']['discount'] ?? $q['group']['discount'] ?? 0, $maxOff);

        if (self::on('credits')) {
            $q['balance'] = UserCredit::balance($user->id);
            if (! empty($input['use_credits']) && $q['balance'] > 0) {
                $cap = $base * min(100, max(0, (float) setting('grow_credit_cap_percent', 50))) / 100;
                $q['credits'] = (float) max(0, floor(min($q['balance'], $cap, $maxOff - $q['promo'], $base - $q['promo'])));
            }
        }
        $q['net'] = round(max(0, $base - $q['promo'] - $q['credits']));

        if (($input['pay_plan'] ?? 'full') === 'installments') {
            if (! $course->allow_installments) {
                $q['errors']['pay_plan'] = __('This course does not offer installments.');
            } else {
                $q['plan'] = 'installments';
                $q['installments'] = Installments::split($q['net'], (int) $course->installment_count);
            }
        }
        $q['due_now'] = $q['plan'] === 'installments' && $q['installments'] ? $q['installments'][0]['amount'] : $q['net'];

        if ($strict && $q['errors']) {
            throw ValidationException::withMessages($q['errors']);
        }

        return $q;
    }

    protected static function checkReferral(string $code, User $user, float $base): array|string
    {
        if (! self::on('referral')) {
            return __('Referral codes are not accepted right now.');
        }
        $owner = ReferralCode::where('code', $code)->with('user:id,phone,role,status')->first()?->user;
        if (! $owner || $owner->isStaff()) {
            return __('This referral code is not valid.');
        }
        if ($owner->id === $user->id || ($owner->phone && $owner->phone === $user->phone)) {
            return __('You cannot use your own referral code.');
        }
        if (Referral::where('referee_id', $user->id)->where('status', '!=', 'cancelled')->exists()) {
            return __('You have already used a referral code on an earlier admission.');
        }

        return ['code' => $code, 'referrer_id' => $owner->id, 'discount' => self::referralDiscount($base)];
    }

    protected static function checkGroup(string $code, Course $course, User $user, float $base): array|string
    {
        if (! self::on('group')) {
            return __('Group codes are not accepted right now.');
        }
        $group = EnrollmentGroup::where('code', $code)->where('course_id', $course->id)->first();
        if (! $group) {
            return __('This group code is not valid for this course.');
        }
        $others = $group->activeMembers()->where('user_id', '!=', $user->id)->count();
        $size = $others + 1;
        $full = $size >= $group->min_size;

        return [
            'id' => $group->id, 'code' => $group->code, 'size' => $size, 'min' => (int) $group->min_size,
            'percent' => (float) $group->discount_percent, 'full' => $full,
            'discount' => $full ? round($base * (float) $group->discount_percent / 100) : 0.0,
        ];
    }

    /** Record the offers on a new enrollment. Runs inside the admission transaction. */
    public static function attach(Enrollment $e, array $q): void
    {
        if ($q['base'] <= 0) {
            return;
        }
        if ($q['credits'] > 0) {
            User::whereKey($e->user_id)->lockForUpdate()->first();
            if (UserCredit::balance($e->user_id) + 0.001 < $q['credits']) {
                throw ValidationException::withMessages(['use_credits' => __('Your credit balance changed. Please check the amount and submit again.')]);
            }
            UserCredit::create(['user_id' => $e->user_id, 'amount' => -$q['credits'], 'type' => 'redeem', 'enrollment_id' => $e->id, 'note' => 'Used on '.$e->enrollment_no, 'created_by' => $e->user_id]);
        }
        if ($r = $q['referral']) {
            Referral::create([
                'referrer_id' => $r['referrer_id'], 'referee_id' => $e->user_id, 'enrollment_id' => $e->id, 'code' => $r['code'],
                'discount_amount' => min($r['discount'], $q['promo']), 'reward_amount' => round((float) setting('grow_referral_reward', 500)), 'status' => 'pending',
            ]);
        }
        if ($g = $q['group']) {
            $group = EnrollmentGroup::whereKey($g['id'])->lockForUpdate()->first();
            EnrollmentGroupMember::updateOrCreate(
                ['enrollment_group_id' => $group->id, 'user_id' => $e->user_id],
                ['enrollment_id' => $e->id, 'discount_amount' => $q['promo'], 'credited_at' => null],
            );
            self::completeGroup($group);
        }
        if ($q['plan'] === 'installments') {
            Installments::create($e, $q['installments']);
        }

        $e->forceFill(['pricing' => collect($q)->only(['base', 'promo', 'credits', 'net', 'due_now', 'plan'])->all() + [
            'referral_code' => $q['referral']['code'] ?? null, 'group_code' => $q['group']['code'] ?? null,
        ]])->save();
        ActivityLog::record('enrollment.offers', $e, 'Fee '.$q['base'].', discount '.$q['promo'].', credit '.$q['credits'].', net '.$q['net'].', plan '.$q['plan']);
    }

    /** Once a group is full, members who paid full price get their share back as credit. */
    public static function completeGroup(EnrollmentGroup $group): void
    {
        $members = $group->activeMembers()->with('enrollment.course')->get();
        if ($members->count() < $group->min_size) {
            return;
        }
        if (! $group->completed_at) {
            $group->forceFill(['completed_at' => now()])->save();
        }
        foreach ($members->where('credited_at', null)->filter(fn ($m) => (float) $m->discount_amount <= 0) as $m) {
            $base = (float) ($m->enrollment->pricing['base'] ?? $m->enrollment->course->price());
            $amount = round($base * (float) $group->discount_percent / 100);
            if ($amount <= 0) {
                continue;
            }
            UserCredit::create(['user_id' => $m->user_id, 'amount' => $amount, 'type' => 'group_discount', 'enrollment_id' => $m->enrollment_id, 'note' => 'Group '.$group->code.' is complete']);
            $m->forceFill(['discount_amount' => $amount, 'credited_at' => now()])->save();
            $m->user?->notify(new StudentNotice(
                'Your group is complete',
                'Group '.$group->code.' now has '.$members->count().' students. Your '.(float) $group->discount_percent.'% group discount ('.money($amount).') is added to your account credit for your next course or installment.',
                route('student.grow.index'), 'success'
            ));
        }
    }

    /** Called from EnrollmentService::approve(). */
    public static function approved(Enrollment $e): void
    {
        $referral = Referral::where('enrollment_id', $e->id)->where('status', 'pending')->first();
        if ($referral) {
            $referral->forceFill(['status' => 'rewarded', 'rewarded_at' => now()])->save();
            if ($referral->reward_amount > 0) {
                UserCredit::create(['user_id' => $referral->referrer_id, 'amount' => $referral->reward_amount, 'type' => 'referral_reward', 'enrollment_id' => $e->id, 'referral_id' => $referral->id, 'note' => 'Referral of '.$e->user?->name]);
                $referral->referrer?->notify(new StudentNotice(
                    'You earned referral credit',
                    $e->user?->name.' joined '.$e->course?->title.' with your code. '.money($referral->reward_amount).' is added to your account credit.',
                    route('student.grow.index'), 'success'
                ));
            }
        }
        Installments::firstPaid($e);
    }

    /** Called when an application is rejected or cancelled: undo pending offers. */
    public static function voided(Enrollment $e): void
    {
        Referral::where('enrollment_id', $e->id)->where('status', 'pending')->update(['status' => 'cancelled']);
        $used = -(float) UserCredit::where('enrollment_id', $e->id)->where('user_id', $e->user_id)->whereIn('type', ['redeem', 'refund'])->sum('amount');
        if ($used > 0) {
            UserCredit::create(['user_id' => $e->user_id, 'amount' => $used, 'type' => 'refund', 'enrollment_id' => $e->id, 'note' => 'Returned from '.$e->enrollment_no]);
        }
        \App\Models\EnrollmentInstallment::where('enrollment_id', $e->id)->whereIn('status', ['unpaid', 'pending'])->update(['status' => 'cancelled']);
    }
}
