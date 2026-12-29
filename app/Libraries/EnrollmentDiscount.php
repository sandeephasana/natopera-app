<?php

namespace App\Libraries;

/**
 * V5.6.000 — the ONE place that knows how an enrollment discount turns a class fee
 * into the amount a student pays.
 *
 * nato_enrollments.discount_type says how to read nato_enrollments.discount:
 *   'percent' (default, every discount before V5.6.000) → discount is 0–100 %
 *   'amount'                                              → discount is a fixed $ off
 *
 * Every invoice price calculation (generateForClass, generateForEnrollment,
 * repriceForClassTransfer, syncClassFeeForClass) calls payable(), so the two
 * kinds can never be priced differently in different places.
 */
final class EnrollmentDiscount
{
    public const PERCENT = 'percent';
    public const AMOUNT  = 'amount';

    /** Normalise a stored/posted type; anything unknown is treated as percent. */
    public static function type($type): string
    {
        return $type === self::AMOUNT ? self::AMOUNT : self::PERCENT;
    }

    /**
     * Amount the student pays for $base after the discount. Never negative and
     * never more than $base — a legacy/corrupted value is clamped here (the same
     * safety net generateForEnrollment() has had since V2.0.020A).
     */
    public static function payable(float $base, $discount, $type = self::PERCENT): float
    {
        $d = max(0.0, (float) $discount);
        if (self::type($type) === self::AMOUNT) {
            return round(max(0.0, $base - $d), 2);
        }
        return round($base * (1 - min(100.0, $d) / 100), 2);
    }

    /** "20%" / "$500" / "$12.50" — for labels and history notes. */
    public static function label($discount, $type = self::PERCENT): string
    {
        $d = (float) $discount;
        if (self::type($type) === self::AMOUNT) {
            return '$' . (fmod($d, 1.0) == 0.0 ? number_format($d, 0) : number_format($d, 2));
        }
        return rtrim(rtrim(number_format($d, 2), '0'), '.') . '%';
    }

    /** True when the row carries any discount at all. */
    public static function has($discount): bool
    {
        return (float) $discount > 0.0001;
    }

    /**
     * Validation for user input. $classFee (when known) caps an amount discount so
     * a fee can never be discounted below $0.
     */
    public static function error(float $value, string $type, ?float $classFee = null): ?string
    {
        if ($value < 0) {
            return 'Discount cannot be negative.';
        }
        if (self::type($type) === self::PERCENT) {
            return $value > 100 ? 'Discount must be between 0% and 100%.' : null;
        }
        if ($value > 99999999.99) {
            return 'Discount amount is too large.';
        }
        if ($classFee !== null && $classFee > 0 && $value > $classFee + 0.001) {
            return 'Discount cannot be more than the class fee ($' . number_format($classFee, 2) . ').';
        }
        return null;
    }
}
