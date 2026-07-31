<?php

namespace App\Models;

use App\Enums\DonationChannel;
use App\Enums\DonationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Donation extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'channel' => DonationChannel::class,
            'status' => DonationStatus::class,
            'paid_at' => 'datetime',
            'payload' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function pledge(): BelongsTo
    {
        return $this->belongsTo(DonationPledge::class, 'donation_pledge_id');
    }
}
