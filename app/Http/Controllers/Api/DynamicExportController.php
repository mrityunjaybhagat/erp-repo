<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Customer;
use App\Models\Consigner;
use App\Models\Booking;

use App\Exports\DynamicExport;

use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Excel as ExcelFormat;

use Barryvdh\DomPDF\Facade\Pdf;

class DynamicExportController extends Controller
{
    /**
     * Available modules and their exportable fields.
     */
    private array $modules = [

        'customers' => [
            'model' => Customer::class,
            'fields' => [
                'name' => 'Name',
                'email' => 'Email',
                'phone' => 'Phone',
                'address' => 'Address',
                'gstin' => 'GSTIN',
            ],
        ],

        'consigners' => [
            'model' => Consigner::class,
            'fields' => [
                'name' => 'Name',
                'email' => 'Email',
                'phone' => 'Phone',
                'address' => 'Address',
                'gstin' => 'GSTIN',
            ],
        ],

        'bookings' => [
            'model' => Booking::class,
            'fields' => [
                'date' => 'Date',
                'consignor_id' => 'Consigner',
                'consignee_id' => 'Consignee',
                'from_city' => 'From City',
                'to_city' => 'To City',
                'articles' => 'Articles',
                'actual_weight' => 'Actual Weight',
                'rate' => 'Rate',
                'bilti_charge' => 'Bilti Charge',
                'insurance' => 'Insurance',
                'pickup_charge' => 'Pickup Charge',
                'gst' => 'GST',
                'advance' => 'Advance',
                'payment_type' => 'Payment Type',
                'gst_payable_by' => 'GST Payable By',
            ],
        ],

    ];

    /**
     * General dynamic export.
     */
    public function export(Request $request, string $module)
    {
        // Check module
        abort_unless(
            isset($this->modules[$module]),
            404,
            'Export module not found'
        );

        // Validate request
        $request->validate([
            'fields' => 'required|array|min:1',
            'fields.*' => 'required|string',
            'format' => 'required|in:xlsx,csv,pdf',
        ]);

        $config = $this->modules[$module];

        $selectedFields = array_unique(
            $request->input('fields')
        );

        // Validate selected columns
        foreach ($selectedFields as $field) {
            abort_unless(
                array_key_exists($field, $config['fields']),
                422,
                "Invalid export field: {$field}"
            );
        }

        // Prepare headings
        $headings = [];

        foreach ($selectedFields as $field) {
            $headings[] = $config['fields'][$field];
        }

        // Fetch selected columns
        $model = $config['model'];

        $data = $model::query()
            ->select($selectedFields)
            ->get();

        $filename = "{$module}.{$request->format}";

        // Excel export
        if ($request->format === 'xlsx') {
            return Excel::download(
                new DynamicExport($data, $headings),
                $filename
            );
        }

        // CSV export
        if ($request->format === 'csv') {
            return Excel::download(
                new DynamicExport($data, $headings),
                $filename,
                ExcelFormat::CSV
            );
        }

        // PDF export
        return Pdf::loadView('exports.table', [
            'title' => ucfirst($module),
            'headings' => $headings,
            'fields' => $selectedFields,
            'rows' => $data,
        ])->download($filename);
    }
}