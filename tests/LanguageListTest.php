<?php

declare(strict_types=1);

/**
 * LanguageList file content, with and without weights.
 *
 * Usage: php tests/LanguageListTest.php
 */

use Vocapia\Voxsigma\Model\LanguageList;

require __DIR__ . '/../vendor/autoload.php';

$failed = 0;

function check(string $label, mixed $expected, mixed $actual): void
{
    global $failed;
    $ok = $expected === $actual;
    $failed += $ok ? 0 : 1;
    echo $ok ? '  ok   ' : '  FAIL ', $label, "\n";
    if (!$ok) {
        echo '    expected: ', json_encode($expected), "\n    actual:   ", json_encode($actual), "\n";
    }
}

function refused(string $label, callable $build): void
{
    try {
        $build();
        check($label, 'exception', 'none');
    } catch (InvalidArgumentException) {
        check($label, true, true);
    }
}

check('without weights (unchanged)', "fre\neng-usa\n", LanguageList::from(['fre', 'eng-usa'])->toFileContent());

$langs = ['und' => 5, 'spa' => 30, 'gre' => 5, 'ara' => 12, 'eng' => 30, 'fre' => 5];
$file = '';
foreach ($langs as $code => $weight) {
    $file .= "$code $weight\n";
}
check('weighted, as a vr21 langsW2.lst', $file, LanguageList::from($langs)->toFileContent());

check(
    'fluent, mixed, float weight',
    "spa 30\nfre\neng 0.5\n",
    LanguageList::create()->add('spa', 30)->add('fre')->add('eng', 0.5)->toFileContent(),
);
check('from() mixes keys', "eng 30\nfre\n", LanguageList::from(['eng' => 30, 'fre'])->toFileContent());

$list = LanguageList::create()->add('eng', 30)->add('eng', 5)->add('fre')->add('fre', 7);
check('duplicates keep the first entry', "eng 30\nfre\n", $list->toFileContent());
check('all() returns codes only', ['eng', 'fre'], $list->all());
check('weights()', ['eng' => 30, 'fre' => null], $list->weights());
check('count()', 2, $list->count());

refused('negative weight refused', fn () => LanguageList::create()->add('eng', -1));
refused('NAN weight refused', fn () => LanguageList::create()->add('eng', NAN));
refused('non-numeric weight refused', fn () => LanguageList::from(['eng' => 'x']));

$dir = sys_get_temp_dir();
$a = LanguageList::from(['eng' => 30])->writeToTempFile($dir);
$b = LanguageList::from(['eng' => 5])->writeToTempFile($dir);
check('temp file name depends on weights', true, $a !== $b);
check('temp file content', "eng 30\n", file_get_contents($a));
unlink($a);
unlink($b);

echo $failed === 0 ? "OK\n" : "$failed failure(s)\n";
exit($failed === 0 ? 0 : 1);
