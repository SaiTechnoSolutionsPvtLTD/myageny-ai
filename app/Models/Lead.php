<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use HasFactory, SoftDeletes, BelongsToCompany;

    protected static ?array $sourceOptionsCache = null;
    protected static ?array $statusOptionsCache = null;

    protected $fillable = [
        'company_name',
        'contact_name',
        'lead_date',
        'mobile_number',
        'email',
        'lead_source',
        'lead_status',
        'lead_source_id',
        'lead_status_id',
        'product_name',
        'product_id',
        'priority',
        'deal_value',
        'remarks',
        'company_id',
        'branch_id',
        'assigned_to',
        'created_by',
        'facebook_lead_id',
        'facebook_campaign_id',
        'facebook_payload',
        'customer_support_tl_id',
        'customer_support_executive_id',
        'customer_support_allocated_at',
        'pre_sale_executive_id',
    ];

    protected $casts = [
        'lead_date'      => 'date',
        'deal_value'     => 'decimal:2',
        'facebook_payload' => 'array',
        'lead_source_id' => 'integer',
        'lead_status_id' => 'integer',
        'customer_support_allocated_at' => 'datetime',
    ];

    // ── Constants ──────────────────────────────────────────────────

    const PRIORITIES = [
        'low'    => 'Low',
        'medium' => 'Medium',
        'high'   => 'High',
    ];

    // Shared mobile_number validation rule — an optional leading '+' (for a
    // country code) followed by 7-15 digits, per the ITU-T E.164 numbering
    // plan international phone numbers are built on (15 digits is E.164's
    // hard max; 7 is a practical floor below which a value is essentially
    // never a genuine subscriber number). Used by StoreLeadRequest,
    // UpdateLeadRequest, and the mobile App\Http\Controllers\App\LeadController
    // store()/update() actions so web, mobile API, and this model all agree
    // on the same rule instead of drifting independently. Mirrored on the
    // Flutter side in lib/utils/phone_validation.dart. A plain 10-digit
    // Indian mobile number (with or without a leading +91) already matches
    // this, so existing numbers are unaffected.
    const MOBILE_NUMBER_REGEX = '/^\+?[0-9]{7,15}$/';

    const STATUS_COLORS = [
        'new'         => ['bg' => '#eff6ff', 'text' => '#2563eb', 'border' => '#bfdbfe'],
        'qualified'   => ['bg' => '#f0fdfa', 'text' => '#0f766e', 'border' => '#99f6e4'],
        'proposal'    => ['bg' => '#faf5ff', 'text' => '#7c3aed', 'border' => '#e9d5ff'],
        'negotiation' => ['bg' => '#fffbeb', 'text' => '#b45309', 'border' => '#fde68a'],
        'won'         => ['bg' => '#f0fdf4', 'text' => '#16a34a', 'border' => '#bbf7d0'],
        'lost'        => ['bg' => '#fef2f2', 'text' => '#dc2626', 'border' => '#fecaca'],
    ];

    const PRIORITY_COLORS = [
        'low'    => ['bg' => '#f0fdf4', 'text' => '#16a34a', 'border' => '#bbf7d0'],
        'medium' => ['bg' => '#fffbeb', 'text' => '#b45309', 'border' => '#fde68a'],
        'high'   => ['bg' => '#fef2f2', 'text' => '#dc2626', 'border' => '#fecaca'],
    ];

    // ── Relationships ──────────────────────────────────────────────

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function leadSource()
    {
        return $this->belongsTo(LeadSource::class, 'lead_source_id');
    }

    public function leadStatus()
    {
        return $this->belongsTo(LeadStatus::class, 'lead_status_id');
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function customerSupportTl()
    {
        return $this->belongsTo(User::class, 'customer_support_tl_id');
    }



    public function customerSupportExecutive()
    {
        return $this->belongsTo(User::class, 'customer_support_executive_id');
    }

    public function preSaleExecutive()
    {
        return $this->belongsTo(User::class, 'pre_sale_executive_id');
    }

    public function cstUpdates(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LeadCstUpdate::class)->latest();
    }

    public function meetings(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LeadMeeting::class)->latest();
    }

    public function productionInitiations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProductionInitiation::class);
    }

    public function customerCampaigns(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CustomerCampaign::class)->latest();
    }

    public function activeCustomerCampaigns(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CustomerCampaign::class)->where('status', 'active');
    }

    /**
     * Returns [id => name] map for all lead sources.
     */
    public static function sourceOptions(): array
    {
        if (static::$sourceOptionsCache !== null) {
            return static::$sourceOptionsCache;
        }

        return static::$sourceOptionsCache = LeadSource::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    /**
     * Returns array of valid lead source IDs.
     */
    public static function sourceKeys(): array
    {
        return array_keys(static::sourceOptions());
    }

    /**
     * Returns [id => name] map for all lead statuses.
     */
    public static function statusOptions(): array
    {
        if (static::$statusOptionsCache !== null) {
            return static::$statusOptionsCache;
        }

        return static::$statusOptionsCache = LeadStatus::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    /**
     * Returns array of valid lead status IDs.
     */
    public static function statusKeys(): array
    {
        return array_keys(static::statusOptions());
    }

    // ── Scopes ────────────────────────────────────────────────────

    public function scopeForUser($query, $userId)
    {
        return $query->where('assigned_to', $userId)
            ->orWhere('created_by', $userId);
    }

    public function scopeForBranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeConverted($query)
    {
        $convertedStatusIds = LeadStatus::whereRaw('LOWER(name) in (?, ?)', ['converted', 'won'])->pluck('id')->toArray();
        if (empty($convertedStatusIds)) {
            $convertedStatusIds = [5, 15];
        }

        return $query->where(function ($q) use ($convertedStatusIds) {
            $q->whereIn('lead_status', ['won', 'converted'])
              ->orWhereIn('lead_status', $convertedStatusIds)
              ->orWhereIn('lead_status_id', $convertedStatusIds)
              ->orWhereHas('products', function ($pq) use ($convertedStatusIds) {
                  $pq->whereRaw('LOWER(product_status) in (?, ?)', ['converted', 'won'])
                     ->orWhereIn('lead_status_id', $convertedStatusIds);
              });
        });
    }

    public function scopeLost($query)
    {
        $lostStatusIds = LeadStatus::whereRaw('LOWER(name) in (?, ?, ?)', ['lost', 'not interested', 'cancelled'])->pluck('id')->toArray();
        if (empty($lostStatusIds)) {
            $lostStatusIds = [6, 13];
        }

        return $query->where(function ($q) use ($lostStatusIds) {
            $q->whereIn('lead_status', ['lost', 'not interested', 'cancelled'])
              ->orWhereIn('lead_status', $lostStatusIds)
              ->orWhereIn('lead_status_id', $lostStatusIds)
              ->orWhereHas('products', function ($pq) use ($lostStatusIds) {
                  $pq->whereRaw('LOWER(product_status) in (?, ?, ?)', ['lost', 'not interested', 'cancelled'])
                     ->orWhereIn('lead_status_id', $lostStatusIds);
              });
        });
    }

    // ── Accessors ─────────────────────────────────────────────────

    public function getStatusColorAttribute(): array
    {
        // Prefer relationship name, fall back to legacy string column
        $statusName = $this->relationLoaded('leadStatus')
            ? ($this->leadStatus?->name ?? $this->lead_status)
            : ($this->lead_status);

        $statusKey = str((string) $statusName)->lower()->replace(' ', '_')->value();

        return self::STATUS_COLORS[$statusKey] ?? ['bg' => '#f5f4f6', 'text' => '#7c7c7c', 'border' => '#e1dee3'];
    }

    public function getPriorityColorAttribute(): array
    {
        return self::PRIORITY_COLORS[$this->priority] ?? ['bg' => '#f5f4f6', 'text' => '#7c7c7c', 'border' => '#e1dee3'];
    }



    public function getPriorityLabelAttribute(): string
    {
        return self::PRIORITIES[$this->priority] ?? ucfirst($this->priority);
    }

    public function getSourceLabelAttribute(): string
    {
        // Use relation if loaded, otherwise fall back to sourceOptions map or raw string
        if ($this->relationLoaded('leadSource') && $this->leadSource) {
            return $this->leadSource->name;
        }

        if ($this->lead_source_id) {
            return static::sourceOptions()[$this->lead_source_id]
                ?? $this->lead_source
                ?? (string) $this->lead_source_id;
        }

        return $this->lead_source ?? '';
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->relationLoaded('leadStatus') && $this->leadStatus) {
            return $this->leadStatus->name;
        }

        if ($this->lead_status_id) {
            return static::statusOptions()[$this->lead_status_id]
                ?? $this->lead_status
                ?? (string) $this->lead_status_id;
        }

        return $this->lead_status ?? '';
    }

    public function getConvertedDealValueAttribute(): float
    {
        $convertedStatusIds = LeadProduct::convertedStatusIds();
        return (float) $this->products
            ->filter(fn ($p) => $p->isConvertedProduct($convertedStatusIds))
            ->sum('total_price');
    }

    public function getFormattedDealValueAttribute(): string
    {
        $val = $this->converted_deal_value > 0 ? $this->converted_deal_value : (float) ($this->deal_value ?? 0);
        if ($val <= 0) return '—';
        return '₹' . number_format($val, 2);
    }

    // ── Auto-set created_by ───────────────────────────────────────

    protected static function booted(): void
    {
        static::addGlobalScope('branch', function (\Illuminate\Database\Eloquent\Builder $builder) {
            if (! auth()->hasUser()) {
                return;
            }

            $user = auth()->user();
            if ($user && $user->isBranchAdmin()) {
                $branchIds = $user->getMyBranchIds();
                if (!empty($branchIds)) {
                    $builder->whereIn($builder->getModel()->getTable() . '.branch_id', $branchIds);
                }
            }
        });

        static::creating(function (Lead $lead) {
            if (!$lead->created_by && auth()->check()) {
                $lead->created_by = auth()->id();
            }

            if (!$lead->company_id && auth()->check()) {
                $lead->company_id = auth()->user()?->company_id;
            }

            if (!$lead->pre_sale_executive_id && auth()->check() && auth()->user()?->hasPreSalesLikeRole()) {
                $lead->pre_sale_executive_id = auth()->id();
            }

            if (!$lead->lead_date) {
                $lead->lead_date = now()->toDateString();
            }
        });
    }

    public function callUpdates()
    {
        return $this->hasMany(\App\Models\LeadCallUpdate::class)->latest('called_at');
    }

    public function reminders()
    {
        return $this->hasMany(\App\Models\LeadReminder::class)->orderBy('remind_at');
    }

    public function products()
    {
        return $this->hasMany(\App\Models\LeadProduct::class)->withoutGlobalScope('company');
    }

    public function quotations()
    {
        return $this->hasMany(\App\Models\Quotation::class)->latest();
    }

    public function customerMasters()
    {
        return $this->hasMany(\App\Models\CustomerMaster::class, 'lead_id');
    }

    public function invoices(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Invoice::class, 'lead_id')->latest('invoice_date')->latest('id');
    }

    public function getInvoicesAttribute()
    {
        if ($this->relationLoaded('invoices')) {
            return $this->getRelation('invoices');
        }

        $customerIds = \App\Models\CustomerMaster::where('lead_id', $this->id)
            ->when(!empty($this->mobile_number), fn($q) => $q->orWhere('mobile_number', $this->mobile_number))
            ->when(!empty($this->company_name), fn($q) => $q->orWhere(function($sub) {
                $sub->whereNotNull('company_name')
                    ->whereRaw('LOWER(TRIM(company_name)) = ?', [strtolower(trim($this->company_name))]);
            }))
            ->pluck('id')
            ->unique()
            ->toArray();

        return \App\Models\Invoice::with(['customer', 'payments'])
            ->where(function ($q) use ($customerIds) {
                $q->where('lead_id', $this->id);
                if (! empty($customerIds)) {
                    $q->orWhereIn('customer_id', $customerIds);
                }
            })
            ->latest('invoice_date')
            ->latest('id')
            ->get();
    }

    public function customFieldValues()
    {
        return $this->hasMany(LeadFieldValue::class);
    }

    public function domainRecords()
    {
        return $this->hasMany(\App\Models\DomainRecord::class, 'lead_id')->latest();
    }

    public function hostingRecords()
    {
        return $this->hasMany(\App\Models\HostingRecord::class, 'lead_id')->latest();
    }

    /**
     * Find duplicate leads matching a given mobile number or normalized last 10 digits.
     */
    public static function findDuplicatesByMobile(?string $mobileNumber, ?int $excludeLeadId = null, ?int $companyId = null)
    {
        if (empty($mobileNumber)) {
            return collect();
        }

        $digits = preg_replace('/[^0-9]/', '', (string) $mobileNumber);
        $last10 = strlen($digits) >= 10 ? substr($digits, -10) : $digits;

        if (strlen($last10) < 7) {
            return collect();
        }

        return static::withoutGlobalScopes()
            ->when($excludeLeadId, fn ($q) => $q->where('id', '!=', $excludeLeadId))
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->where(function ($q) use ($mobileNumber, $last10) {
                $q->where('mobile_number', $mobileNumber)
                  ->orWhere('mobile_number', 'LIKE', "%{$last10}");
            })
            ->with(['assignedTo.employee', 'assignedTo.internJoiningForm', 'branch', 'leadStatus', 'leadSource'])
            ->latest('id')
            ->get();
    }

    /**
     * Get all duplicate leads for this lead instance.
     */
    public function duplicateLeads()
    {
        return static::findDuplicatesByMobile($this->mobile_number, $this->id, $this->company_id);
    }

    public function show(Lead $lead)
    {
        $lead->load([
            'branch',
            'assignedTo',
            'createdBy',
            'callUpdates.user',
            'reminders.user',
            'products',
            'quotations.items',
            'quotations.createdBy',
        ]);

        return view('leads.show', compact('lead'));
    }
}
