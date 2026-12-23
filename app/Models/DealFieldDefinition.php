<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DealFieldDefinition extends Model
{
    use HasFactory;

    protected $table = 'deal_field_definitions';

    public const TYPE_TEXT = 'text';

    public const TYPE_TEXTAREA = 'textarea';

    public const TYPE_NUMBER = 'number';

    public const TYPE_DATE = 'date';

    public const TYPE_SELECT = 'select';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'vault_id',
        'name',
        'type',
        'options',
        'position',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'options' => 'array',
        'position' => 'integer',
    ];

    /**
     * All the available field types.
     *
     * @return list<string>
     */
    public static function types(): array
    {
        return [
            self::TYPE_TEXT,
            self::TYPE_TEXTAREA,
            self::TYPE_NUMBER,
            self::TYPE_DATE,
            self::TYPE_SELECT,
        ];
    }

    /**
     * Get the vault associated with the definition.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\Vault, $this>
     */
    public function vault(): BelongsTo
    {
        return $this->belongsTo(Vault::class);
    }

    /**
     * Get the values associated with the definition.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\DealFieldValue, $this>
     */
    public function values(): HasMany
    {
        return $this->hasMany(DealFieldValue::class);
    }
}
