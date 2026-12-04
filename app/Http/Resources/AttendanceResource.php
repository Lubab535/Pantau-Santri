<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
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
            'direction' => $this->direction,
            'scanned_at' => $this->scanned_at->toIso8601String(),
            'is_late' => $this->is_late,
            'late_minutes' => $this->late_minutes,
            'note' => $this->note,
            'item' => [
                'id' => $this->item->id,
                'nis' => $this->item->nis,
                'name' => $this->item->name,
                'status' => $this->item->statusCategory->name,
            ],
            'scanned_by' => [
                'id' => $this->scannedBy->id,
                'name' => $this->scannedBy->name,
            ],
            'transaction' => $this->transaction === null ? null : [
                'id' => $this->transaction->id,
                'permission_number' => $this->transaction->permission_number,
            ],
        ];
    }
}
