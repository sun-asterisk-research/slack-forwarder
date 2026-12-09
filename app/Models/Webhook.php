<?php

namespace App\Models;

use App\Enums\WebhookStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\SearchesCaseInsensitively;

class Webhook extends Model
{
    use SoftDeletes;
    use SearchesCaseInsensitively;

    protected $fillable = [
        'user_id',
        'bot_id',
        'name',
        'token',
        'status',
        'description',
        'room_id',
        'room_name',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function bot()
    {
        return $this->belongsTo(Bot::class);
    }

    public function payloads()
    {
        return $this->hasMany(Payload::class);
    }

    public function mappings()
    {
        return $this->hasMany(Mapping::class);
    }

    public function payloadHistories()
    {
        return $this->hasMany(PayloadHistory::class);
    }

    public function scopeEnable($query)
    {
        return $query->where('status', WebhookStatus::ENABLED);
    }

    public function scopeDisable($query)
    {
        return $query->where('status', WebhookStatus::DISABLED);
    }

    public function scopeSearch($query, $searchParams, $perPage)
    {
        if ($searchParams['user']) {
            return $query
                ->matching('name', $searchParams['name'])
                ->statusIfGiven($searchParams['status'])
                ->where('webhooks.user_id', $searchParams['user'])
                ->paginate($perPage);
        } else {
            return $query
                ->matching('name', $searchParams['name'])
                ->statusIfGiven($searchParams['status'])
                ->paginate($perPage);
        }
    }

    public function scopeByUser($query, $userID)
    {
        return $query->where('user_id', $userID);
    }
}
