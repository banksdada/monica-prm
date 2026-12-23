<?php

namespace App\Http\Resources;

use App\Helpers\DateHelper;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\DealTask
 */
class DealTaskResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'description' => $this->description,
            'completed' => $this->completed,
            'completed_at' => $this->completed_at !== null ? DateHelper::getTimestamp($this->completed_at) : null,
            'due_at' => $this->due_at !== null ? DateHelper::getTimestamp($this->due_at) : null,
            'author' => $this->author !== null ? [
                'id' => $this->author->id,
                'name' => $this->author->name,
            ] : null,
            'created_at' => DateHelper::getTimestamp($this->created_at),
            'updated_at' => DateHelper::getTimestamp($this->updated_at),
        ];
    }
}
