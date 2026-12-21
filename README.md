# PKR Amount: format Pakistani Rupee amounts in lakh/crore and words

PKR Amount is a free, open-source PHP 8.2+ library for invoices, cheques and receipts that formats Pakistani Rupee amounts with lakh and crore grouping (`1,23,45,678.50`), short forms (`1.2 Crore`) and amounts in English words, with no dependencies and no float rounding surprises. It is built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).

[![CI](https://github.com/asimcreative/pkr-amount/actions/workflows/ci.yml/badge.svg)](https://github.com/asimcreative/pkr-amount/actions/workflows/ci.yml) [![Latest Version](https://img.shields.io/packagist/v/asimcreative/pkr-amount.svg)](https://packagist.org/packages/asimcreative/pkr-amount) [![Total Downloads](https://img.shields.io/packagist/dt/asimcreative/pkr-amount.svg)](https://packagist.org/packages/asimcreative/pkr-amount) [![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net) [![Dependencies](https://img.shields.io/badge/dependencies-none-brightgreen.svg?style=flat-square)](composer.json) [![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg?style=flat-square)](LICENSE)

```bash
composer require asimcreative/pkr-amount
```

`number_format()` gives you `12,345,678.50`. A Pakistani invoice needs `1,23,45,678.50`, a property listing needs `1.2 Crore`, and a cheque needs `Rupees One Crore Twenty-Three Lakh ... Only`. This package does all three, with no dependencies and no float rounding surprises.

```php
use AsimCreative\PkrAmount\Pkr;

Pkr::format(12345678.5);        // "1,23,45,678.50"
Pkr::format(12345678.5, symbol: true); // "Rs. 1,23,45,678.50"
Pkr::short(1250000);            // "12.5 Lac"
Pkr::short(23000000);           // "2.3 Crore"
Pkr::words(123456.75);          // "One Lakh Twenty-Three Thousand Four Hundred Fifty-Six Rupees and Seventy-Five Paisa"
Pkr::cheque(123456.75);         // "Rupees One Lakh Twenty-Three Thousand Four Hundred Fifty-Six and Seventy-Five Paisa Only"
```

## Features

- South Asian digit grouping (thousand, lakh, crore, arab).
- Short form with Thousand, Lac, Crore and Arab.
- Amount in English words, plus a cheque variant.
- Accepts `int`, `float` and numeric strings; all maths is done on decimal strings, so `19.99` stays `19.99` and `0.1 + 0.2` is `0.30`.
- Framework-agnostic, zero runtime dependencies, PHP 8.2+.

## Installation

```bash
composer require asimcreative/pkr-amount
```

## Usage

Everything is a static method on `AsimCreative\PkrAmount\Pkr`. Options are named arguments, so you only pass what you need.

### Digit grouping: `Pkr::format()`

```php
Pkr::format(0);                       // "0.00"
Pkr::format(1500);                    // "1,500.00"
Pkr::format(100000);                  // "1,00,000.00"
Pkr::format(12345678.5);              // "1,23,45,678.50"
Pkr::format('98765432.1');            // "9,87,65,432.10"

// Decimals (default 2), rounded half away from zero
Pkr::format(123456.5, decimals: 0);   // "1,23,457"
Pkr::format(2.675);                   // "2.68"

// Currency prefix
Pkr::format(1500, symbol: true);              // "Rs. 1,500.00"
Pkr::format(1500, symbol: Pkr::SYMBOL_PKR);   // "PKR 1,500.00"
Pkr::format(1500, symbol: Pkr::SYMBOL_RUPEE_SIGN); // "₨ 1,500.00"
Pkr::format(1500, symbol: 'Rs');              // "Rs 1,500.00"

// Negative amounts
Pkr::format(-1500);                                   // "-1,500.00"
Pkr::format(-1500, symbol: true);                     // "-Rs. 1,500.00"
Pkr::format(-1500, symbol: true, parentheses: true);  // "(Rs. 1,500.00)"
```

The prefix is always followed by one space. A value that rounds to zero is never shown as negative (`Pkr::format(-0.001)` is `"0.00"`).

### Reading formatted amounts: `Pkr::parse()`

Turns a formatted amount, for example from a form field or a spreadsheet, into a plain numeric string that every other method accepts:

```php
Pkr::parse('Rs. 1,23,456.50');   // "123456.50"
Pkr::parse('123,456');           // "123456"
Pkr::parse('1,500/-');           // "1500"
Pkr::parse('(1,500.00)');        // "-1500.00"
Pkr::parse('1,5');               // throws InvalidArgumentException
```

It accepts an optional `Rs`, `Rs.`, `PKR` or `₨` prefix, lakh or thousands grouping, a minus sign or parentheses, and the `/-` or `/=` written after amounts on bills. Commas in any other place are rejected instead of guessed. Digits are never rounded.

### Short form: `Pkr::short()`

```php
Pkr::short(950);            // "950"
Pkr::short(45000);          // "45 Thousand"
Pkr::short(1250000);        // "12.5 Lac"
Pkr::short(1200000);        // "12 Lac"
Pkr::short(23000000);       // "2.3 Crore"
Pkr::short(5000000000);     // "5 Arab"
Pkr::short(-1250000);       // "-12.5 Lac"
```

How it works:

| Amount from | Unit |
| --- | --- |
| 1,000 | Thousand |
| 1,00,000 | Lac |
| 1,00,00,000 | Crore |
| 1,00,00,00,000 | Arab |

- Thousands are written as **"45 Thousand"** by default, to match the other unit words. Use `labels: ['thousand' => 'K'], separator: ''` for `"45K"`.
- At most one decimal by default; trailing zeros are dropped.
- A value that rounds up to 100 of a unit moves to the next unit: `Pkr::short(9999999)` is `"1 Crore"`, not `"100 Lac"`.
- From 100 Arab upwards the count of Arab is grouped: `"1,25,000 Arab"`.

Options:

```php
Pkr::short(1234567, precision: 2);            // "12.35 Lac"
Pkr::short(1250000, lakh: Pkr::LAKH);         // "12.5 Lakh"
Pkr::short(23000000, labels: ['crore' => 'Cr']); // "2.3 Cr"
Pkr::short(45000, labels: ['thousand' => 'K'], separator: ''); // "45K"
Pkr::short(23000000, symbol: 'PKR');          // "PKR 2.3 Crore"
```

### Amount in words: `Pkr::words()`

```php
Pkr::words(0);              // "Zero Rupees"
Pkr::words(1);              // "One Rupee"
Pkr::words(1.25);           // "One Rupee and Twenty-Five Paisa"
Pkr::words(0.5);            // "Fifty Paisa"
Pkr::words(100500);         // "One Lakh Five Hundred Rupees"
Pkr::words(12345678);       // "One Crore Twenty-Three Lakh Forty-Five Thousand Six Hundred Seventy-Eight Rupees"
Pkr::words(1000000050);     // "One Arab Fifty Rupees"
Pkr::words(-100);           // "Minus One Hundred Rupees"

Pkr::words('99999999999.99');
// "Ninety-Nine Arab Ninety-Nine Crore Ninety-Nine Lakh Ninety-Nine Thousand
//  Nine Hundred Ninety-Nine Rupees and Ninety-Nine Paisa"

// Options
Pkr::words(500000, lakh: Pkr::LAC);     // "Five Lac Rupees"
Pkr::words(23456.75, hyphen: false);
// "Twenty Three Thousand Four Hundred Fifty Six Rupees and Seventy Five Paisa"
```

Rules:

- Numbering: Hundred, Thousand, Lakh, Crore, Arab.
- No "and" inside the number; "and" only joins rupees and paisa.
- "Rupee" for exactly one rupee, "Rupees" otherwise. "Paisa" for any number of paisa.
- Paisa are rounded half away from zero to two digits first, so `19.995` is "Twenty Rupees".
- Amounts of 100 Arab or more are expressed as a count of Arab, e.g. `"One Hundred Arab Rupees"`; higher units such as Kharab are not used.

### Cheque wording: `Pkr::cheque()`

```php
Pkr::cheque(50000);         // "Rupees Fifty Thousand Only"
Pkr::cheque(1);             // "Rupees One Only"
Pkr::cheque(123456.75);     // "Rupees One Lakh Twenty-Three Thousand Four Hundred Fifty-Six and Seventy-Five Paisa Only"
Pkr::cheque(0.75);          // "Seventy-Five Paisa Only"
Pkr::cheque(0);             // "Rupees Zero Only"
Pkr::cheque(-500);          // throws InvalidArgumentException
```

`cheque()` accepts the same `lakh` and `hyphen` options as `words()`.

### Using it in Laravel Blade

The package has no Laravel dependency, but a directive takes three lines in a service provider's `boot()` method:

```php
use Illuminate\Support\Facades\Blade;

Blade::directive('pkr', fn (string $expression) => "<?php echo e(\\AsimCreative\\PkrAmount\\Pkr::format($expression, symbol: true)); ?>");
```

```blade
<td>@pkr($invoice->total)</td>  {{-- Rs. 1,23,456.00 --}}
```

## Input and precision

All methods except `parse()`, which takes a string, accept `int|float|string`:

- **int**: used as-is, including `PHP_INT_MIN` and `PHP_INT_MAX`.
- **numeric string**: `"1500"`, `"-1500.75"`, `"+.5"`, `"1.5e6"`, with surrounding whitespace allowed. Strings have no size limit, so use them for amounts that must stay exact beyond float precision (about 15 significant digits).
- **float**: converted to the shortest decimal string that maps back to the same float (the same digits PHP prints with `var_export()`), without depending on the `precision` ini setting. `19.99` becomes `"19.99"`, not `19.98999999999999843...`, and `1.005` rounds to `1.01`.

After that, rounding works on the decimal digits only. No float arithmetic is used.

Invalid input throws `InvalidArgumentException`: empty strings, text, thousands separators (`"1,500"` is rejected on purpose, because a comma can also be a decimal separator; use `Pkr::parse()` for formatted input), `INF` and `NAN`.

## API reference

| Method | Returns |
| --- | --- |
| `Pkr::format(int\|float\|string $amount, int $decimals = 2, string\|bool $symbol = false, bool $parentheses = false)` | Grouped amount, e.g. `"1,23,45,678.50"` |
| `Pkr::parse(string $text)` | Plain numeric string from a formatted amount, e.g. `"123456.50"`; throws when it is not one |
| `Pkr::short(int\|float\|string $amount, int $precision = 1, string $lakh = Pkr::LAC, array $labels = [], string $separator = ' ', string\|bool $symbol = false)` | Short form, e.g. `"12.5 Lac"` |
| `Pkr::words(int\|float\|string $amount, string $lakh = Pkr::LAKH, bool $hyphen = true)` | Amount in words |
| `Pkr::cheque(int\|float\|string $amount, string $lakh = Pkr::LAKH, bool $hyphen = true)` | Cheque wording; throws for negative amounts |

Parameters:

| Parameter | Meaning |
| --- | --- |
| `$decimals` | Fraction digits for `format()`, `0` or more. |
| `$symbol` | `true` for `Rs.`, `false` or `''` for none, or any prefix string. |
| `$parentheses` | Show negatives as `(1,500.00)` instead of `-1,500.00`. |
| `$precision` | Maximum fraction digits for `short()`, `0` or more. |
| `$lakh` | Spelling of 1,00,000: `Pkr::LAC` (`"Lac"`) or `Pkr::LAKH` (`"Lakh"`), or your own. |
| `$labels` | Override unit labels for `short()`: keys `thousand`, `lakh`, `crore`, `arab`. |
| `$separator` | Between the number and the unit in `short()`. |
| `$hyphen` | `"Twenty-Three"` (`true`) or `"Twenty Three"` (`false`). |

Constants: `Pkr::SYMBOL` (`Rs.`), `Pkr::SYMBOL_PKR` (`PKR`), `Pkr::SYMBOL_RUPEE_SIGN` (`₨`), `Pkr::LAC`, `Pkr::LAKH`.

## Testing

```bash
composer install
vendor/bin/phpunit
```

The test suite covers grouping, rounding, float artifacts, negative and zero values, very large amounts, unit roll-over in the short form, every word form and invalid input. It also runs the examples in this README.

## FAQ

### Is PKR Amount free?

Yes. It is open source under the MIT License and installs from Packagist with `composer require asimcreative/pkr-amount`.

### Which PHP versions are supported? Does it need Laravel?

PHP 8.2 or newer; CI runs the tests on PHP 8.2, 8.3 and 8.4. It is framework-agnostic with zero runtime dependencies, so it works in Laravel, Symfony or plain PHP.

### How do I format a number in lakh and crore in PHP?

Call `Pkr::format(12345678.5)` to get `1,23,45,678.50`. Add `symbol: true` for `Rs. 1,23,45,678.50`, or use `Pkr::short()` for `1.2 Crore` style labels.

### How do I write an amount in words for a cheque?

`Pkr::words(123456.75)` returns `One Lakh Twenty-Three Thousand Four Hundred Fifty-Six Rupees and Seventy-Five Paisa`, and `Pkr::cheque()` returns the `Rupees ... Only` form used on cheques.

### Why not use PHP's `number_format()`?

`number_format()` only groups by thousands (`12,345,678.50`). This library groups by lakh and crore, writes amounts in words with lakh and crore, and does all maths on decimal strings, so `19.99` stays `19.99`.

### Can it write the amount in Urdu?

Not yet. Urdu amount in words is a planned contribution area, because Urdu number words from 1 to 99 are irregular and must be exactly right on financial documents.

## Contributing

Contributions are welcome. Please:

1. Open an issue first for larger changes so we can agree on the approach.
2. Add tests for every change in behaviour; this is a money library, so edge cases matter.
3. Keep it dependency-free and PHP 8.2 compatible.
4. Run `vendor/bin/phpunit` before opening a pull request.

### Wanted: Urdu amount in words

Amount in words in Urdu script (for example for bilingual receipts) is a planned contribution area. It is not included yet because Urdu number words from 1 to 99 are irregular and must be exactly right on financial documents. If you can contribute a carefully reviewed word list with tests, please open an issue.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

The MIT License (MIT). See [LICENSE](LICENSE) for details.

Built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).
