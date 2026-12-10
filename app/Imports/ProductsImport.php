<?php

namespace App\Imports;

use App\Models\Product;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ProductsImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {

            if (empty($row['name'])) {
                continue;
            }

            $product = Product::where(
                'name',
                trim($row['name'])
            )->first();

            $data = [
                'hsn_code'      => $row['hsn_code'] ?? null,
                'gst_rate'      => $row['gst_rate'] ?? 0,
                'mrp'           => $row['mrp'] ?? 0,
                'rate'          => $row['rate'] ?? 0,
                'reorder_level' => $row['reorder_level'] ?? 0,
                'description'   => $row['description'] ?? null,
            ];

            if ($product) {

                // Never change stock during Product import.
                $product->update($data);

                continue;
            }

            Product::create(array_merge($data, [
                'name'          => trim($row['name']),
                'current_stock' => 0,
            ]));
        }
    }
}