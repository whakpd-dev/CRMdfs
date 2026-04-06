<?php

namespace Tests\Feature;

use App\Models\Schedule;
use App\Models\Task;
use App\Models\User;
use App\Services\RecurrenceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * @group database
 */
class RecurrenceServiceGenerateTasksTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(int $n): User
    {
        return User::query()->create([
            'name' => 'U'.$n,
            'surname' => 'T',
            'middle_name' => null,
            'username' => 'ru_'.$n.'_'.uniqid(),
            'email' => "ru{$n}_".uniqid().'@test.local',
            'password' => bcrypt('password'),
        ]);
    }

    /** @test */
    public function generated_task_inherits_template_observers(): void
    {
        $creator = $this->makeUser(1);
        $responsible = $this->makeUser(2);
        $observer = $this->makeUser(3);

        $template = Task::query()->create([
            'title' => 'Template',
            'user_id' => $creator->id,
            'responsible_id' => $responsible->id,
            'status' => 'created',
            'priority' => 'low',
            'is_template' => true,
        ]);
        $template->responsibles()->sync([$responsible->id]);
        $template->observers()->sync([$observer->id]);

        $schedule = Schedule::query()->create([
            'task_id' => $template->id,
            'cycle' => 1,
            'mode' => 'every_n_days',
            'time' => '09:00',
            'timezone' => 'UTC',
        ]);
        $template->update(['schedule_id' => $schedule->id]);

        $occurrence = Carbon::parse('2026-05-01 09:00:00', 'UTC');

        $service = app(RecurrenceService::class);
        $created = $service->generateTasksFor($schedule, [$occurrence]);

        $this->assertSame(1, $created);

        $child = Task::query()->where('schedule_id', $schedule->id)
            ->where('is_template', false)
            ->first();

        $this->assertNotNull($child);
        $this->assertTrue($child->observers->contains('id', $observer->id));
    }

    /** @test */
    public function from_1c_schedule_logs_warning_when_no_responsible_users(): void
    {
        Log::spy();

        $creator = $this->makeUser(10);
        $responsible = $this->makeUser(11);

        $template = Task::query()->create([
            'title' => '1C Template',
            'user_id' => $creator->id,
            'responsible_id' => $responsible->id,
            'status' => 'created',
            'priority' => 'low',
            'is_template' => true,
            'responsible_position' => 'NonexistentPositionForTest',
            'responsible_subdivision_id' => null,
        ]);
        $template->responsibles()->sync([$responsible->id]);

        $schedule = Schedule::query()->create([
            'task_id' => $template->id,
            'cycle' => 1,
            'mode' => 'from_1c_schedule',
            'time' => '09:00',
            'timezone' => 'UTC',
        ]);
        $template->update(['schedule_id' => $schedule->id]);

        $occurrence = Carbon::parse('2026-05-10 09:00:00', 'UTC');

        $service = app(RecurrenceService::class);
        $created = $service->generateTasksFor($schedule, [$occurrence]);

        $this->assertSame(0, $created);

        Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context) use ($schedule, $template) {
            return str_contains($message, 'Scheduled task skipped (1C)')
                && ($context['schedule_id'] ?? null) === $schedule->id
                && ($context['task_id'] ?? null) === $template->id
                && ($context['responsible_position'] ?? null) === 'NonexistentPositionForTest';
        })->once();
    }
}
