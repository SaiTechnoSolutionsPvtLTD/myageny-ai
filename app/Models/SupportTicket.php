<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupportTicket extends Model
{
    use HasFactory, BelongsToCompany;

    protected $fillable = [
        'company_id',
        'account_support_category_id',
        'account_support_subcategory_id',
        'production_initiation_id',
        'subject',
        'message',
        'attachment_path',
        'attachments',
        'created_by',
        'to_user_id',
        'status',
        'remark',
        'payment_amount',
        'resolution_attachment_path',
    ];

    protected $casts = [
        'attachments'    => 'array',
        'payment_amount' => 'decimal:2',
    ];

    protected $appends = [
        'attachment_url',
        'resolution_attachment_url',
    ];

    /**
     * Get the support category.
     */
    public function category()
    {
        return $this->belongsTo(AccountSupportCategory::class, 'account_support_category_id');
    }

    /**
     * Get the support subcategory.
     */
    public function subcategory()
    {
        return $this->belongsTo(AccountSupportSubcategory::class, 'account_support_subcategory_id');
    }

    /**
     * Get the associated project (production initiation) if this is a project ticket.
     */
    public function project()
    {
        return $this->belongsTo(ProductionInitiation::class, 'production_initiation_id');
    }

    /**
     * Get the user who created the support ticket.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user to whom the ticket is assigned.
     */
    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    /**
     * Get the full public URL for the ticket attachment.
     */
    public function getAttachmentUrlAttribute(): ?string
    {
        if (!$this->attachment_path) {
            return null;
        }

        if (str_starts_with($this->attachment_path, 'http://') || str_starts_with($this->attachment_path, 'https://')) {
            return $this->attachment_path;
        }

        if (str_starts_with($this->attachment_path, 'uploads/')) {
            return asset($this->attachment_path);
        }

        return asset('storage/' . $this->attachment_path);
    }

    /**
     * Get the full public URL for the resolution/payment attachment.
     */
    public function getResolutionAttachmentUrlAttribute(): ?string
    {
        if (!$this->resolution_attachment_path) {
            return null;
        }

        if (str_starts_with($this->resolution_attachment_path, 'http://') || str_starts_with($this->resolution_attachment_path, 'https://')) {
            return $this->resolution_attachment_path;
        }

        if (str_starts_with($this->resolution_attachment_path, 'uploads/')) {
            return asset($this->resolution_attachment_path);
        }

        return asset('storage/' . $this->resolution_attachment_path);
    }
}
