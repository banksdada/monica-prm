<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Deal extends Model
{
    use HasFactory;

    protected $table = 'deals';

    /**
     * Possible deal stages, ordered as they appear in a pipeline.
     */
    public const STAGE_LEAD = 'lead';

    public const STAGE_QUALIFIED = 'qualified';

    public const STAGE_PROPOSAL = 'proposal';

    public const STAGE_NEGOTIATION = 'negotiation';

    public const STAGE_WON = 'won';

    public const STAGE_LOST = 'lost';

    /**
     * The stages that mean the deal is still being worked on.
     */
    public const OPEN_STAGES = [
        self::STAGE_LEAD,
        self::STAGE_QUALIFIED,
        self::STAGE_PROPOSAL,
        self::STAGE_NEGOTIATION,
    ];

    /**
     * The stages that mean the deal is closed.
     */
    public const CLOSED_STAGES = [
        self::STAGE_WON,
        self::STAGE_LOST,
    ];

    /**
     * Probability of closing, per stage, used by the weighted forecast.
     */
    public const STAGE_PROBABILITIES = [
        self::STAGE_LEAD => 10,
        self::STAGE_QUALIFIED => 25,
        self::STAGE_PROPOSAL => 50,
        self::STAGE_NEGOTIATION => 75,
        self::STAGE_WON => 100,
        self::STAGE_LOST => 0,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'vault_id',
        'author_id',
        'owner_id',
        'contact_id',
        'company_id',
        'name',
        'description',
        'stage',
        'amount',
        'currency',
        'expected_close_date',
        'closed_at',
        'position',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'amount' => 'decimal:2',
        'expected_close_date' => 'date',
        'closed_at' => 'datetime',
        'position' => 'integer',
    ];

    /**
     * All the stages, in pipeline order.
     *
     * @return list<string>
     */
    public static function stages(): array
    {
        return [
            self::STAGE_LEAD,
            self::STAGE_QUALIFIED,
            self::STAGE_PROPOSAL,
            self::STAGE_NEGOTIATION,
            self::STAGE_WON,
            self::STAGE_LOST,
        ];
    }

    /**
     * Whether the given stage is a closed stage.
     */
    public static function isClosedStage(string $stage): bool
    {
        return in_array($stage, self::CLOSED_STAGES, true);
    }

    /**
     * Probability of closing for the given stage, in percent.
     */
    public static function probability(string $stage): int
    {
        return self::STAGE_PROBABILITIES[$stage] ?? 0;
    }

    /**
     * Whether the deal has had no activity for longer than the configured
     * rotting delay, and is still open.
     */
    public function isRotting(): bool
    {
        if (! in_array($this->stage, self::OPEN_STAGES, true)) {
            return false;
        }

        $days = (int) config('monica.deal_rotting_days', 14);

        return $this->updated_at !== null
            && $this->updated_at->lt(now()->subDays($days));
    }

    /**
     * Get the vault associated with the deal.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\Vault, $this>
     */
    public function vault(): BelongsTo
    {
        return $this->belongsTo(Vault::class);
    }

    /**
     * Get the author associated with the deal.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Get the owner associated with the deal.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Get the contact associated with the deal.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * Get the company associated with the deal.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the activities associated with the deal.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\DealActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(DealActivity::class)->latest();
    }

    /**
     * Get the tasks associated with the deal.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\DealTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(DealTask::class);
    }

    /**
     * Get the custom field values associated with the deal.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\DealFieldValue, $this>
     */
    public function fieldValues(): HasMany
    {
        return $this->hasMany(DealFieldValue::class);
    }

    /**
     * Get the line items associated with the deal.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\DealLineItem, $this>
     */
    public function lineItems(): HasMany
    {
        return $this->hasMany(DealLineItem::class)->orderBy('position');
    }
}
