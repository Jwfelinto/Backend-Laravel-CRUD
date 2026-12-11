<?php

namespace Tests\Feature\Console;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    #[Test]
    public function expired_api_tokens_are_pruned_daily(): void
    {
        $event = collect($this->app->make(Schedule::class)->events())
            ->first(fn (Event $event) => str_contains($event->command, 'sanctum:prune-expired'));

        $this->assertNotNull($event, 'sanctum:prune-expired is not scheduled.');
        $this->assertStringContainsString('--hours=24', $event->command);
        $this->assertSame('0 0 * * *', $event->expression);
    }
}
