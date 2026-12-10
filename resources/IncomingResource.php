<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class IncomingResource extends JsonResource
{
    public function toArray($request)
    {
        return array_merge(
            $this->resource->withoutRelations()->toArray(),
            [
                'consignor_name'    => $this->consignor?->name,
                'consignor_address' => $this->consignor?->address,
                'consignor_gstin'   => $this->consignor?->gstin,
                'consignor_phone'   => $this->consignor?->phone,

                'consignee_name'    => $this->consignee?->name,
                'consignee_address' => $this->consignee?->address,
                'consignee_gstin'   => $this->consignee?->gstin,
                'consignee_phone'   => $this->consignee?->phone,
            ]
        );
    }
}