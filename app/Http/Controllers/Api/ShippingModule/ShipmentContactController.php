<?php

namespace App\Http\Controllers\Api\ShippingModule;

use App\Http\Controllers\Controller;
use App\Models\ShippingModule\ShipmentContact;
use Illuminate\Http\Request;

class ShipmentContactController extends Controller
{
    // Search contacts for sender/receiver selection
    public function index(Request $request)
    {
        $search = trim($request->query('search', ''));

        $query = ShipmentContact::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('company', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%");
            });
        }

        return response()->json(
            $query->orderBy('name')->limit(20)->get()
        );
    }

    // Create contact
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'mobile' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'gstin' => 'nullable|string|max:20',
        ]);

        $customer = ShipmentContact::create($validated);

        return response()->json($customer, 201);
    }

    // Get contact
    public function show(ShipmentContact $shipmentContact)
    {
        return response()->json($shipmentContact);
    }

    // Update contact
    public function update(Request $request, ShipmentContact $shipmentContact)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'company' => 'nullable|string|max:255',
            'mobile' => 'sometimes|required|regex:/^[6-9][0-9]{9}$/',
            'email' => 'nullable|email|max:255',
        ]);

        $shipmentContact->update($validated);

        return response()->json($shipmentContact);
    }

    // Delete contact
    public function destroy(ShipmentContact $shipmentContact)
    {
        $shipmentContact->delete();

        return response()->json(null, 204);
    }
}
