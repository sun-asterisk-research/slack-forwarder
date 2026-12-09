<?php

namespace Tests\Unit\Commands;

use App\Models\MessageHistory;
use App\Models\PayloadHistory;
use App\Models\Webhook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClearPayloadDataTest extends TestCase
{
    use RefreshDatabase;

    private function payloadWithMessages($webhookId, $daysAgo, $messages = 2)
    {
        $payload = factory(PayloadHistory::class)->create([
            'webhook_id' => $webhookId,
            'created_at' => now()->subDays($daysAgo),
        ]);
        factory(MessageHistory::class, $messages)->create(['payload_history_id' => $payload->id]);

        return $payload;
    }

    public function test_deletes_old_payload_histories_with_their_messages_and_keeps_recent_ones()
    {
        $webhook = factory(Webhook::class)->create();
        $old = $this->payloadWithMessages($webhook->id, 100);
        $oldTrashed = $this->payloadWithMessages($webhook->id, 95);
        $oldTrashed->delete();
        $recent = $this->payloadWithMessages($webhook->id, 10);

        $this->artisan('cw:clear-payload-history-data', ['--batch' => 1])->assertExitCode(0);

        $this->assertEquals([$recent->id], PayloadHistory::withTrashed()->pluck('id')->all());
        $this->assertEquals(2, MessageHistory::withTrashed()->count());
        $this->assertEquals(0, MessageHistory::withTrashed()->whereIn('payload_history_id', [$old->id, $oldTrashed->id])->count());
    }

    public function test_days_option_moves_the_cutoff()
    {
        $webhook = factory(Webhook::class)->create();
        $this->payloadWithMessages($webhook->id, 40);
        $kept = $this->payloadWithMessages($webhook->id, 20);

        $this->artisan('cw:clear-payload-history-data', ['--days' => 30])->assertExitCode(0);

        $this->assertEquals([$kept->id], PayloadHistory::withTrashed()->pluck('id')->all());
    }

    public function test_webhook_ids_option_limits_deletion()
    {
        $target = factory(Webhook::class)->create();
        $other = factory(Webhook::class)->create();
        $this->payloadWithMessages($target->id, 100);
        $kept = $this->payloadWithMessages($other->id, 100);

        $this->artisan('cw:clear-payload-history-data', ['--webhookIds' => (string) $target->id])->assertExitCode(0);

        $this->assertEquals([$kept->id], PayloadHistory::withTrashed()->pluck('id')->all());
        $this->assertEquals(2, MessageHistory::withTrashed()->count());
    }

    public function test_rejects_invalid_days()
    {
        $this->artisan('cw:clear-payload-history-data', ['--days' => '0'])->assertExitCode(1);
        $this->artisan('cw:clear-payload-history-data', ['--days' => 'abc'])->assertExitCode(1);
    }

    public function test_webhook_ids_are_trimmed_and_blank_entries_ignored()
    {
        $first = factory(Webhook::class)->create();
        $second = factory(Webhook::class)->create();
        $other = factory(Webhook::class)->create();
        $this->payloadWithMessages($first->id, 100);
        $this->payloadWithMessages($second->id, 100);
        $kept = $this->payloadWithMessages($other->id, 100);

        $this->artisan('cw:clear-payload-history-data', ['--webhookIds' => " {$first->id} , ,{$second->id}, "])
            ->assertExitCode(0);

        $this->assertEquals([$kept->id], PayloadHistory::withTrashed()->pluck('id')->all());
    }

    /**
     * @dataProvider invalidWebhookIds
     */
    public function test_rejects_invalid_webhook_ids_and_deletes_nothing($webhookIds)
    {
        $webhook = factory(Webhook::class)->create();
        $this->payloadWithMessages($webhook->id, 100);

        $this->artisan('cw:clear-payload-history-data', ['--webhookIds' => $webhookIds])->assertExitCode(1);

        $this->assertEquals(1, PayloadHistory::withTrashed()->count());
        $this->assertEquals(2, MessageHistory::withTrashed()->count());
    }

    public function invalidWebhookIds()
    {
        return [
            'zero' => ['0'],
            'not a number' => ['abc'],
            'one bad entry' => ['1,x'],
            'negative' => ['-1'],
            'only separators' => [','],
            'blank' => [' '],
        ];
    }
}
