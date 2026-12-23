<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DealFieldValue extends Model
{
    use HasFactory;

    protected $table = 'deal_field_values';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'deal_id',
        'deal_field_definition_id',
        'value',
    ];

    /**
     * Get the deal associated with the value.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\Deal, $this>
     */
    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    /**
     * Get the definition associated with the value.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\DealFieldDefinition, $this>
     */
    public function definition(): BelongsTo
    {
        return $this->belongsTo(DealFieldDefinition::class, 'deal_field_definition_id');
    }
}
