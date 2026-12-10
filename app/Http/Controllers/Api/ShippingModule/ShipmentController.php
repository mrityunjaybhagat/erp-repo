<?php

namespace App\Http\Controllers\Api\ShippingModule;

use App\Http\Controllers\Controller;
use App\Models\ShippingModule\Shipment;
use App\Models\ShippingModule\ShipmentContact;
use App\Models\ShippingModule\TrackingEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\Customer;

class ShipmentController extends Controller
{
    // GET /shipments?page=&limit=&search=&from=&to=&status=
    public function index(Request $request)
    {
        $query = Shipment::query();

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('awb', 'like', "%{$search}%")
                    ->orWhere('origin_city', 'like', "%{$search}%")
                    ->orWhere('destination_city', 'like', "%{$search}%")
                    ->orWhere('parcel_type', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($from = $request->query('from')) {
            $query->whereDate('booking_date', '>=', $from);
        }

        if ($to = $request->query('to')) {
            $query->whereDate('booking_date', '<=', $to);
        }

        $totalRecords = $query->count();
        $limit = max(1, (int) $request->query('limit', 15));
        $page = max(1, (int) $request->query('page', 1));
        $offset = ($page - 1) * $limit;

        $data = $query->with('trackingEvents')
            ->orderByDesc('booking_date')
            ->orderByDesc('id')
            ->skip($offset)
            ->take($limit)
            ->get();

        return response()->json([
            'data' => $data,
            'totalRecords' => $totalRecords,
        ]);
    }

    public function show(Shipment $shipment)
    {
        //return response()->json($shipment->load('trackingEvents'));
         return response()->json(
            $shipment->load(['trackingEvents', 'customer'])
         );  
    }

    public function store(Request $request)
    {
        //$mobileNumber = $request->input('mobile');
        //$customerId = ShipmentContact::where('mobile', $mobileNumber)->value('id');
    $user = $request->user(); // Current authenticated user
    if (!$user) {
        return response()->json(['message' => 'Unauthenticated.'], 401);
    }
        $validated = $request->validate([
            'origin_city' => 'required|string|max:120',
            'destination_city' => 'required|string|max:120',
            'parcel_type' => 'nullable|string|max:255',
            'weight' => 'nullable|string|max:50',
            'packages' => 'nullable|integer|min:1',
            'notes' => 'nullable|string|max:1000',
            'mobile' => 'required|regex:/^[6-9][0-9]{9}$/',
        ]);
        //$validated['customer_id'] = $user[id];
        //$shipment = DB::transaction(function () use ($validated) {
        $shipment =     DB::transaction(function () use ($validated, $user) {
            $shipment = Shipment::create([
                ...$validated,
                'customer_id' => $user->id,
                'created_by' => $user->id,
                'awb' => Shipment::generateAwb(),
                'status' => 'unvarified',
                'booking_date' => now()->toDateString(),
            ]);

            $shipment->trackingEvents()->create([
                'label' => 'unvarified',
                'location' => $validated['origin_city'],
                'event_time' => now()->toDateTimeString(),
                'completed' => true,
                'sort_order' => 0,
            ]);

            return $shipment;
        });

        return response()->json($shipment->load('trackingEvents'), 201);
    }

    public function update(Request $request, Shipment $shipment)
    {
        $validated = $request->validate([
            'origin_city' => 'sometimes|required|string|max:120',
            'destination_city' => 'sometimes|required|string|max:120',
            'parcel_type' => 'nullable|string|max:255',
            'weight' => 'nullable|string|max:50',
            'packages' => 'nullable|integer|min:1',
            'status' => [
                'sometimes',
                'required',
                Rule::in(Shipment::STATUSES),
            ],
            'booking_date' => 'sometimes|required|date',
            'expected_delivery' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);
        //$shipment->update($validated);
        DB::transaction(function () use ($shipment, $validated) {
    $oldStatus = $shipment->status;

    $shipment->update($validated);

    if (isset($validated['status']) && $oldStatus !== $validated['status']) {
        $statusLabels = [
            'booking_confirmed' => 'Booking Confirmed',
            'pickup_completed' => 'Pickup Completed',
            'in_transit' => 'In Transit',
            'arrived_at_destination' => 'Arrived at Destination City',
            'out_for_delivery' => 'Out for Delivery',
            'delivered' => 'Delivered',
        ];

        $nextOrder = ((int) $shipment->trackingEvents()->max('sort_order')) + 1;

        $shipment->trackingEvents()->create([
            'label' => $statusLabels[$validated['status']] ?? $validated['status'],
            'location' => $shipment->origin_city,
            'event_time' => now(),
            'completed' => true,
            'sort_order' => $nextOrder,
        ]);
    }
});
        return response()->json($shipment->load('trackingEvents'));
    }

    public function destroy(Shipment $shipment)
    {
        $shipment->delete();

        return response()->json(null, 204);
    }

    public function track(string $awb)
    {
        $shipment = Shipment::where('awb', $awb)
            ->with('trackingEvents')
            ->first();

        if (! $shipment) {
            return response()->json([
                'message' => 'No shipment found for that AWB number',
            ], 404);
        }

        return response()->json($shipment);
    }

    // public function myBookings(Request $request)
    // {
    //     $user = $request->user();

    //     //$customerId = ShipmentContact::where('mobile', $user->mobile)->value('id');
    //     $customerId = ShipmentContact::where('user_id', $user->id)->value('id');
    //     if (!$customerId) {
    //         return response()->json(['data' => []]);
    //     }

    //     $shipments = Shipment::where('customer_id', $customerId)
    //         ->with('trackingEvents')
    //         ->orderByDesc('booking_date')
    //         ->get();

    //     return response()->json([
    //         'data' => $shipments,
    //     ]);
    // }
    public function myBookings(Request $request)
{
    $user = $request->user();

    $shipments = Shipment::where('created_by', $user->id)
        ->with('trackingEvents')
        ->orderByDesc('booking_date')
        ->get();

    return response()->json([
        'data' => $shipments,
    ]);
}
}