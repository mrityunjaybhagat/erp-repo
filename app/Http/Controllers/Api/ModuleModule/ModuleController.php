<?php

namespace App\Http\Controllers\Api\ModuleModule;

use App\Http\Controllers\Controller;

class ModuleController extends Controller
{
    public function index()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'products',
                'users',
                'customers',
                'suppliers',
                'invoices',
                'expenses',
                'cash-vouchers',
                'purchases',
                'stock-adjustments',
                'payments',
                'supplier-payments',
                'shipments',
                'bookings',
                'consigners',
                'consignees',
            ],
        ]);
    }
}