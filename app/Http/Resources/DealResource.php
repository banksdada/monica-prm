<?php

namespace App\Http\Resources;

use App\Helpers\DateHelper;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Deal
 */
class DealResource extends JsonResource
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
            'name' => $this->name,
            'description' => $this->description,
            'stage' => $this->stage,
            'amount' => $this->amount !== null ? (float) $this->amount : null,
            'currency' => $this->currency,
            'expected_close_date' => $this->expected_close_date?->format(config('api.date_timestamp_format')),
            'closed_at' => $this->closed_at !== null ? DateHelper::getTimestamp($this->closed_at) : null,
            'contact' => $this->contact !== null ? [
                'id' => $this->contact->id,
                'name' => $this->contact->name,
            ] : null,
            'company' => $this->company !== null ? [
                'id' => $this->company->id,
                'name' => $this->company->name,
            ] : null,
            'created_at' => DateHelper::getTimestamp($this->created_at),
            'updated_at' => DateHelper::getTimestamp($this->updated_at),
            'links' => [
                'self' => route('api.deals.show', [
                    'vault' => $this->vault_id,
                    'deal' => $this->id,
                ]),
            ],
        ];
    }
}
