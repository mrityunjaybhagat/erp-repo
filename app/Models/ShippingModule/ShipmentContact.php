<?php

namespace App\Models\ShippingModule;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShipmentContact extends Model
{
    protected $table = 'shipment_contacts';

    protected $fillable = [
        'name',
        'email',
        'company',
        'mobile',
        'city',
        'state',
        'pincode',
        'address',
        'gstin',
        'user_id',
    ];

    public function addresses(): HasMany
    {
        return $this->hasMany(ShipmentContactAddress::class, 'contact_id');
    }
}
