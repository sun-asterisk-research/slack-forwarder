<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\CountsByDay;
use App\Models\Concerns\SearchesCaseInsensitively;

class MessageHistory extends Model
{
    use SoftDeletes;
    use CountsByDay;
    use SearchesCaseInsensitively;

    protected $fillable = [
        'payload_history_id',
        'message_content',
        'status',
        'log',
    ];

    public function payloadHistory()
    {
        return $this->belongsTo(PayloadHistory::class);
    }

    public function scopeDataChart($query, $statisticParams, $status)
    {
        $from = date('Y-m-d 00:00:00', strtotime($statisticParams['fromDate']));
        $to = date('Y-m-d 23:59:59', strtotime($statisticParams['toDate']));

        return $query
            ->where('status', $status)
            ->whereBetween('created_at', [$from, $to])
            ->countByDay('created_at');
    }

    public function scopeDataChartByUser($query, $statisticParams, $status, $userID)
    {
        $from = date('Y-m-d 00:00:00', strtotime($statisticParams['fromDate']));
        $to = date('Y-m-d 23:59:59', strtotime($statisticParams['toDate']));

        return $query
            ->join('payload_histories', 'message_histories.payload_history_id', '=', 'payload_histories.id')
            ->join('webhooks', 'payload_histories.webhook_id', '=', 'webhooks.id')
            ->where('webhooks.user_id', $userID)
            ->where('message_histories.status', $status)
            ->whereBetween('message_histories.created_at', [$from, $to])
            ->countByDay('message_histories.created_at');
    }
}
