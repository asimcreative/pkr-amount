<?php

declare(strict_types=1);

namespace AsimCreative\PkrAmount\Tests;

use AsimCreative\PkrAmount\Pkr;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Runs the one-line examples of the README, so the documentation of a money
 * library cannot drift away from what the code returns.
 */
final class ReadmeTest extends TestCase
{
    public function test_readme_examples_give_the_documented_result(): void
    {
        $readme = str_replace("\r\n", "\n", (string) file_get_contents(__DIR__ . '/../README.md'));
        preg_match_all('/^```php\n(.*?)^```/ms', $readme, $blocks);

        $checked = 0;

        foreach ($blocks[1] as $block) {
            // Pkr::call(...);  // "result"      or, for longer results, on the next comment lines
            preg_match_all('~^(Pkr::\w+\(.*\));\h*\n?//\h*(throws \w+|"[^"]*")~m', $block, $examples, PREG_SET_ORDER);

            foreach ($examples as [, $call, $documented]) {
                $code = 'return ' . str_replace('Pkr::', '\\' . Pkr::class . '::', $call) . ';';
                $checked++;

                if (str_starts_with($documented, 'throws')) {
                    try {
                        eval($code);
                        self::fail($call . ' should throw.');
                    } catch (InvalidArgumentException) {
                        $this->addToAssertionCount(1);
                    }

                    continue;
                }

                $expected = preg_replace('~\n//\h+~', ' ', trim($documented, '"'));
                self::assertSame($expected, eval($code), $call);
            }
        }

        // Every "Pkr::method(...);" line of a code block must have been checked.
        self::assertSame(preg_match_all('~^Pkr::\w+\(.*\);~m', implode("\n", $blocks[1])), $checked);
    }
}
