<?php

namespace App\Models\Registry;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** Меморандум / соглашение / договор с партнёром. «Истёк» — автоматически по дате valid_until. */
class PartnerDocument extends Model
{
    protected $table = 'registry_partner_documents';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $hidden = ['scan_path'];

    protected $casts = [
        'subject'     => 'array',
        'signed_at'   => 'date',
        'valid_until' => 'date',
        'reminded_at' => 'date',
        'terminated'  => 'boolean',
        'scan_public' => 'boolean',
    ];

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    public function status(): string
    {
        if ($this->terminated) return 'terminated';
        if ($this->valid_until && $this->valid_until->lt(Carbon::today())) return 'expired';
        return 'active';
    }
}
