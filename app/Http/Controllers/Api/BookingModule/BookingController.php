<?php

namespace App\Http\Controllers\Api\BookingModule;

use App\Http\Controllers\Controller;
use App\Models\BookingModule\Booking;
use App\Models\Consigner;
use App\Models\Consignee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\BookingResource;
class BookingController extends Controller
{
    /**
     * GET /api/bookings
     */
    public function index(Request $request)
    {
        $query = Booking::query();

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
        $data = $query->with(['consignor', 'consignee'])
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
     * GET /api/bookings/{booking}
     */
    public function show(Booking $booking)
    {
        $booking->load(['consignor', 'consignee']);
        return response()->json([
            'success' => true,
            'data' => $booking,
        ]);
    }

    public function nextConsignmentNo()
    {
        $nextId = DB::table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'bookings')
            ->value('AUTO_INCREMENT');

        return response()->json([
            'success' => true,
            'consignment_no' => 'DPS' . str_pad(
                $nextId, 4, '0', STR_PAD_LEFT
            ),
        ]);
    }
    /**
     * POST /api/bookings
     */
   public function store(Request $request)
{
    $validated = $request->validate([
        //'consignment_no' => 'nullable|string|max:255',

        // Production: uncomment when dropdowns are ready
        'consignor_id' => 'required|integer',
        'consignee_id' => 'required|integer',

        'date' => 'required|date',
        'invoice_no' => 'nullable|string|max:255',
        'from_city' => 'required|string|max:255',
        'to_city' => 'required|string|max:255',

        'payment_type' => 'nullable|string|max:100',
        'owner_risk' => 'nullable|boolean',

        'articles' => 'required|numeric|min:0',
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
    ]);

    // Temporary testing IDs
    //$validated['consignor_id'] = 1;
    //$validated['consignee_id'] = 1;

    $booking = DB::transaction(function () use ($validated) {

        $validated['freight'] =
            (float) $validated['rate'] *
            (float) $validated['actual_weight'];

        $validated['grand_total'] =
            $validated['freight'] +
            (float) ($validated['bilti_charge'] ?? 0) +
            (float) ($validated['insurance'] ?? 0) +
            (float) ($validated['pickup_charge'] ?? 0) +
            (float) ($validated['gst'] ?? 0);

        $validated['owner_risk'] =
            (bool) ($validated['owner_risk'] ?? false);

        //return Booking::create($validated);
        $booking = Booking::create($validated);
        $booking->consignment_no = 'DPS' . str_pad(
            $booking->id, 4, '0', STR_PAD_LEFT
        );

        $booking->save();

        return $booking;
    });

    return response()->json([
        'success' => true,
        'message' => 'Booking created successfully.',
        'data' => $booking->fresh(),
    ], 201);
}

    /**
     * PUT/PATCH /api/bookings/{booking}
     */
    public function update(Request $request, Booking $booking)
    {
        $validated = $request->validate([
            //'consignment_no' => 'sometimes|nullable|string|max:255',
            'consignor_id' => 'required|integer', // Production
            //'consignor_id' => 1, // Testing
             'consignee_id' => 'required|integer', // Production
            //'consignee_id' => 1, // Testing
            // 'consignor_name' => 'sometimes|required|string|max:255',
            // 'consignor_address' => 'sometimes|nullable|string',
            // 'consignor_gstin' => 'sometimes|nullable|string|max:50',
            // 'consignor_phone' => 'sometimes|nullable|string|max:30',

            // 'consignee_name' => 'sometimes|required|string|max:255',
            // 'consignee_address' => 'sometimes|nullable|string',
            // 'consignee_gstin' => 'sometimes|nullable|string|max:50',
            // 'consignee_phone' => 'sometimes|nullable|string|max:30',

            'date' => 'sometimes|required|date',
            'invoice_no' => 'sometimes|nullable|string|max:255',
            'from_city' => 'sometimes|required|string|max:255',
            'to_city' => 'sometimes|required|string|max:255',

            'payment_type' => 'sometimes|nullable|string|max:100',
            'owner_risk' => 'sometimes|nullable|boolean',

            'articles' => 'sometimes|required|numeric|min:0',
            'description' => 'sometimes|nullable|string',
            'actual_weight' => 'sometimes|required|numeric|min:0',
            'rate' => 'sometimes|required|numeric|min:0',
            'value' => 'sometimes|nullable|numeric|min:0',
            'chargeable_weight' => 'sometimes|nullable|numeric|min:0',

            'bilti_charge' => 'sometimes|nullable|numeric|min:0',
            'insurance' => 'sometimes|nullable|numeric|min:0',
            'pickup_charge' => 'sometimes|nullable|numeric|min:0',
            'gst' => 'sometimes|nullable|numeric|min:0',

            'gst_payable_by' => 'sometimes|nullable|string|max:255',
            'entered_by' => 'sometimes|nullable|string|max:255',
        ]);

        $booking->fill($validated);

        $booking->freight =
            (float) $booking->rate * (float) $booking->actual_weight;

        $booking->grand_total =
            (float) $booking->freight +
            (float) $booking->bilti_charge +
            (float) $booking->insurance +
            (float) $booking->pickup_charge +
            (float) $booking->gst;

        $booking->save();

        return response()->json([
            'success' => true,
            'message' => 'Booking updated successfully.',
            'data' => $booking->fresh(),
        ]);
    }

    /**
     * DELETE /api/bookings/{booking}
     */
    public function destroy(Booking $booking)
    {
        $booking->delete();

        return response()->json([
            'success' => true,
            'message' => 'Booking deleted successfully.',
        ]);
    }
}