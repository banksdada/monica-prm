<?php

namespace App\Domains\Vault\ManageDeals\Web\ViewHelpers;

use App\Helpers\DateHelper;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\DealActivity;
use App\Models\DealFieldDefinition;
use App\Models\DealLineItem;
use App\Models\DealSavedView;
use App\Models\DealTask;
use App\Models\User;
use App\Models\Vault;

class DealIndexViewHelper
{
    /**
     * Get all the data needed to display the deals pipeline.
     */
    public static function data(Vault $vault, User $user): array
    {
        $deals = Deal::where('vault_id', $vault->id)
            ->with(['contact', 'company', 'owner', 'fieldValues'])
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        return [
            'stages' => self::stages(),
            'deals' => $deals->map(fn (Deal $deal) => self::dto($deal, $user))->values(),
            'contacts' => self::contacts($vault),
            'companies' => self::companies($vault),
            'owners' => self::owners($vault),
            'currencies' => self::currencies($vault),
            'rotting_days' => (int) config('monica.deal_rotting_days', 14),
            'saved_views' => self::savedViews($vault, $user),
            'custom_fields' => self::customFields($vault),
            'url' => [
                'store' => route('vault.deals.store', [
                    'vault' => $vault->id,
                ]),
                'saved_view_store' => route('vault.deals.saved_view.store', [
                    'vault' => $vault->id,
                ]),
                'field_store' => route('vault.deals.field.store', [
                    'vault' => $vault->id,
                ]),
            ],
        ];
    }

    /**
     * The stages of the pipeline, in order, with their display information.
     */
    public static function stages(): array
    {
        return [
            [
                'value' => Deal::STAGE_LEAD,
                'label' => 'Lead',
                'probability' => Deal::probability(Deal::STAGE_LEAD),
                'bg_color' => 'bg-sky-50 dark:bg-sky-950/40',
                'text_color' => 'text-sky-700 dark:text-sky-300',
                'border_color' => 'border-sky-200 dark:border-sky-900',
                'dot_color' => 'bg-sky-500',
            ],
            [
                'value' => Deal::STAGE_QUALIFIED,
                'label' => 'Qualified',
                'probability' => Deal::probability(Deal::STAGE_QUALIFIED),
                'bg_color' => 'bg-indigo-50 dark:bg-indigo-950/40',
                'text_color' => 'text-indigo-700 dark:text-indigo-300',
                'border_color' => 'border-indigo-200 dark:border-indigo-900',
                'dot_color' => 'bg-indigo-500',
            ],
            [
                'value' => Deal::STAGE_PROPOSAL,
                'label' => 'Proposal',
                'probability' => Deal::probability(Deal::STAGE_PROPOSAL),
                'bg_color' => 'bg-amber-50 dark:bg-amber-950/40',
                'text_color' => 'text-amber-700 dark:text-amber-300',
                'border_color' => 'border-amber-200 dark:border-amber-900',
                'dot_color' => 'bg-amber-500',
            ],
            [
                'value' => Deal::STAGE_NEGOTIATION,
                'label' => 'Negotiation',
                'probability' => Deal::probability(Deal::STAGE_NEGOTIATION),
                'bg_color' => 'bg-orange-50 dark:bg-orange-950/40',
                'text_color' => 'text-orange-700 dark:text-orange-300',
                'border_color' => 'border-orange-200 dark:border-orange-900',
                'dot_color' => 'bg-orange-500',
            ],
            [
                'value' => Deal::STAGE_WON,
                'label' => 'Won',
                'probability' => Deal::probability(Deal::STAGE_WON),
                'bg_color' => 'bg-emerald-50 dark:bg-emerald-950/40',
                'text_color' => 'text-emerald-700 dark:text-emerald-300',
                'border_color' => 'border-emerald-200 dark:border-emerald-900',
                'dot_color' => 'bg-emerald-500',
            ],
            [
                'value' => Deal::STAGE_LOST,
                'label' => 'Lost',
                'probability' => Deal::probability(Deal::STAGE_LOST),
                'bg_color' => 'bg-rose-50 dark:bg-rose-950/40',
                'text_color' => 'text-rose-700 dark:text-rose-300',
                'border_color' => 'border-rose-200 dark:border-rose-900',
                'dot_color' => 'bg-rose-500',
            ],
        ];
    }

    /**
     * Get the data needed to display the deal detail page.
     */
    public static function show(Vault $vault, Deal $deal, User $user): array
    {
        return [
            'deal' => self::dto($deal, $user, withUrls: true),
            'activities' => $deal->activities()
                ->with('author')
                ->get()
                ->map(fn ($activity) => self::dtoActivity($deal, $activity, $user))
                ->values(),
            'tasks' => $deal->tasks()
                ->orderBy('completed')
                ->orderBy('due_at')
                ->orderBy('id')
                ->get()
                ->map(fn ($task) => self::dtoTask($deal, $task, $user))
                ->values(),
            'line_items' => $deal->lineItems
                ->map(fn (DealLineItem $item) => self::dtoLineItem($deal, $item))
                ->values(),
            'line_items_total' => $deal->lineItems->sum(fn (DealLineItem $item) => $item->total()),
            'stages' => self::stages(),
            'contacts' => self::contacts($vault),
            'companies' => self::companies($vault),
            'owners' => self::owners($vault),
            'currencies' => self::currencies($vault),
            'rotting_days' => (int) config('monica.deal_rotting_days', 14),
            'custom_fields' => self::customFields($vault),
            'url' => [
                'index' => route('vault.deals.index', [
                    'vault' => $vault->id,
                ]),
                'activity_store' => route('vault.deals.activity.store', [
                    'vault' => $vault->id,
                    'deal' => $deal->id,
                ]),
                'task_store' => route('vault.deals.task.store', [
                    'vault' => $vault->id,
                    'deal' => $deal->id,
                ]),
                'line_item_store' => route('vault.deals.line_item.store', [
                    'vault' => $vault->id,
                    'deal' => $deal->id,
                ]),
                'quote' => route('vault.deals.quote', [
                    'vault' => $vault->id,
                    'deal' => $deal->id,
                ]),
            ],
        ];
    }

    /**
     * Represent a line item of a deal in the frontend.
     */
    public static function dtoLineItem(Deal $deal, DealLineItem $item): array
    {
        return [
            'id' => $item->id,
            'name' => $item->name,
            'description' => $item->description,
            'quantity' => (float) $item->quantity,
            'unit_price' => (float) $item->unit_price,
            'unit_price_formatted' => number_format((float) $item->unit_price, 2, '.', ','),
            'total' => $item->total(),
            'total_formatted' => number_format($item->total(), 2, '.', ','),
            'url' => [
                'update' => route('vault.deals.line_item.update', [
                    'vault' => $deal->vault_id,
                    'deal' => $deal->id,
                    'item' => $item->id,
                ]),
                'destroy' => route('vault.deals.line_item.destroy', [
                    'vault' => $deal->vault_id,
                    'deal' => $deal->id,
                    'item' => $item->id,
                ]),
            ],
        ];
    }

    /**
     * Represent a task of a deal in the frontend.
     */
    public static function dtoTask(Deal $deal, DealTask $task, User $user): array
    {
        return [
            'id' => $task->id,
            'label' => $task->label,
            'description' => $task->description,
            'completed' => $task->completed,
            'due_at' => $task->due_at !== null ? [
                'raw' => $task->due_at->format('Y-m-d'),
                'formatted' => DateHelper::format($task->due_at, $user),
                'is_late' => $task->due_at->isPast() && ! $task->completed,
            ] : null,
            'url' => [
                'update' => route('vault.deals.task.update', [
                    'vault' => $deal->vault_id,
                    'deal' => $deal->id,
                    'task' => $task->id,
                ]),
                'toggle' => route('vault.deals.task.toggle', [
                    'vault' => $deal->vault_id,
                    'deal' => $deal->id,
                    'task' => $task->id,
                ]),
                'destroy' => route('vault.deals.task.destroy', [
                    'vault' => $deal->vault_id,
                    'deal' => $deal->id,
                    'task' => $task->id,
                ]),
            ],
        ];
    }

    /**
     * Represent a deal activity in the frontend.
     */
    public static function dtoActivity(Deal $deal, DealActivity $activity, User $user): array
    {
        return [
            'id' => $activity->id,
            'type' => $activity->type,
            'body' => $activity->body,
            'metadata' => $activity->metadata,
            'author' => $activity->author !== null ? [
                'id' => $activity->author->id,
                'name' => $activity->author->name,
            ] : null,
            'created_at' => DateHelper::format($activity->created_at, $user),
            'url' => [
                'destroy' => route('vault.deals.activity.destroy', [
                    'vault' => $deal->vault_id,
                    'deal' => $deal->id,
                    'activity' => $activity->id,
                ]),
            ],
        ];
    }

    /**
     * Represent a deal in the frontend.
     */
    public static function dto(Deal $deal, User $user, bool $withUrls = true): array
    {
        $urls = [];

        if ($withUrls) {
            $urls = [
                'show' => route('vault.deals.show', [
                    'vault' => $deal->vault_id,
                    'deal' => $deal->id,
                ]),
                'update' => route('vault.deals.update', [
                    'vault' => $deal->vault_id,
                    'deal' => $deal->id,
                ]),
                'destroy' => route('vault.deals.destroy', [
                    'vault' => $deal->vault_id,
                    'deal' => $deal->id,
                ]),
                'stage' => route('vault.deals.stage.update', [
                    'vault' => $deal->vault_id,
                    'deal' => $deal->id,
                ]),
            ];
        }

        return [
            'id' => $deal->id,
            'name' => $deal->name,
            'description' => $deal->description,
            'stage' => $deal->stage,
            'probability' => Deal::probability($deal->stage),
            'amount' => $deal->amount !== null ? (float) $deal->amount : null,
            'amount_formatted' => $deal->amount !== null ? number_format((float) $deal->amount, 2, '.', ',') : null,
            'weighted_amount' => (float) $deal->amount * Deal::probability($deal->stage) / 100,
            'currency' => $deal->currency,
            'is_rotting' => $deal->isRotting(),
            'expected_close_date' => $deal->expected_close_date !== null ? [
                'raw' => $deal->expected_close_date->format('Y-m-d'),
                'formatted' => DateHelper::format($deal->expected_close_date, $user),
            ] : null,
            'closed_at' => $deal->closed_at !== null ? DateHelper::format($deal->closed_at, $user) : null,
            'closed_at_raw' => $deal->closed_at?->toIso8601String(),
            'created_at' => DateHelper::format($deal->created_at, $user),
            'created_at_raw' => $deal->created_at?->toIso8601String(),
            'owner' => $deal->owner !== null ? [
                'id' => $deal->owner->id,
                'name' => $deal->owner->name,
            ] : null,
            'custom_fields' => $deal->fieldValues
                ->mapWithKeys(fn ($value) => [$value->deal_field_definition_id => $value->value])
                ->all(),
            'contact' => $deal->contact !== null ? [
                'id' => $deal->contact->id,
                'name' => $deal->contact->name,
                'avatar' => $deal->contact->avatar,
                'url' => [
                    'show' => route('contact.show', [
                        'vault' => $deal->contact->vault_id,
                        'contact' => $deal->contact->id,
                    ]),
                ],
            ] : null,
            'company' => $deal->company !== null ? [
                'id' => $deal->company->id,
                'name' => $deal->company->name,
                'url' => [
                    'show' => route('vault.companies.show', [
                        'vault' => $deal->company->vault_id,
                        'company' => $deal->company->id,
                    ]),
                ],
            ] : null,
            'url' => $urls,
        ];
    }

    /**
     * The contacts of the vault, to associate with a deal.
     */
    public static function contacts(Vault $vault): array
    {
        return $vault->contacts()
            ->get()
            ->sortByCollator('name')
            ->map(fn (Contact $contact) => [
                'id' => $contact->id,
                'name' => $contact->name,
            ])
            ->values()
            ->all();
    }

    /**
     * The members of the vault, who can own a deal.
     */
    public static function owners(Vault $vault): array
    {
        return $vault->users()
            ->get()
            ->sortByCollator('name')
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
            ])
            ->values()
            ->all();
    }

    /**
     * The companies of the vault, to associate with a deal.
     */
    public static function companies(Vault $vault): array
    {
        return $vault->companies()
            ->get()
            ->sortByCollator('name')
            ->map(fn (Company $company) => [
                'id' => $company->id,
                'name' => $company->name,
            ])
            ->values()
            ->all();
    }

    /**
     * The custom field definitions of the vault.
     */
    public static function customFields(Vault $vault): array
    {
        return DealFieldDefinition::where('vault_id', $vault->id)
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->map(fn (DealFieldDefinition $definition) => self::dtoField($vault->id, $definition))
            ->values()
            ->all();
    }

    /**
     * Represent a custom field definition in the frontend.
     */
    public static function dtoField(string $vaultId, DealFieldDefinition $definition): array
    {
        return [
            'id' => $definition->id,
            'name' => $definition->name,
            'type' => $definition->type,
            'options' => $definition->options ?? [],
            'url' => [
                'update' => route('vault.deals.field.update', [
                    'vault' => $vaultId,
                    'field' => $definition->id,
                ]),
                'destroy' => route('vault.deals.field.destroy', [
                    'vault' => $vaultId,
                    'field' => $definition->id,
                ]),
            ],
        ];
    }

    /**
     * The saved views of the user, to restore filters quickly.
     */
    public static function savedViews(Vault $vault, User $user): array
    {
        return DealSavedView::where('vault_id', $vault->id)
            ->where('user_id', $user->id)
            ->orderBy('name')
            ->get()
            ->map(fn (DealSavedView $view) => [
                'id' => $view->id,
                'name' => $view->name,
                'filters' => $view->filters ?? [],
                'url' => [
                    'destroy' => route('vault.deals.saved_view.destroy', [
                        'vault' => $vault->id,
                        'savedView' => $view->id,
                    ]),
                ],
            ])
            ->values()
            ->all();
    }

    /**
     * The currencies enabled on the account.
     *
     * @return list<string>
     */
    public static function currencies(Vault $vault): array
    {
        $currencies = $vault->account
            ->currencies()
            ->wherePivot('active', true)
            ->orderBy('code')
            ->pluck('code')
            ->all();

        return $currencies === [] ? ['USD'] : $currencies;
    }
}
