<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

Route::get('/', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'CloudERP API',
        'version' => 'v1',
    ]);
});

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'CloudERP API',
        'version' => 'v1',
    ]);
});

Route::middleware('auth:sanctum')->get('/me', function (Request $request) {
    return $request->user();
});

use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\ImportController;
// Add these to routes/api.php.
use App\Http\Controllers\Api\AuthModule\AuthController;
use App\Http\Controllers\Api\OtpController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\CashVoucherController;
use App\Http\Controllers\Api\UserTypeController;
use App\Http\Controllers\Api\UserController;
//use App\Http\Controllers\Api\CategoryController;
// use App\Http\Controllers\Api\PostController;
// use App\Http\Controllers\Api\MagazineController;
use App\Http\Controllers\Api\SupplierPaymentController;
use App\Http\Controllers\Api\LedgerController;
use App\Http\Controllers\Api\ReportController;

use App\Http\Controllers\Api\ContactEnquiryController;
use App\Http\Controllers\Api\FaqController;
// use App\Http\Controllers\Api\ShippingModule\PriceEnquiryController;
use App\Http\Controllers\Api\BookingModule\BookingController;
use App\Http\Controllers\Api\BookingModule\IncomingController;
use App\Http\Controllers\Api\ConsignerController;
use App\Http\Controllers\Api\ConsigneeController;
use App\Http\Controllers\Api\BranchController;

use App\Http\Controllers\Api\ShippingModule\ShipmentController;
use App\Http\Controllers\Api\ShippingModule\ShipmentContactController;

use App\Http\Controllers\Api\ModuleModule\ModuleController;

use App\Http\Controllers\Api\DynamicExportController;

Route::get('/modules', [ModuleController::class, 'index']);

Route::apiResource('customers', CustomerController::class);
Route::apiResource('products', ProductController::class);
Route::apiResource('suppliers', SupplierController::class);
Route::apiResource('purchases', PurchaseController::class);
Route::apiResource('invoices', InvoiceController::class);
Route::apiResource('expenses', ExpenseController::class);
Route::apiResource('cash-vouchers', CashVoucherController::class);
Route::apiResource('user-types', UserTypeController::class);
Route::middleware('auth:sanctum')->get(
    'users/profile',
    [UserController::class, 'getUserData']
);
Route::apiResource('users', UserController::class);


Route::apiResource('users', UserController::class);

//Route::apiResource('categories', CategoryController::class);
// Route::apiResource('posts', PostController::class);
// Route::apiResource('magazines', MagazineController::class);

//Auth COntroler
Route::post('login', [AuthController::class, 'login']);
Route::post('/mobile-login', [AuthController::class, 'mobileLogin']);
Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('logout', [AuthController::class, 'logout']);
Route::post('otp/send', [OtpController::class, 'send']);
Route::post('otp/verify', [OtpController::class, 'verify']);
Route::post('complete-profile', [AuthController::class, 'completeProfile']);



Route::get('reports/gst-summary', [ReportController::class, 'gstSummary']);
Route::get('reports/balances-summary', [ReportController::class, 'balancesSummary']);
Route::get('reports/profit-and-loss', [ReportController::class, 'profitAndLoss']);
Route::get('reports/balance-sheet', [ReportController::class, 'balanceSheet']);

Route::get('stock', [StockController::class, 'index']);
Route::get('stock/{product}/movements', [StockController::class, 'movements']);
Route::post('stock/adjustments', [StockController::class, 'storeAdjustment']);

Route::get('invoices/{invoice}/payments', [PaymentController::class, 'forInvoice']);
Route::get('payments', [PaymentController::class, 'index']);
Route::post('payments', [PaymentController::class, 'store']);
Route::delete('payments/{payment}', [PaymentController::class, 'destroy']);

// Supplier Payments
Route::get('supplier-payments', [SupplierPaymentController::class, 'index']);
Route::post('supplier-payments', [SupplierPaymentController::class, 'store']);
Route::delete('supplier-payments/{supplierPayment}', [SupplierPaymentController::class, 'destroy']);

// Ledgers
Route::get('ledgers/customers/{customer}', [LedgerController::class, 'customer']);
Route::get('ledgers/suppliers/{supplier}', [LedgerController::class, 'supplier']);
Route::get('ledgers/cash', [LedgerController::class, 'cash']);
Route::get('ledgers/bank', [LedgerController::class, 'bank']);
Route::get('ledgers/company', [LedgerController::class, 'company']);

// Reports
Route::get('reports/gst-summary', [ReportController::class, 'gstSummary']);
Route::get('reports/balances-summary', [ReportController::class, 'balancesSummary']);
Route::get('reports/profit-and-loss', [ReportController::class, 'profitAndLoss']);
Route::get('reports/balance-sheet', [ReportController::class, 'balanceSheet']);
 

// Sales module NOT included — still waiting on confirmation of how it
// relates to Invoices (same thing renamed, or a pre-invoice stage?).

// Route::get('/track/{awb}', [ShipmentController::class, 'track']);
// Route::get('/faqs', [FaqController::class, 'index']);
// Route::post('/price-enquiries', [PriceEnquiryController::class, 'store']);
// Route::post('/contact', [ContactEnquiryController::class, 'store']);

// //Shipment
// Route::get('/shipments', [ShipmentController::class, 'index']);
// Route::post('/shipments', [ShipmentController::class, 'store']);
// Route::middleware('auth:sanctum')->get(
//     'shipments/my-bookings',
//     [ShipmentController::class, 'myBookings']
// );
// //Route::apiResource('shipments', ShipmentController::class);
// Route::middleware('auth:sanctum')->apiResource(
//     'shipments',
//     ShipmentController::class
// );
// Route::middleware('auth:sanctum')->get(
//     'shipmentusers/profile',
//     [ShipmentContactController::class, 'getUserData']
// );
Route::middleware('auth:sanctum')->group(function () {
    Route::get('shipments/my-bookings', [ShipmentController::class, 'myBookings']);
    Route::apiResource('shipments', ShipmentController::class);
    Route::get('shipmentusers/profile', [ShipmentContactController::class, 'getUserData']);
});
Route::apiResource('shipment-contacts', ShipmentContactController::class);

//Route::get('/bookings', [BookingController::class, 'index']);
Route::get('bookings/next-consignment-no', [
    BookingController::class,
    'nextConsignmentNo'
]);
Route::apiResource('bookings', BookingController::class);
Route::apiResource('incomings', IncomingController::class);
Route::apiResource('consignees', ConsigneeController::class);
Route::apiResource('consigners', ConsignerController ::class);
Route::apiResource('branches', BranchController::class);
//
Route::get('/export/customers', [ExportController::class, 'customers']);
Route::get('/export/suppliers', [ExportController::class, 'suppliers']);
Route::get('/export/products', [ExportController::class, 'products']);
Route::get('/export/users', [ExportController::class, 'users']);
Route::get('/export/purchases', [ExportController::class, 'purchases']);
Route::get('/export/invoices', [ExportController::class, 'invoices']);
Route::get('/export/expenses', [ExportController::class, 'expenses']);
Route::get('/export/payments', [ExportController::class, 'payments']);
Route::get('/export/supplier-payments', [ExportController::class, 'supplierPayments']);

Route::get('/export/bookings', [ExportController::class, 'bookings']);

Route::get(
    '/dynamic-export/{module}',
    [DynamicExportController::class, 'export']
);
//import 
Route::post('/import/customers', [ImportController::class, 'customers']);
Route::post('/import/suppliers', [ImportController::class, 'suppliers']);
Route::post('/import/users', [ImportController::class, 'users']);
Route::post('/import/user-types', [ImportController::class, 'userTypes']);
Route::post('/import/expenses', [ImportController::class, 'expenses']);
Route::post('/import/purchases', [ImportController::class, 'purchases']);
Route::post('/import/invoices', [ImportController::class, 'invoices']);
Route::post('/import/products', [ImportController::class, 'products']);
Route::post('/invoices/{invoice}/pdf', [InvoiceController::class, 'uploadPdf']);