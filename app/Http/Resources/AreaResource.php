<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AreaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'warehouse_id' => $this->warehouse_id,
            'floor_id' => $this->floor_id,
            'name' => $this->name,
            'code' => $this->code,
            'details' => $this->details,
            'active' => $this->active,
            'warehouse' => $this->whenLoaded('warehouse', fn() => [
                'id' => $this->warehouse->id,
                'name' => $this->warehouse->name,
                'code' => $this->warehouse->code,
            ]),
            'floor' => $this->whenLoaded('floor', fn() => [
                'id' => $this->floor->id,
                'name' => $this->floor->name,
                'code' => $this->floor->code,
            ]),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
