<?php

declare(strict_types=1);

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

require __DIR__.'/../../../vendor/autoload.php';

$fixtures = [
    '09-branded-snapshot.xlsx' => [
        ['BRANDED STOCK REPORT', '', '', '', ''],
        ['As of 2026-12-10', '', '', '', ''],
        [],
        ['Item Description', 'Qty', 'SRP', 'Unit', 'Barcode'],
        ['Biogesic 500mg Tablet', 100, 12.50, 'tablet', '480000000001'],
        ['Medicol 200mg Capsule', 0, 9.75, 'capsule', '480000000002'],
        ['Paracetamol 500mg Tablet', 25, 3.50, 'tablet', ''],
        ['Unknown Herbal Mix 250mg', 12, 15.00, 'bottle', ''],
    ],
    '10-snapshot-missing.xlsx' => [
        ['Medicine Name', 'Strength', 'Form', 'Qty', 'Unit', 'Price'],
        ['Paracetamol', '500 mg', 'tablet', 5, 'tablet', 3.50],
        ['Cetirizine', '10 mg', 'tablet', 0, 'tablet', 2.75],
    ],
];

foreach ($fixtures as $filename => $rows) {
    $path = __DIR__.'/'.$filename;
    @unlink($path);

    $writer = new Writer;
    $writer->openToFile($path);

    foreach ($rows as $row) {
        $writer->addRow(Row::fromValues($row));
    }

    $writer->close();

    echo "Wrote {$filename}\n";
}
