<?php

namespace App\Models;

use App\Enums\DonationChannel;
use App\Enums\DonationPledgeStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DonationPledge extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'channel' => DonationChannel::class,
            'status' => DonationPledgeStatus::class,
            'next_reminder_at' => 'date',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class, 'donation_pledge_id');
    }
}
