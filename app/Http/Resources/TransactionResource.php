<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'permission_number' => $this->permission_number,
            'reason' => $this->reason,
            'leave_date' => $this->leave_date->toIso8601String(),
            'return_date' => $this->return_date->toIso8601String(),
            'status' => $this->status,
            'reject_reason' => $this->reject_reason,
            'decided_at' => $this->decided_at?->toIso8601String(),
            'item' => [
                'id' => $this->item->id,
                'nis' => $this->item->nis,
                'name' => $this->item->name,
            ],
            'requested_by' => [
                'id' => $this->requestedBy->id,
                'name' => $this->requestedBy->name,
            ],
            'witnesses' => $this->details->map(fn ($detail): array => [
                'role' => $detail->witness_role,
                'decision' => $detail->decision,
                'witness_id' => $detail->witness_id,
                'witness_name' => $detail->witness?->name,
                'note' => $detail->note,
                'decided_at' => $detail->decided_at?->toIso8601String(),
            ])->all(),
        ];
    }
}
