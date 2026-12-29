# Changelog

All notable changes to `asimcreative/pkr-amount` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 1.1.0 - 2026-12-21

### Added

- `Pkr::parse()` reads a formatted amount (`Rs. 1,23,456.50`, `123,456`, `1,500/-`, `(1,500.00)`) back into a plain numeric string. Commas in unusual places are rejected instead of guessed.

### Fixed

- `Pkr::short()` now throws an `InvalidArgumentException` for an unknown key in `labels` (such as `lac` instead of `lakh`). Before, a typo was silently ignored and the default label was printed.

### Changed

- The test suite now runs every one-line example in the README and compares the result with the one written next to it.

## 1.0.1 - 2026-12-16

### Changed

- README: install instructions now add the GitHub repository as a Composer VCS repository first, because the package is not on Packagist yet.
- README: removed the Packagist version and download badges, which showed "not found".

Note: the package has been on Packagist since 2026-12-17, the day after this release, so `composer require asimcreative/pkr-amount` works without the VCS repository and the README shows the Packagist badges again.

## 1.0.0 - 2026-12-16

### Added

- `Pkr::format()` with South Asian digit grouping (`1,23,45,678.50`), configurable decimals, optional `Rs.` / `PKR` / `₨` prefix and minus or parentheses style for negatives.
- `Pkr::short()` for Thousand, Lac, Crore and Arab (`12.5 Lac`, `2.3 Crore`), with precision, Lac/Lakh spelling, custom labels and separator.
- `Pkr::words()` for amounts in English words using the Pakistani numbering system, including paisa, singular "Rupee" and negative amounts.
- `Pkr::cheque()` for cheque wording (`Rupees ... Only`).
- Exact decimal handling for int, float and numeric-string input, with half-away-from-zero rounding and no float arithmetic.
