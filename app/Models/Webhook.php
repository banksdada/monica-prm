<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Webhook extends Model
{
    use HasFactory;

    protected $table = 'webhooks';

    public const EVENT_DEAL_CREATED = 'deal.created';

    public const EVENT_DEAL_UPDATED = 'deal.updated';

    public const EVENT_DEAL_STAGE_CHANGED = 'deal.stage_changed';

    public const EVENT_DEAL_DELETED = 'deal.deleted';

    public const EVENT_DEAL_ACTIVITY_CREATED = 'deal.activity_created';

    public const EVENT_DEAL_ACTIVITY_DELETED = 'deal.activity_deleted';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'vault_id',
        'author_id',
        'name',
        'url',
        'secret',
        'events',
        'active',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'events' => 'array',
        'active' => 'boolean',
    ];

    /**
     * All the events a webhook can subscribe to.
     *
     * @return list<string>
     */
    public static function events(): array
    {
        return [
            self::EVENT_DEAL_CREATED,
            self::EVENT_DEAL_UPDATED,
            self::EVENT_DEAL_STAGE_CHANGED,
            self::EVENT_DEAL_DELETED,
            self::EVENT_DEAL_ACTIVITY_CREATED,
            self::EVENT_DEAL_ACTIVITY_DELETED,
        ];
    }

    /**
     * Whether this webhook listens to the given event.
     * An empty subscription list means every event.
     */
    public function wantsEvent(string $event): bool
    {
        if (! $this->active) {
            return false;
        }

        return $this->events === null
            || $this->events === []
            || in_array($event, $this->events, true);
    }

    /**
     * Get the vault associated with the webhook.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\Vault, $this>
     */
    public function vault(): BelongsTo
    {
        return $this->belongsTo(Vault::class);
    }

    /**
     * Get the author associated with the webhook.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
