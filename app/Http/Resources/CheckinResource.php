<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CheckinResource extends JsonResource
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
            'invoice_no'   => $this->invoice_no,
            'payment_status' => $this->payment_status,
            'user_id'      => $this->user_id,
            'contact_id'   => $this->contact_id,
            'warehouse_id' => $this->warehouse_id,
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
            'attachments'  => $this->whenLoaded('attachments'),
        ];
    }
}
