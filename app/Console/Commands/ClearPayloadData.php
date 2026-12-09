<?php

namespace App\Console\Commands;

use App\Models\MessageHistory;
use App\Models\PayloadHistory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ClearPayloadData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cw:clear-payload-history-data
        {--days=90 : Delete payload histories older than this many days}
        {--webhookIds= : Only these webhooks. Example: 1,2,3}
        {--batch=1000 : Payload histories deleted per transaction}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Permanently delete payload histories older than --days, with their message histories.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $days = $this->positiveIntegerOption('days');
        $batch = $this->positiveIntegerOption('batch');
        if ($days === null || $batch === null) {
            return 1;
        }

        $webhookIdsOpt = $this->option('webhookIds');
        $webhookIds = $webhookIdsOpt ? explode(',', $webhookIdsOpt) : [];

        $cutoff = now()->subDays($days);
        $this->info("Deleting payload histories created before {$cutoff->toDateTimeString()}");

        [$payloads, $messages] = $this->clearPayloadData($cutoff, $webhookIds, $batch);

        $this->info("Deleted {$payloads} payload histories and {$messages} message histories.");

        return 0;
    }

    /**
     * Delete old payload histories batch by batch, each batch with its message histories
     * in one short transaction. Soft-deleted rows are included. There is no foreign key
     * between the tables, so message histories are deleted explicitly.
     *
     * @param \Carbon\Carbon $cutoff
     * @param array $webhookIds
     * @param int $batch
     * @return array [payload histories deleted, message histories deleted]
     */
    protected function clearPayloadData($cutoff, $webhookIds, $batch)
    {
        $payloads = 0;
        $messages = 0;

        do {
            $ids = PayloadHistory::withTrashed()
                ->where('created_at', '<', $cutoff)
                ->when(!empty($webhookIds), function ($q) use ($webhookIds) {
                    $q->whereIn('webhook_id', $webhookIds);
                })
                ->orderBy('id')
                ->limit($batch)
                ->pluck('id')
                ->all();

            if (empty($ids)) {
                break;
            }

            DB::transaction(function () use ($ids, &$payloads, &$messages) {
                $messages += MessageHistory::withTrashed()->whereIn('payload_history_id', $ids)->forceDelete();
                $payloads += PayloadHistory::withTrashed()->whereIn('id', $ids)->forceDelete();
            });
        } while (count($ids) === $batch);

        return [$payloads, $messages];
    }

    /**
     * @param string $name
     * @return int|null null after reporting an invalid value
     */
    protected function positiveIntegerOption($name)
    {
        $value = $this->option($name);
        if (!ctype_digit((string) $value) || (int) $value < 1) {
            $this->error("--{$name} must be a positive integer, got '{$value}'.");

            return null;
        }

        return (int) $value;
    }
}
