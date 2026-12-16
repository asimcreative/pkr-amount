<?php

declare(strict_types=1);

namespace AsimCreative\PkrAmount\Internal;

use InvalidArgumentException;

/**
 * An exact decimal number held as digit strings, so amounts are never
 * pushed through float arithmetic.
 *
 * @internal
 */
final class Decimal
{
    private const MAX_EXPONENT = 1000;

    /**
     * @param  string  $integer  Digits only, no leading zeros ("0" for zero).
     * @param  string  $fraction  Digits only, may be empty.
     */
    private function __construct(
        public readonly bool $negative,
        public readonly string $integer,
        public readonly string $fraction,
    ) {
    }

    public static function from(int|float|string $value): self
    {
        if (is_int($value)) {
            return self::parse((string) $value);
        }

        if (is_float($value)) {
            if (! is_finite($value)) {
                throw new InvalidArgumentException('The amount must be a finite number.');
            }

            return self::parse(self::floatToString($value));
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            throw new InvalidArgumentException('The amount must not be an empty string.');
        }

        return self::parse($trimmed);
    }

    public function isZero(): bool
    {
        return $this->integer === '0' && trim($this->fraction, '0') === '';
    }

    /**
     * Round half away from zero to exactly $decimals fraction digits.
     */
    public function round(int $decimals): self
    {
        if ($decimals < 0) {
            throw new InvalidArgumentException('The number of decimals must be zero or more.');
        }

        if (strlen($this->fraction) <= $decimals) {
            return self::make($this->negative, $this->integer, str_pad($this->fraction, $decimals, '0'));
        }

        $digits = $this->integer . substr($this->fraction, 0, $decimals);

        if ((int) $this->fraction[$decimals] >= 5) {
            $digits = self::increment($digits);
        }

        if ($decimals === 0) {
            return self::make($this->negative, $digits, '');
        }

        return self::make(
            $this->negative,
            substr($digits, 0, -$decimals),
            substr($digits, -$decimals),
        );
    }

    /**
     * Divide by 10^$places by moving the decimal point to the left.
     */
    public function shiftLeft(int $places): self
    {
        if ($places <= 0) {
            return $this;
        }

        $integer = str_pad($this->integer, $places + 1, '0', STR_PAD_LEFT);

        return self::make(
            $this->negative,
            substr($integer, 0, -$places),
            substr($integer, -$places) . $this->fraction,
        );
    }

    /**
     * The fraction without trailing zeros.
     */
    public function trimmedFraction(): string
    {
        return rtrim($this->fraction, '0');
    }

    private static function make(bool $negative, string $integer, string $fraction): self
    {
        $integer = ltrim($integer, '0');
        $integer = $integer === '' ? '0' : $integer;

        $isZero = $integer === '0' && trim($fraction, '0') === '';

        return new self($negative && ! $isZero, $integer, $fraction);
    }

    /**
     * Accepts plain decimals ("-1234.50", "+.5", "7.") and scientific
     * notation ("1.5e6").
     */
    private static function parse(string $value): self
    {
        $matched = preg_match('/^([+-]?)(\d*)(?:\.(\d*))?(?:[eE]([+-]?\d+))?$/D', $value, $m);

        if ($matched !== 1 || ($m[2] === '' && ($m[3] ?? '') === '')) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid amount.', $value));
        }

        $negative = $m[1] === '-';
        $integer = $m[2];
        $fraction = $m[3] ?? '';
        $exponent = isset($m[4]) && $m[4] !== '' ? (int) $m[4] : 0;

        if (abs($exponent) > self::MAX_EXPONENT) {
            throw new InvalidArgumentException(sprintf('"%s" is out of the supported range.', $value));
        }

        if ($exponent !== 0) {
            $digits = $integer . $fraction;
            $point = strlen($integer) + $exponent;

            if ($point <= 0) {
                $integer = '0';
                $fraction = str_repeat('0', -$point) . $digits;
            } elseif ($point >= strlen($digits)) {
                $integer = $digits . str_repeat('0', $point - strlen($digits));
                $fraction = '';
            } else {
                $integer = substr($digits, 0, $point);
                $fraction = substr($digits, $point);
            }
        }

        return self::make($negative, $integer, rtrim($fraction, '0'));
    }

    /**
     * The shortest decimal string that converts back to exactly the same
     * float. 19.99 becomes "1.999e+1" (not 19.989999...), and
     * 0.1 + 0.2 becomes "3.0000000000000004e-1".
     *
     * This does not depend on the "precision" or "serialize_precision"
     * ini settings.
     */
    private static function floatToString(float $value): string
    {
        if ($value === 0.0) {
            return '0';
        }

        $string = '';

        for ($precision = 0; $precision < 17; $precision++) {
            // Some locales print a decimal comma; %e never adds grouping.
            $string = str_replace(',', '.', sprintf('%.' . $precision . 'e', $value));

            if ((float) $string === $value) {
                break;
            }
        }

        return $string;
    }

    private static function increment(string $digits): string
    {
        $i = strlen($digits) - 1;

        while ($i >= 0) {
            if ($digits[$i] !== '9') {
                $digits[$i] = (string) ((int) $digits[$i] + 1);

                return $digits;
            }

            $digits[$i] = '0';
            $i--;
        }

        return '1' . $digits;
    }
}
