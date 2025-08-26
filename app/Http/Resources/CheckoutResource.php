<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CheckoutResource extends JsonResource
{
    public function toArray($request)
    {
        // return parent::toArray($request);
        return [
            'id'           => $this->id,
            'date'         => $this->date,
            'draft'        => $this->draft,
            'details'      => $this->details,
            'reference'    => $this->reference,
            'user_id'      => $this->user_id,
            'contact_id'   => $this->contact_id,
            'warehouse_id' => $this->warehouse_id,
            'floor_id'     => $this->floor_id,
            'area_id'      => $this->area_id,
            'sup_location' => $this->sup_location,
            'activity_id'  => $this->activity_id,
            'created_at'   => $this->created_at,
            'updated_at'   => $this->updated_at,
            'deleted_at'   => $this->deleted_at,
            'approval_status' => $this->approval_status,
            'approval_notes' => $this->approval_notes,
            'approved_by' => $this->approved_by,
            'approved_at' => $this->approved_at,
            'approval_info' => $this->approval_info ?? null,
            'user'         => $this->whenLoaded('user'),
            'items'        => $this->whenLoaded('items'),
            'contact'      => $this->whenLoaded('contact'),
            'warehouse'    => $this->whenLoaded('warehouse'),
            'floor'        => $this->whenLoaded('floor'),
            'area'         => $this->whenLoaded('area'),
            'activity'     => $this->whenLoaded('activity'),
            'attachments'  => $this->whenLoaded('attachments'),
        ];
    }
}
