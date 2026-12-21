<?php

declare(strict_types=1);

namespace AsimCreative\PkrAmount\Tests;

use AsimCreative\PkrAmount\Pkr;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ParseTest extends TestCase
{
    #[DataProvider('amounts')]
    public function test_it_reads_formatted_amounts(string $text, string $expected): void
    {
        self::assertSame($expected, Pkr::parse($text));
    }

    public static function amounts(): array
    {
        return [
            'plain' => ['1500', '1500'],
            'lakh grouping' => ['1,23,45,678.50', '12345678.50'],
            'thousands grouping' => ['12,345,678.50', '12345678.50'],
            'Rs. prefix' => ['Rs. 1,23,456.50', '123456.50'],
            'Rs without a dot or space' => ['rs1,500', '1500'],
            'PKR prefix' => ['PKR 1,500', '1500'],
            'rupee sign' => ['₨ 1,500.00', '1500.00'],
            'no-break space' => ["Rs.\u{00A0}1,500", '1500'],
            'bill ending' => ['Rs. 1,500/-', '1500'],
            'other bill ending' => ['1,500 /=', '1500'],
            'minus before the symbol' => ['-Rs. 1,500.00', '-1500.00'],
            'parentheses' => ['(Rs. 1,500.00)', '-1500.00'],
            'negative zero' => ['-0.00', '0.00'],
            'leading zeros' => ['007', '7'],
            'digits are not rounded' => ['99999999999999999999.995', '99999999999999999999.995'],
        ];
    }

    #[DataProvider('invalidAmounts')]
    public function test_it_rejects_everything_else(string $text): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('is not a valid amount');

        Pkr::parse($text);
    }

    public static function invalidAmounts(): array
    {
        return [
            'empty' => [''],
            'symbol only' => ['Rs.'],
            'decimal comma' => ['1,5'],
            'misplaced comma' => ['12,34'],
            'mixed grouping' => ['1,234,56,789'],
            'comma at the end' => ['1,500,'],
            'comma after a leading zero' => ['0,500'],
            'two points' => ['1.500.00'],
            'words' => ['12.5 Lac'],
            'other currency' => ['$1,500'],
            'minus inside parentheses' => ['(-1,500)'],
            'open parenthesis' => ['(1,500'],
            'line break at the end of a line' => ["1,500\n2"],
            'invalid UTF-8' => ["1500\xB1"],
        ];
    }

    public function test_it_reads_back_what_format_returns(): void
    {
        foreach (['0.00', '7.05', '999.99', '-1500.00', '123456.50', '-98765432.10', '1234567890123.45'] as $amount) {
            foreach ([false, true, Pkr::SYMBOL_PKR, Pkr::SYMBOL_RUPEE_SIGN] as $symbol) {
                foreach ([false, true] as $parentheses) {
                    self::assertSame($amount, Pkr::parse(Pkr::format($amount, symbol: $symbol, parentheses: $parentheses)));
                }
            }
        }
    }
}
