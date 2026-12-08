<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProgressResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'course_id' => $this->course_id,
            'last_content_id' => $this->last_content_id,
            'completed_content_ids' => $this->idsCompletados(),
            'completed_count' => $this->totalCompletados(),
            'updated_at' => $this->updated_at,
        ];
    }
}
