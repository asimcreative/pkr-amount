<?php

declare(strict_types=1);

namespace AsimCreative\PkrAmount;

use AsimCreative\PkrAmount\Internal\Decimal;
use InvalidArgumentException;

/**
 * Pakistani Rupee formatting for invoices, cheques and receipts.
 *
 * All methods accept int, float or numeric strings. Amounts are converted to
 * exact decimal strings first, so values like 19.99 or 0.1 + 0.2 are never
 * mangled by float arithmetic. Pass strings for amounts that must be exact
 * beyond float precision (more than about 15 significant digits).
 */
final class Pkr
{
    /** Default prefix used when $symbol is true. */
    public const SYMBOL = 'Rs.';

    public const SYMBOL_PKR = 'PKR';

    /** U+20A8 RUPEE SIGN. */
    public const SYMBOL_RUPEE_SIGN = '₨';

    /** Spelling used by short() by default: "12.5 Lac". */
    public const LAC = 'Lac';

    /** Spelling used by words() and cheque() by default: "One Lakh". */
    public const LAKH = 'Lakh';

    private const ONES = [
        '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen',
    ];

    private const TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    private function __construct()
    {
    }

    /**
     * Format with South Asian digit grouping.
     *
     *     Pkr::format(12345678.5)                  // "1,23,45,678.50"
     *     Pkr::format(12345678.5, symbol: true)    // "Rs. 1,23,45,678.50"
     *     Pkr::format(-1500, decimals: 0)          // "-1,500"
     *     Pkr::format(-1500, parentheses: true)    // "(1,500.00)"
     *
     * @param  int  $decimals  Fraction digits, rounded half away from zero.
     * @param  string|bool  $symbol  true for "Rs.", false for none, or any prefix such as "PKR" or "₨".
     * @param  bool  $parentheses  Show negatives as (1,500.00) instead of -1,500.00.
     */
    public static function format(
        int|float|string $amount,
        int $decimals = 2,
        string|bool $symbol = false,
        bool $parentheses = false,
    ): string {
        $value = Decimal::from($amount)->round($decimals);

        $number = self::group($value->integer) . ($decimals > 0 ? '.' . $value->fraction : '');

        return self::decorate($number, $value->negative, $symbol, $parentheses);
    }

    /**
     * Read a formatted amount back into a plain numeric string.
     *
     *     Pkr::parse('Rs. 1,23,456.50')   // "123456.50"
     *     Pkr::parse('1,500/-')           // "1500"
     *     Pkr::parse('(1,500.00)')        // "-1500.00"
     *
     * Accepts everything format() returns with its own symbols: an optional
     * Rs, Rs., PKR or ₨ prefix, lakh (1,23,456) or thousands (123,456)
     * grouping, and a minus sign or parentheses for negatives. The "/-" or
     * "/=" written after amounts on bills is dropped. Digits are never
     * rounded, and the result can be passed to every other method.
     *
     * @throws InvalidArgumentException for anything else, including commas in
     *                                  other places ("1,5" is not read as 1.5 or 15).
     */
    public static function parse(string $text): string
    {
        // Spreadsheets and web pages often put a no-break space after the symbol.
        $clean = trim(str_replace("\u{00A0}", ' ', $text));

        $parentheses = preg_match('/^\((.+)\)$/Ds', $clean, $m) === 1;
        $clean = $parentheses ? trim($m[1]) : $clean;

        $number = '(\d+|[1-9]\d{0,2}(?:,\d{3})+|[1-9]\d?(?:,\d{2})*,\d{3})((?:\.\d+)?)';
        $matched = preg_match('~^(-?)\s*(?:(?:Rs\.?|PKR|₨)\s*)?' . $number . '\s*(?:/[-=])?$~Diu', $clean, $m);

        if ($matched !== 1 || ($parentheses && $m[1] === '-')) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid amount.', $text));
        }

        $integer = ltrim(str_replace(',', '', $m[2]), '0');
        $value = ($integer === '' ? '0' : $integer) . $m[3];
        $negative = ($parentheses || $m[1] === '-') && trim($value, '0.') !== '';

        return ($negative ? '-' : '') . $value;
    }

    /**
     * Short, human-readable form using Thousand, Lac, Crore and Arab.
     *
     *     Pkr::short(950)          // "950"
     *     Pkr::short(45000)        // "45 Thousand"
     *     Pkr::short(1250000)      // "12.5 Lac"
     *     Pkr::short(23000000)     // "2.3 Crore"
     *     Pkr::short(5000000000)   // "5 Arab"
     *
     * Trailing zeros are dropped ("12 Lac", not "12.0 Lac"). A value that
     * rounds up to 100 of a unit moves to the next one (99,99,999 is "1 Crore").
     * From 100 Arab upwards the count of Arab is grouped: "1,250 Arab".
     *
     * @param  int  $precision  Maximum fraction digits.
     * @param  string  $lakh  Label for 1,00,000: "Lac" (default) or "Lakh".
     * @param  array<string, string>  $labels  Override labels by unit: thousand, lakh, crore, arab.
     *                                         e.g. ['thousand' => 'K'] for "45 K".
     * @param  string  $separator  Placed between the number and the label.
     * @param  string|bool  $symbol  true for "Rs.", false for none, or any prefix.
     *
     * @throws InvalidArgumentException for a negative precision or an unknown label key.
     */
    public static function short(
        int|float|string $amount,
        int $precision = 1,
        string $lakh = self::LAC,
        array $labels = [],
        string $separator = ' ',
        string|bool $symbol = false,
    ): string {
        if ($precision < 0) {
            throw new InvalidArgumentException('The precision must be zero or more.');
        }

        $unknown = array_diff(array_keys($labels), ['thousand', 'lakh', 'crore', 'arab']);
        if ($unknown !== []) {
            throw new InvalidArgumentException(sprintf(
                'Unknown label key "%s". Use thousand, lakh, crore or arab.',
                (string) reset($unknown),
            ));
        }

        $labels = array_replace([
            'thousand' => 'Thousand',
            'lakh' => $lakh,
            'crore' => 'Crore',
            'arab' => 'Arab',
        ], $labels);

        // Unit name => power of ten.
        $units = ['arab' => 9, 'crore' => 7, 'lakh' => 5, 'thousand' => 3];

        $value = Decimal::from($amount);
        $digits = strlen($value->integer);

        $unit = null;
        foreach ($units as $name => $power) {
            if ($digits > $power) {
                $unit = $name;
                break;
            }
        }

        while (true) {
            $scaled = $value->shiftLeft($unit === null ? 0 : $units[$unit])->round($precision);
            $next = self::nextUnit($unit);

            // 99.96 Lac rounds to 100 Lac, which reads better as 1 Crore.
            $limit = $unit === null ? 4 : 3;
            if ($next !== null && strlen($scaled->integer) >= $limit) {
                $unit = $next;
                continue;
            }

            break;
        }

        $fraction = $scaled->trimmedFraction();
        $number = self::group($scaled->integer) . ($fraction !== '' ? '.' . $fraction : '');

        if ($unit !== null) {
            $number .= $separator . $labels[$unit];
        }

        return self::decorate($number, $scaled->negative, $symbol, false);
    }

    /**
     * Amount in words, Pakistani numbering (Thousand, Lakh, Crore, Arab).
     *
     *     Pkr::words(123456.75)
     *     // "One Lakh Twenty-Three Thousand Four Hundred Fifty-Six Rupees and Seventy-Five Paisa"
     *
     * Paisa are rounded half away from zero to two digits first.
     *
     * @param  string  $lakh  Label for 1,00,000: "Lakh" (default) or "Lac".
     * @param  bool  $hyphen  "Twenty-Three" (default) or "Twenty Three".
     */
    public static function words(int|float|string $amount, string $lakh = self::LAKH, bool $hyphen = true): string
    {
        $value = Decimal::from($amount)->round(2);
        $paisa = (int) $value->fraction;

        if ($value->isZero()) {
            return 'Zero Rupees';
        }

        $parts = [];

        if ($value->integer !== '0') {
            $parts[] = self::integerWords($value->integer, $lakh, $hyphen)
                . ($value->integer === '1' ? ' Rupee' : ' Rupees');
        }

        if ($paisa > 0) {
            $parts[] = self::belowHundred($paisa, $hyphen) . ' Paisa';
        }

        return ($value->negative ? 'Minus ' : '') . implode(' and ', $parts);
    }

    /**
     * Amount in words as written on a cheque.
     *
     *     Pkr::cheque(123456.75)
     *     // "Rupees One Lakh Twenty-Three Thousand Four Hundred Fifty-Six and Seventy-Five Paisa Only"
     *
     * @param  string  $lakh  Label for 1,00,000: "Lakh" (default) or "Lac".
     * @param  bool  $hyphen  "Twenty-Three" (default) or "Twenty Three".
     *
     * @throws InvalidArgumentException for negative amounts.
     */
    public static function cheque(int|float|string $amount, string $lakh = self::LAKH, bool $hyphen = true): string
    {
        $value = Decimal::from($amount)->round(2);
        $paisa = (int) $value->fraction;

        if ($value->negative) {
            throw new InvalidArgumentException('A cheque amount cannot be negative.');
        }

        if ($value->isZero()) {
            return 'Rupees Zero Only';
        }

        if ($value->integer === '0') {
            return self::belowHundred($paisa, $hyphen) . ' Paisa Only';
        }

        $text = 'Rupees ' . self::integerWords($value->integer, $lakh, $hyphen);

        if ($paisa > 0) {
            $text .= ' and ' . self::belowHundred($paisa, $hyphen) . ' Paisa';
        }

        return $text . ' Only';
    }

    /**
     * South Asian grouping of a digit string: "12345678" => "1,23,45,678".
     */
    private static function group(string $digits): string
    {
        if (strlen($digits) <= 3) {
            return $digits;
        }

        $head = substr($digits, 0, -3);
        $head = (string) preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $head);

        return $head . ',' . substr($digits, -3);
    }

    private static function decorate(string $number, bool $negative, string|bool $symbol, bool $parentheses): string
    {
        $prefix = match (true) {
            $symbol === true => self::SYMBOL . ' ',
            $symbol === false, $symbol === '' => '',
            default => $symbol . ' ',
        };

        $text = $prefix . $number;

        if (! $negative) {
            return $text;
        }

        return $parentheses ? '(' . $text . ')' : '-' . $text;
    }

    private static function nextUnit(?string $unit): ?string
    {
        return match ($unit) {
            null => 'thousand',
            'thousand' => 'lakh',
            'lakh' => 'crore',
            'crore' => 'arab',
            default => null,
        };
    }

    /**
     * Words for a whole number given as a digit string.
     *
     * Groups from the right: hundreds (3 digits), then thousand, lakh and
     * crore (2 digits each); everything left is the count of Arab, which is
     * itself spelled out when it reaches 100 ("One Hundred Twenty-Three Arab").
     */
    private static function integerWords(string $digits, string $lakh, bool $hyphen): string
    {
        $digits = ltrim($digits, '0');

        if ($digits === '') {
            return 'Zero';
        }

        $padded = str_pad($digits, 10, '0', STR_PAD_LEFT);

        $arab = ltrim(substr($padded, 0, -9), '0');
        $crore = (int) substr($padded, -9, 2);
        $lakhs = (int) substr($padded, -7, 2);
        $thousand = (int) substr($padded, -5, 2);
        $hundreds = (int) substr($padded, -3);

        $parts = [];

        if ($arab !== '') {
            $parts[] = (strlen($arab) <= 2
                ? self::belowHundred((int) $arab, $hyphen)
                : self::integerWords($arab, $lakh, $hyphen)) . ' Arab';
        }

        if ($crore > 0) {
            $parts[] = self::belowHundred($crore, $hyphen) . ' Crore';
        }

        if ($lakhs > 0) {
            $parts[] = self::belowHundred($lakhs, $hyphen) . ' ' . $lakh;
        }

        if ($thousand > 0) {
            $parts[] = self::belowHundred($thousand, $hyphen) . ' Thousand';
        }

        if ($hundreds > 0) {
            $parts[] = self::belowThousand($hundreds, $hyphen);
        }

        return implode(' ', $parts);
    }

    private static function belowThousand(int $number, bool $hyphen): string
    {
        $hundreds = intdiv($number, 100);
        $rest = $number % 100;

        $parts = [];

        if ($hundreds > 0) {
            $parts[] = self::ONES[$hundreds] . ' Hundred';
        }

        if ($rest > 0) {
            $parts[] = self::belowHundred($rest, $hyphen);
        }

        return implode(' ', $parts);
    }

    private static function belowHundred(int $number, bool $hyphen): string
    {
        if ($number < 20) {
            return self::ONES[$number];
        }

        $tens = self::TENS[intdiv($number, 10)];
        $ones = $number % 10;

        return $ones === 0 ? $tens : $tens . ($hyphen ? '-' : ' ') . self::ONES[$ones];
    }
}
