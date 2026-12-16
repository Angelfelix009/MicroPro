<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class DocumentSetting extends Model
{
    use LogsActivity;

    protected $fillable = [
        'business_profile_id',
        'invoice_prefix',
        'next_invoice_number',
        'receipt_prefix',
        'next_receipt_number',
        'default_tax_rate',
        'invoice_template',
    ];

    protected $casts = [
        'next_invoice_number' => 'integer',
        'next_receipt_number' => 'integer',
        'default_tax_rate' => 'decimal:2',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }

    public function businessProfile(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class);
    }
}