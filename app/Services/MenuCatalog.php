<?php

namespace App\Services;

use RuntimeException;

class MenuCatalog
{
    public function items(): array
    {
        $file = fopen(base_path('Awana_Seafood_Menu_Ordering_System.csv'), 'rb');

        if ($file === false) {
            throw new RuntimeException('Unable to open the menu CSV.');
        }

        try {
            $headers = null;
            $items = [];

            while (($row = fgetcsv($file, 0, ',', '"', '')) !== false) {
                $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0] ?? '');
                if ($row[0] === 'Item Code') {
                    $headers = array_flip($row);
                    foreach (['Item Code', 'Menu Category', 'Item Name (POS)', 'Unit Price (RM)', 'Pricing Type', 'Availability', 'Description / Included Variants'] as $name) {
                        if (! isset($headers[$name])) {
                            throw new RuntimeException("Menu CSV is missing the {$name} column.");
                        }
                    }

                    continue;
                }
                if ($headers === null || trim($row[0]) === '') {
                    continue;
                }

                if (count($row) < count($headers)) {
                    throw new RuntimeException("Invalid menu row for {$row[0]}.");
                }
                $price = str_replace(['RM', ',', ' '], '', $row[$headers['Unit Price (RM)']]);
                if (! is_numeric($price) || (float) $price < 0) {
                    throw new RuntimeException("Invalid menu price for {$row[0]}.");
                }
                $pricingType = trim($row[$headers['Pricing Type']]);
                if (! in_array($pricingType, ['Fixed', 'Market / Custom', 'Set / Custom'], true)) {
                    throw new RuntimeException("Invalid pricing type for {$row[0]}.");
                }
                if (strtolower(trim($row[$headers['Availability']])) !== 'available') {
                    continue;
                }
                $items[] = [
                    'code' => trim($row[$headers['Item Code']]),
                    'category' => trim($row[$headers['Menu Category']]),
                    'name' => trim($row[$headers['Item Name (POS)']]),
                    'price' => (float) $price,
                    'pricingType' => $pricingType,
                    'available' => true,
                    'description' => trim($row[$headers['Description / Included Variants']]),
                ];
            }

            if ($headers === null || $items === []) {
                throw new RuntimeException('No available menu items found in the CSV.');
            }

            return $items;
        } finally {
            fclose($file);
        }
    }
}
