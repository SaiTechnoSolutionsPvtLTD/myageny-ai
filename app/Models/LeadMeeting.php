<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadMeeting extends Model
{
    use HasFactory, BelongsToCompany;

    public const STATUSES = [
        'scheduled'   => ['label' => 'Scheduled',   'bg' => '#eff6ff', 'text' => '#1d4ed8', 'border' => '#bfdbfe'],
        'in_progress' => ['label' => 'In Progress', 'bg' => '#fef3c7', 'text' => '#b45309', 'border' => '#fde68a'],
        'completed'   => ['label' => 'Completed',   'bg' => '#ecfdf5', 'text' => '#059669', 'border' => '#a7f3d0'],
        'no_show'     => ['label' => 'No Show',     'bg' => '#fef2f2', 'text' => '#dc2626', 'border' => '#fecaca'],
        'rescheduled' => ['label' => 'Rescheduled', 'bg' => '#faf5ff', 'text' => '#7c3aed', 'border' => '#e9d5ff'],
        'cancelled'   => ['label' => 'Cancelled',   'bg' => '#f1f5f9', 'text' => '#64748b', 'border' => '#cbd5e1'],
    ];

    protected $fillable = [
        'company_id',
        'lead_id',
        'provider',
        'created_by',
        'updated_by',
        'title',
        'room_name',
        'google_event_id',
        'organizer_email',
        'client_email',
        'meeting_url',
        'scheduled_at',
        'duration_minutes',
        'status',
        'agenda',
        'meeting_notes',
        'next_follow_up_at',
        'completed_at',
    ];

    protected $casts = [
        'scheduled_at'      => 'datetime',
        'completed_at'      => 'datetime',
        'next_follow_up_at' => 'date',
        'duration_minutes'  => 'integer',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getStatusMetaAttribute(): array
    {
        return self::STATUSES[$this->status] ?? self::STATUSES['scheduled'];
    }
}
