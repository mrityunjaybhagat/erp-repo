<?php

namespace App\Models\BookingModule;
use App\Models\Consigner;
use App\Models\Consignee;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Incoming extends Model
{
    protected $table = 'incoming_bookings';
    protected $fillable = [
        'consignor_id',
        'consignee_id',

        'consignment_no',
        'date',
        'invoice_no',
        'payment_type',

        'from_city',
        'to_city',
        'branch_id',
        'articles',
        'description',
        'actual_weight',
        'rate',
        'qnt',
        'pkts',
        'amount',
        'value',
        'chargeable_weight',

        'freight',
        'bilti_charge',
        'insurance',
        'pickup_charge',
        'gst',
        'gst_payable_by',
        'grand_total',

        'entered_by',
        'owner_risk',
        'transport_by',
        'commission_rate',
        'commission',
    ];

    protected $casts = [
        'date' => 'date',
        'articles' => 'integer',

        'actual_weight' => 'decimal:2',
        'rate' => 'decimal:2',
        'value' => 'decimal:2',
        'chargeable_weight' => 'decimal:2',

        'freight' => 'decimal:2',
        'bilti_charge' => 'decimal:2',
        'insurance' => 'decimal:2',
        'pickup_charge' => 'decimal:2',
        'gst' => 'decimal:2',
        'grand_total' => 'decimal:2',

        'owner_risk' => 'boolean',
        'commission_rate' => 'decimal:2',
        'commission_amount' => 'decimal:2',
    ];

    public function consignor(): BelongsTo
    {
      return $this->belongsTo(Consigner::class, 'consignor_id');
    }

    public function consignee(): BelongsTo
    {
      return $this->belongsTo(Consignee::class, 'consignee_id');
    }
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
    public static function generateCn()
    {
        do {
            $cn = 'DPS' . str_pad(random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (self::where('consignment_no', $cn)->exists());

        return $cn;
    }
    public static function generateCnSerial()
    {
        $lastBooking = self::where('consignment_no', 'like', 'DPS%')
            ->orderByRaw('CAST(SUBSTRING(consignment_no, 4) AS UNSIGNED) DESC')
            ->first();

        $nextNumber = $lastBooking
            ? ((int) substr($lastBooking->consignment_no, 3)) + 1
            : 1;

        return 'DPS' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

}
