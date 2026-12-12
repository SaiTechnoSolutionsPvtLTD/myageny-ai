<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class ProductionTaskStatus extends Model
{
    use HasFactory, BelongsToCompany;

    protected $fillable = [
        'company_id',
        'production_initiation_id',
        'slug',
        'name',
        'color',
        'sort_order',
        'is_default',
        'created_by',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_default' => 'boolean',
    ];

    public const DEFAULT_STATUSES = [
        [
            'slug' => 'pending',
            'name' => 'Pending',
            'color' => '#ea580c',
            'sort_order' => 1,
            'is_default' => true,
        ],
        [
            'slug' => 'in_progress',
            'name' => 'In Progress',
            'color' => '#2563eb',
            'sort_order' => 2,
            'is_default' => true,
        ],
        [
            'slug' => 'completed',
            'name' => 'Completed',
            'color' => '#16a34a',
            'sort_order' => 3,
            'is_default' => true,
        ],
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function productionInitiation(): BelongsTo
    {
        return $this->belongsTo(ProductionInitiation::class, 'production_initiation_id');
    }

    /**
     * Ensure default statuses exist for the given company and return all ordered statuses.
     */
    public static function forCompany(?int $companyId): Collection
    {
        return static::forScope($companyId, null);
    }

    /**
     * Ensure default statuses exist for a specific project and return all ordered statuses.
     */
    public static function forProject(?int $companyId, int $productionInitiationId): Collection
    {
        return static::forScope($companyId, $productionInitiationId);
    }

    protected static function forScope(?int $companyId, ?int $productionInitiationId): Collection
    {
        $query = static::withoutGlobalScopes()
            ->when(
                $companyId !== null,
                fn ($q) => $q->where('company_id', $companyId),
                fn ($q) => $q->whereNull('company_id')
            )
            ->when(
                $productionInitiationId !== null,
                fn ($q) => $q->where('production_initiation_id', $productionInitiationId),
                fn ($q) => $q->whereNull('production_initiation_id')
            )
            ->orderBy('sort_order')
            ->orderBy('id');

        $statuses = $query->get();

        if ($statuses->isEmpty()) {
            foreach (self::DEFAULT_STATUSES as $def) {
                static::withoutGlobalScopes()->firstOrCreate(
                    [
                        'company_id' => $companyId,
                        'production_initiation_id' => $productionInitiationId,
                        'slug' => $def['slug'],
                    ],
                    [
                        'name' => $def['name'],
                        'color' => $def['color'],
                        'sort_order' => $def['sort_order'],
                        'is_default' => true,
                    ]
                );
            }

            $statuses = $query->get();
        }

        return $statuses;
    }
}
