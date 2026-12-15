<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaceUpdateRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'employee_id',
        'user_id',
        'company_id',
        'reason',
        'status',
        'requested_at',
        'reviewed_by',
        'reviewed_at',
        'remarks',
        'consumed_at',
    ];

    protected $casts = [
        'employee_id'  => 'integer',
        'user_id'      => 'integer',
        'company_id'   => 'integer',
        'reviewed_by'  => 'integer',
        'requested_at' => 'datetime',
        'reviewed_at'  => 'datetime',
        'consumed_at'  => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmployeeOnboarding::class, 'employee_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isConsumed(): bool
    {
        return $this->consumed_at !== null;
    }
}
