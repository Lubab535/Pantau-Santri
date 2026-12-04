<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nis' => $this->nis,
            'name' => $this->name,
            'gender' => $this->gender,
            'birth_date' => $this->birth_date?->toDateString(),
            'room' => $this->room,
            'photo_url' => $this->photo === null ? null : Storage::disk('public')->url($this->photo),
            'father_name' => $this->father_name,
            'mother_name' => $this->mother_name,
            'parent_phone' => $this->parent_phone,
            'address' => $this->address,
            'wali_id' => $this->when($request->user()?->role === 'admin', $this->wali_id),
            'pic_id' => $this->when($request->user()?->role === 'admin', $this->pic_id),
            'status_category' => CategoryResource::make($this->whenLoaded('statusCategory')),
            'tunggakan_category' => CategoryResource::make($this->whenLoaded('tunggakanCategory')),
            'performa_category' => CategoryResource::make($this->whenLoaded('performaCategory')),
            'is_active' => $this->is_active,
            'qr_code' => $this->when($request->user()?->role === 'admin', $this->qr_code),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
