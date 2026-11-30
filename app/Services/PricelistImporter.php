<?php

namespace App\Services;

use App\Models\Voucher;
use App\Models\VoucherCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class PricelistImporter
{
    /**
     * Import categories and vouchers from the given XLSX file path.
     *
     * @return array{categories: int, vouchers: int}
     */
    public function import(string $filePath): array
    {
        $rows = $this->parseXlsxRows($filePath);

        if (count($rows) <= 1) {
            return ['categories' => 0, 'vouchers' => 0];
        }

        $header = array_shift($rows);
        $columnMap = $this->mapColumns($header);

        return DB::transaction(function () use ($rows, $columnMap): array {
            $categoryCache = [];
            $categoryOrder = 0;
            $voucherCount = 0;

            foreach ($rows as $rowIndex => $row) {
                $operator = trim((string) ($row[$columnMap['operator']] ?? ''));
                $productCode = trim((string) ($row[$columnMap['product_code']] ?? ''));
                $productName = trim((string) ($row[$columnMap['product_name']] ?? ''));
                $description = trim((string) ($row[$columnMap['description']] ?? ''));
                $rawPrice = trim((string) ($row[$columnMap['price']] ?? '0'));
                $status = trim((string) ($row[$columnMap['status']] ?? 'Active'));
                $sortOrder = (int) ($row[$columnMap['no']] ?? ($rowIndex + 1));

                if ($operator === '' || $productCode === '' || $productName === '') {
                    continue;
                }

                if (! isset($categoryCache[$operator])) {
                    $categoryOrder++;
                    $category = VoucherCategory::query()->updateOrCreate(
                        ['slug' => Str::slug($operator)],
                        [
                            'name' => $operator,
                            'sort_order' => $categoryOrder,
                            'is_active' => true,
                        ],
                    );
                    $categoryCache[$operator] = $category->id;
                }

                $price = (int) preg_replace('/[^0-9]/', '', $rawPrice);
                $cleanDescription = ($description === '' || $description === '-') ? null : $description;
                $normalizedStatus = strcasecmp($status, 'Active') === 0 ? 'Active' : 'Offline';

                Voucher::query()->updateOrCreate(
                    ['product_code' => $productCode],
                    [
                        'voucher_category_id' => $categoryCache[$operator],
                        'name' => $productName,
                        'description' => $cleanDescription,
                        'price' => $price,
                        'status' => $normalizedStatus,
                        'sort_order' => $sortOrder,
                    ],
                );

                $voucherCount++;
            }

            return [
                'categories' => count($categoryCache),
                'vouchers' => $voucherCount,
            ];
        });
    }

    /**
     * Parse the first worksheet rows from an XLSX archive.
     *
     * @return list<array<string, string>>
     */
    private function parseXlsxRows(string $filePath): array
    {
        if (! is_file($filePath)) {
            throw new RuntimeException("Pricelist file not found at [{$filePath}].");
        }

        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException("Unable to open XLSX archive [{$filePath}].");
        }

        try {
            $sharedStrings = $this->readSharedStrings($zip);
            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');

            if ($sheetXml === false) {
                throw new RuntimeException('Worksheet sheet1.xml not found inside XLSX archive.');
            }

            $sheet = simplexml_load_string($sheetXml);
            if (! $sheet instanceof SimpleXMLElement) {
                throw new RuntimeException('Failed to parse sheet1.xml.');
            }

            $rows = [];
            foreach ($sheet->sheetData->row as $rowElement) {
                $rowData = [];
                foreach ($rowElement->c as $cell) {
                    $cellRef = (string) $cell['r'];
                    $columnLetters = preg_replace('/[0-9]+/', '', $cellRef) ?: '';
                    $type = (string) $cell['t'];

                    if ($type === 's') {
                        $index = (int) $cell->v;
                        $value = $sharedStrings[$index] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $value = (string) $cell->is->t;
                    } else {
                        $value = (string) $cell->v;
                    }

                    $rowData[$columnLetters] = $value;
                }

                if ($rowData !== []) {
                    $rows[] = $rowData;
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /**
     * Read shared string table from the XLSX archive.
     *
     * @return list<string>
     */
    private function readSharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }

        $sharedStringsXml = simplexml_load_string($xml);
        if (! $sharedStringsXml instanceof SimpleXMLElement) {
            return [];
        }

        $strings = [];
        foreach ($sharedStringsXml->si as $si) {
            if (isset($si->t)) {
                $strings[] = (string) $si->t;
            } elseif (isset($si->r)) {
                $combined = '';
                foreach ($si->r as $run) {
                    $combined .= (string) $run->t;
                }
                $strings[] = $combined;
            } else {
                $strings[] = '';
            }
        }

        return $strings;
    }

    /**
     * Map expected header titles to Excel column letters.
     *
     * @param  array<string, string>  $headerRow
     * @return array<string, string>
     */
    private function mapColumns(array $headerRow): array
    {
        $lookup = [];
        foreach ($headerRow as $column => $label) {
            $lookup[Str::snake(strtolower(trim($label)))] = $column;
        }

        return [
            'no' => $lookup['no'] ?? 'A',
            'operator' => $lookup['operator'] ?? 'B',
            'product_code' => $lookup['product_code'] ?? 'C',
            'product_name' => $lookup['product_name'] ?? 'D',
            'description' => $lookup['description'] ?? 'E',
            'price' => $lookup['price'] ?? 'F',
            'status' => $lookup['status'] ?? 'G',
        ];
    }
}
