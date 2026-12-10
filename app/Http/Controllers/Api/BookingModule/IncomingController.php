<?php

namespace App\Http\Controllers\Api\BookingModule;

use App\Http\Controllers\Controller;
use App\Models\BookingModule\Incoming;
use App\Models\Consigner;
use App\Models\Consignee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\IncomingResource;

class IncomingController  extends Controller
{
    /**
     * GET /api/incomings
     */
    public function index(Request $request)
    {
        $query = Incoming::query();

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('consignment_no', 'like', "%{$search}%")
                  ->orWhere('consignor_name', 'like', "%{$search}%")
                  ->orWhere('consignee_name', 'like', "%{$search}%")
                  ->orWhere('invoice_no', 'like', "%{$search}%");
            });
        }

        $limit = max(1, (int) $request->query('limit', 15));
        $page = max(1, (int) $request->query('page', 1));

        $totalRecords = (clone $query)->count();

        //$data = $query->orderByDesc('id')
          //  ->paginate($limit, ['*'], 'page', $page);
        $data = $query->with(['consignor', 'consignee', 'branch'])
    ->orderByDesc('id')
    ->paginate($limit, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $data->items(),
            'totalRecords' => $totalRecords,
            'currentPage' => $data->currentPage(),
            'lastPage' => $data->lastPage(),
        ]);
    }

    /**
     * GET /api/incomings/{incoming}
     */
    public function show(Incoming $incoming)
    {
        $incoming->load(['consignor', 'consignee', 'branch']);
        return response()->json([
            'success' => true,
            'data' => $incoming,
        ]);
    }

    /**
     * POST /api/incomings
     */
   public function store(Request $request)
{
    $validated = $request->validate([
        'consignment_no' => 'nullable|string|max:255',
    
        // Production: uncomment when dropdowns are ready
        'consignor_id' => 'required|integer',
        'consignee_id' => 'required|integer',

        'date' => 'required|date',
        'invoice_no' => 'nullable|string|max:255',
        'branch_id' => 'required|integer',
        'from_city' => 'nullable|string|max:255',
        'to_city' => 'nullable|string|max:255',

        'payment_type' => 'nullable|string|max:100',
        'owner_risk' => 'nullable|boolean',

        //'articles' => 'required|numeric|min:0',
        'description' => 'nullable|string',
        'actual_weight' => 'required|numeric|min:0',
        'rate' => 'required|numeric|min:0',
        'value' => 'nullable|numeric|min:0',
        'qnt' => 'required|integer|min:0',
        'pkts' => 'required|integer|min:0',
        'amount' => 'nullable|numeric|min:0',
        'chargeable_weight' => 'nullable|numeric|min:0',

        'bilti_charge' => 'nullable|numeric|min:0',
        'insurance' => 'nullable|numeric|min:0',
        'pickup_charge' => 'nullable|numeric|min:0',
        'gst' => 'nullable|numeric|min:0',

        'gst_payable_by' => 'nullable|string|max:255',
        'entered_by' => 'nullable|string|max:255',
        
        'transport_by' => 'nullable|string|max:255',
        'commission_rate' => 'nullable|numeric|min:0',
        'commission' => 'nullable|numeric|min:0',
        
    ]);

    // Temporary testing IDs
    //$validated['consignor_id'] = 1;
    //$validated['consignee_id'] = 1;

    $incoming = DB::transaction(function () use ($validated) {
        $validated['commission'] = (float) $validated['actual_weight'] * (float) $validated['rate'];
        return Incoming::create($validated);
    });

    return response()->json([
        'success' => true,
        'message' => 'Incoming created successfully.',
        'data' => $incoming->fresh(),
    ], 201);
}

    /**
     * PUT/PATCH /api/incomings/{incoming}
     */
    public function update(Request $request, Incoming $incoming)
    {
        $validated = $request->validate([
           'consignment_no' => 'nullable|string|max:255',

        // Production: uncomment when dropdowns are ready
        'consignor_id' => 'required|integer',
        'consignee_id' => 'required|integer',

        'date' => 'required|date',
        'invoice_no' => 'nullable|string|max:255',
        'branch_id' => 'required|integer',
        'from_city' => 'nullable|string|max:255',
        'to_city' => 'nullable|string|max:255',

        'payment_type' => 'nullable|string|max:100',
        'owner_risk' => 'nullable|boolean',

        //'articles' => 'required|numeric|min:0',
        'description' => 'nullable|string',
        'actual_weight' => 'required|numeric|min:0',
        'rate' => 'required|numeric|min:0',
        'value' => 'nullable|numeric|min:0',
        'chargeable_weight' => 'nullable|numeric|min:0',

        'bilti_charge' => 'nullable|numeric|min:0',
        'insurance' => 'nullable|numeric|min:0',
        'pickup_charge' => 'nullable|numeric|min:0',
        'gst' => 'nullable|numeric|min:0',

        'gst_payable_by' => 'nullable|string|max:255',
        'entered_by' => 'nullable|string|max:255',
        
        'transport_by' => 'nullable|string|max:255',
        'commission_rate' => 'nullable|numeric|min:0',
        //'commission_amount' => 'nullable|numeric|min:0',
        'commission' => 'nullable|numeric|min:0',
        ]);

        $incoming->fill($validated);
        $validated['commission'] = (float) $validated['actual_weight'] * (float) $validated['rate'];
        $incoming->save();

        return response()->json([
            'success' => true,
            'message' => 'Incoming updated successfully.',
            'data' => $incoming->fresh(),
        ]);
    }

    /**
     * DELETE /api/incomings/{incoming}
     */
    public function destroy(Incoming $incoming)
    {
        $incoming->delete();

        return response()->json([
            'success' => true,
            'message' => 'Incoming deleted successfully.',
        ]);
    }
}