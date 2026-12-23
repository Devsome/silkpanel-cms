<?php

declare(strict_types=1);

use OpenSpout\Common\Entity\Row;

require dirname(__DIR__, 2).'/vendor/autoload.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function readRows(string $type, string $file): array
{
    $class = 'OpenSpout\\Reader\\'.$type.'\\Reader';
    $reader = new $class();
    $reader->open($file);
    try {
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
        }
        return $rows;
    } finally {
        $reader->close();
    }
}

function rewriteEntry(string $file, string $entry, callable $rewrite): void
{
    $zip = new ZipArchive();
    check($zip->open($file) === true, 'Cannot open test spreadsheet');
    try {
        $xml = $zip->getFromName($entry);
        check(is_string($xml), 'Missing test spreadsheet XML');
        $modified = $rewrite($xml);
        check($modified !== $xml, 'Test spreadsheet XML was not changed');
        check($zip->addFromString($entry, $modified), 'Cannot update test spreadsheet XML');
    } finally {
        $zip->close();
    }
}

$base = sys_get_temp_dir().'/openspout-security-'.bin2hex(random_bytes(8));
$normal = [['a b', 'c d'], ['e f', 'g h']];
try {
    foreach (['ODS', 'XLSX'] as $type) {
        $file = $base.'.'.strtolower($type);
        $class = 'OpenSpout\\Writer\\'.$type.'\\Writer';
        $writer = new $class();
        $writer->openToFile($file);
        foreach ($normal as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->close();
        check(readRows($type, $file) === $normal, "Normal {$type} round trip failed");
    }

    rewriteEntry($base.'.ods', 'content.xml', static fn (string $xml): string => str_replace(
        ['<text:p>a b</text:p>', '<text:p>c d</text:p>', '<text:p>e f</text:p>', '<text:p>g h</text:p>'],
        ['<text:p>a<text:s text:c="20000"/>b</text:p>', '<text:p>c<text:span><text:s text:c="20000"/></text:span>d</text:p>', '<text:p>e<text:s text:c="-1"/>f<text:tab text:c="9"/>g<text:line-break text:c="9"/>h</text:p>', '<text:p>g<text:s text:c="3"/>h</text:p>'],
        $xml
    ));
    $rows = readRows('ODS', $base.'.ods');
    check($rows === [
        ['a'.str_repeat(' ', 20000).'b', 'c'.str_repeat(' ', 12767).'d'],
        ["ef\tg\nh", 'g   h'],
    ], 'ODS row-wide whitespace bounds or normal whitespace handling failed');

    rewriteEntry($base.'.xlsx', 'xl/worksheets/sheet1.xml', static function (string $xml): string {
        $xml = preg_replace('/<dimension[^>]*\/>/', '', $xml);
        return str_replace(['r="1" spans="1:2"', 'r="2" spans="1:2"'], ['r="1" spans="1:16385"', 'r="2" spans="1:-1"'], $xml);
    });
    $rows = readRows('XLSX', $base.'.xlsx');
    check(count($rows[0]) === 16384 && $rows[0][0] === 'a b' && $rows[0][1] === 'c d', 'XLSX column bound failed');
    check($rows[1] === ['e f', 'g h'], 'XLSX negative spans handling failed');

    echo "OpenSpout security backport regression checks passed.\n";
} finally {
    foreach (['ods', 'xlsx'] as $extension) {
        $file = $base.'.'.$extension;
        if (is_file($file)) {
            unlink($file);
        }
    }
}
