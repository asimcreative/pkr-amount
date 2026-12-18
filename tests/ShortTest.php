<?php

declare(strict_types=1);

namespace AsimCreative\PkrAmount\Tests;

use AsimCreative\PkrAmount\Pkr;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ShortTest extends TestCase
{
    /**
     * @return iterable<string, array{int|float|string, string}>
     */
    public static function shortProvider(): iterable
    {
        yield 'zero' => [0, '0'];
        yield 'small' => [950, '950'];
        yield 'small with fraction' => [950.25, '950.3'];
        yield 'one thousand' => [1000, '1 Thousand'];
        yield 'thousands' => [45000, '45 Thousand'];
        yield 'thousands with fraction' => [45500, '45.5 Thousand'];
        yield 'one lac' => [100000, '1 Lac'];
        yield 'twelve and a half lac' => [1250000, '12.5 Lac'];
        yield 'one crore' => [10000000, '1 Crore'];
        yield 'two point three crore' => [23000000, '2.3 Crore'];
        yield 'one arab' => [1000000000, '1 Arab'];
        yield 'ninety nine arab' => [99000000000, '99 Arab'];
        yield 'hundred arab and above' => ['125000000000', '125 Arab'];
        yield 'thousands of arab are grouped' => ['125000000000000', '1,25,000 Arab'];
        yield 'numeric string' => ['7500000', '75 Lac'];
        yield 'trailing zero trimmed' => [1200000, '12 Lac'];
        yield 'rounds down' => [1240000, '12.4 Lac'];
        yield 'rounds half up' => [1250001, '12.5 Lac'];
    }

    #[DataProvider('shortProvider')]
    public function test_short_form(int|float|string $amount, string $expected): void
    {
        $this->assertSame($expected, Pkr::short($amount));
    }

    public function test_rounding_up_to_the_next_unit(): void
    {
        $this->assertSame('1 Thousand', Pkr::short(999.99));
        $this->assertSame('1 Lac', Pkr::short(99999));
        $this->assertSame('1 Crore', Pkr::short(9999999));
        $this->assertSame('1 Arab', Pkr::short(999999999));
        $this->assertSame('99.9 Lac', Pkr::short(9990000));
    }

    public function test_precision(): void
    {
        $this->assertSame('12.35 Lac', Pkr::short(1234567, precision: 2));
        $this->assertSame('12 Lac', Pkr::short(1234567, precision: 0));
        $this->assertSame('2.345 Crore', Pkr::short(23450000, precision: 3));
        $this->assertSame('1 Crore', Pkr::short(9999999, precision: 4));
        $this->assertSame('99.99999 Lac', Pkr::short(9999999, precision: 5));
    }

    public function test_lakh_spelling(): void
    {
        $this->assertSame('12.5 Lakh', Pkr::short(1250000, lakh: Pkr::LAKH));
    }

    public function test_custom_labels_and_separator(): void
    {
        $this->assertSame('45K', Pkr::short(45000, labels: ['thousand' => 'K'], separator: ''));
        $this->assertSame('2.3 Cr', Pkr::short(23000000, labels: ['crore' => 'Cr']));
        $this->assertSame('12.5 L', Pkr::short(1250000, labels: ['lakh' => 'L']));
        $this->assertSame('3 Arab', Pkr::short(3000000000, labels: ['crore' => 'Cr']));
    }

    public function test_unknown_label_key_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown label key "lac"');

        Pkr::short(1250000, labels: ['lac' => 'L']);
    }

    public function test_symbol(): void
    {
        $this->assertSame('Rs. 12.5 Lac', Pkr::short(1250000, symbol: true));
        $this->assertSame('PKR 2.3 Crore', Pkr::short(23000000, symbol: 'PKR'));
    }

    public function test_negative_values(): void
    {
        $this->assertSame('-12.5 Lac', Pkr::short(-1250000));
        $this->assertSame('-Rs. 45 Thousand', Pkr::short(-45000, symbol: true));
        $this->assertSame('0', Pkr::short(-0.04));
    }

    public function test_float_input_is_exact(): void
    {
        $this->assertSame('12.5 Lac', Pkr::short(12.5 * 100000));
        $this->assertSame('0.3', Pkr::short(0.1 + 0.2));
    }

    public function test_negative_precision_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Pkr::short(1000, precision: -1);
    }

    public function test_invalid_amount_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Pkr::short('twelve lac');
    }
}
