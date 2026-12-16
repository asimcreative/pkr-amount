<?php

declare(strict_types=1);

namespace AsimCreative\PkrAmount\Tests;

use AsimCreative\PkrAmount\Pkr;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FormatTest extends TestCase
{
    /**
     * @return iterable<string, array{int|float|string, string}>
     */
    public static function groupingProvider(): iterable
    {
        yield 'zero' => [0, '0.00'];
        yield 'single digit' => [5, '5.00'];
        yield 'hundreds' => [999, '999.00'];
        yield 'thousand' => [1000, '1,000.00'];
        yield 'ten thousand' => [10000, '10,000.00'];
        yield 'lakh' => [100000, '1,00,000.00'];
        yield 'ten lakh' => [1000000, '10,00,000.00'];
        yield 'crore' => [10000000, '1,00,00,000.00'];
        yield 'arab' => [1000000000, '1,00,00,00,000.00'];
        yield 'readme example' => [12345678.5, '1,23,45,678.50'];
        yield 'mixed' => [123456, '1,23,456.00'];
        yield 'numeric string' => ['98765432.1', '9,87,65,432.10'];
        yield 'beyond int range as string' => ['123456789012345678901234', '1,23,45,67,89,01,23,45,67,89,01,234.00'];
    }

    #[DataProvider('groupingProvider')]
    public function test_south_asian_grouping(int|float|string $amount, string $expected): void
    {
        $this->assertSame($expected, Pkr::format($amount));
    }

    public function test_decimals_option(): void
    {
        $this->assertSame('1,23,457', Pkr::format(123456.5, decimals: 0));
        $this->assertSame('1,23,456.5', Pkr::format(123456.5, decimals: 1));
        $this->assertSame('1,23,456.500', Pkr::format(123456.5, decimals: 3));
        $this->assertSame('0', Pkr::format(0, decimals: 0));
    }

    public function test_rounding_is_half_away_from_zero(): void
    {
        $this->assertSame('1.01', Pkr::format(1.005));
        $this->assertSame('1.01', Pkr::format('1.005'));
        $this->assertSame('2.68', Pkr::format(2.675));
        $this->assertSame('-1.01', Pkr::format(-1.005));
        $this->assertSame('1.00', Pkr::format('1.004999'));
        $this->assertSame('10,00,000.00', Pkr::format('999999.995'));
        $this->assertSame('1,000', Pkr::format(999.5, decimals: 0));
    }

    public function test_float_artifacts_do_not_leak(): void
    {
        $this->assertSame('0.30', Pkr::format(0.1 + 0.2));
        $this->assertSame('19.99', Pkr::format(19.99));
        $this->assertSame('0.30000000000000004', Pkr::format(0.1 + 0.2, decimals: 17));
        $this->assertSame('1,159.80', Pkr::format(19.33 * 60));
        $this->assertSame('8,192.00', Pkr::format(81.92 * 100));
    }

    public function test_symbol_option(): void
    {
        $this->assertSame('Rs. 1,500.00', Pkr::format(1500, symbol: true));
        $this->assertSame('PKR 1,500.00', Pkr::format(1500, symbol: Pkr::SYMBOL_PKR));
        $this->assertSame('₨ 1,500.00', Pkr::format(1500, symbol: Pkr::SYMBOL_RUPEE_SIGN));
        $this->assertSame('1,500.00', Pkr::format(1500, symbol: false));
        $this->assertSame('1,500.00', Pkr::format(1500, symbol: ''));
    }

    public function test_negative_numbers(): void
    {
        $this->assertSame('-1,23,456.00', Pkr::format(-123456));
        $this->assertSame('-Rs. 1,500.00', Pkr::format(-1500, symbol: true));
        $this->assertSame('(1,500.00)', Pkr::format(-1500, parentheses: true));
        $this->assertSame('(Rs. 1,500.00)', Pkr::format(-1500, symbol: true, parentheses: true));
        $this->assertSame('1,500.00', Pkr::format(1500, parentheses: true));
        $this->assertSame('-92,23,37,20,36,85,47,75,808.00', Pkr::format(PHP_INT_MIN));
    }

    public function test_negative_zero_has_no_sign(): void
    {
        $this->assertSame('0.00', Pkr::format(-0.0));
        $this->assertSame('0.00', Pkr::format('-0'));
        $this->assertSame('0.00', Pkr::format(-0.001));
        $this->assertSame('0', Pkr::format(-0.4, decimals: 0));
    }

    public function test_input_formats(): void
    {
        $this->assertSame('1,500.00', Pkr::format(' 1500 '));
        $this->assertSame('1,500.00', Pkr::format('+1500'));
        $this->assertSame('0.50', Pkr::format('.5'));
        $this->assertSame('7.00', Pkr::format('7.'));
        $this->assertSame('15,00,000.00', Pkr::format('1.5e6'));
        $this->assertSame('15,00,000.00', Pkr::format(1.5e6));
        $this->assertSame('0.01', Pkr::format('1E-2'));
        $this->assertSame('1,500.00', Pkr::format('0001500.000'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidProvider(): iterable
    {
        yield 'empty' => [''];
        yield 'spaces' => ['   '];
        yield 'letters' => ['abc'];
        yield 'commas' => ['1,500'];
        yield 'sign only' => ['-'];
        yield 'dot only' => ['.'];
        yield 'two dots' => ['1.2.3'];
        yield 'currency text' => ['Rs. 500'];
        yield 'huge exponent' => ['1e5000'];
        yield 'inner space' => ['15 00'];
    }

    #[DataProvider('invalidProvider')]
    public function test_invalid_input_throws(string $amount): void
    {
        $this->expectException(InvalidArgumentException::class);

        Pkr::format($amount);
    }

    public function test_non_finite_floats_throw(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Pkr::format(INF);
    }

    public function test_nan_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Pkr::format(NAN);
    }

    public function test_negative_decimals_throw(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Pkr::format(100, decimals: -1);
    }
}
