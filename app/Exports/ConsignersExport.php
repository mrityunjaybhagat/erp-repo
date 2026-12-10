<?php

namespace App\Exports;

use App\Models\Consigner;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ConsignersExport implements FromCollection, WithHeadings
{
    public function collection()
    {
        return Consigner::select(
            'name',
            'email',
            'phone',
            'address',
            'gstin'
        )->get();
    }

    public function headings(): array
    {
        return [
            'name',
            'email',
            'phone',
            'address',
            'gstin',
        ];
    }
}