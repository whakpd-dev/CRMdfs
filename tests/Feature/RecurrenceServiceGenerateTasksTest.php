<?php

namespace Tests\Feature;

use App\Models\Schedule;
use App\Models\Subdivision;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkSchedule;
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

    private function makeUser(int $n, ?int $subdivisionId = null, ?string $position = null): User
    {
        return User::query()->create([
            'name' => 'U'.$n,
            'surname' => 'T',
            'middle_name' => null,
            'username' => 'ru_'.$n.'_'.uniqid(),
            'email' => "ru{$n}_".uniqid().'@test.local',
            'password' => bcrypt('password'),
            'subdivision_id' => $subdivisionId,
            'position' => $position,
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

        $template = Task::query()->create([
            'title' => '1C Template',
            'user_id' => $creator->id,
            'responsible_id' => null,
            'status' => 'created',
            'priority' => 'low',
            'is_template' => true,
            'responsible_position' => 'NonexistentPositionForTest',
            'responsible_subdivision_id' => null,
        ]);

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

    /** @test */
    public function from_1c_schedule_with_position_assigns_only_template_responsibles_on_schedule(): void
    {
        $sub = Subdivision::query()->create(['name' => 'Test KC', 'parent_id' => null, 'level' => 1, 'order' => 0]);

        $creator = $this->makeUser(100);
        $onScheduleAndSelected = $this->makeUser(101, $sub->id, 'Консультант КЦ');
        $onScheduleNotSelected = $this->makeUser(102, $sub->id, 'Консультант КЦ');

        $date = '2026-06-01';
        foreach ([$onScheduleAndSelected, $onScheduleNotSelected] as $u) {
            WorkSchedule::query()->create([
                'user_id' => $u->id,
                'date' => $date,
                'shift_type' => 'work',
                'subdivision_id' => $sub->id,
            ]);
        }

        $template = Task::query()->create([
            'title' => '1C consultants',
            'user_id' => $creator->id,
            'responsible_id' => $onScheduleAndSelected->id,
            'status' => 'created',
            'priority' => 'low',
            'is_template' => true,
            'responsible_position' => 'Консультант КЦ',
            'responsible_subdivision_id' => $sub->id,
        ]);
        $template->responsibles()->sync([$onScheduleAndSelected->id]);

        $schedule = Schedule::query()->create([
            'task_id' => $template->id,
            'cycle' => 1,
            'mode' => 'from_1c_schedule',
            'time' => '09:00',
            'timezone' => 'UTC',
        ]);
        $template->update(['schedule_id' => $schedule->id]);

        $occurrence = Carbon::parse("{$date} 09:00:00", 'UTC');

        $service = app(RecurrenceService::class);
        $created = $service->generateTasksFor($schedule, [$occurrence]);

        $this->assertSame(1, $created);

        $child = Task::query()->where('schedule_id', $schedule->id)->where('is_template', false)->first();
        $this->assertNotNull($child);
        $this->assertSame($onScheduleAndSelected->id, (int) $child->responsible_id);
        $this->assertTrue($child->responsibles->pluck('id')->contains($onScheduleAndSelected->id));
    }

    /** @test */
    public function from_1c_schedule_subdivision_only_assigns_each_template_responsible_on_schedule(): void
    {
        $sub = Subdivision::query()->create(['name' => 'KC2', 'parent_id' => null, 'level' => 1, 'order' => 0]);

        $creator = $this->makeUser(200);
        $a = $this->makeUser(201, $sub->id, 'Кассир КЦ');
        $b = $this->makeUser(202, $sub->id, 'Мерчандайзер КЦ');
        $notOnSchedule = $this->makeUser(203, $sub->id, 'Кассир КЦ');

        $date = '2026-06-02';
        foreach ([$a, $b] as $u) {
            WorkSchedule::query()->create([
                'user_id' => $u->id,
                'date' => $date,
                'shift_type' => 'work',
                'subdivision_id' => $sub->id,
            ]);
        }

        $template = Task::query()->create([
            'title' => '1C checklist',
            'user_id' => $creator->id,
            'responsible_id' => $a->id,
            'status' => 'created',
            'priority' => 'low',
            'is_template' => true,
            'responsible_position' => null,
            'responsible_subdivision_id' => $sub->id,
        ]);
        $template->responsibles()->sync([$a->id, $b->id, $notOnSchedule->id]);

        $schedule = Schedule::query()->create([
            'task_id' => $template->id,
            'cycle' => 1,
            'mode' => 'from_1c_schedule',
            'time' => '09:00',
            'timezone' => 'UTC',
        ]);
        $template->update(['schedule_id' => $schedule->id]);

        $occurrence = Carbon::parse("{$date} 09:00:00", 'UTC');

        $service = app(RecurrenceService::class);
        $created = $service->generateTasksFor($schedule, [$occurrence]);

        $this->assertSame(2, $created);

        $respIds = Task::query()->where('schedule_id', $schedule->id)->where('is_template', false)
            ->pluck('responsible_id')->sort()->values()->all();
        $this->assertSame([$a->id, $b->id], $respIds);
    }

    /**
     * Filter «подразделение по графику 1С» must use the shift row's subdivision (1C), not the user's CRM card.
     */
    /** @test */
    public function from_1c_schedule_position_filters_by_work_schedule_subdivision(): void
    {
        $lermontov = Subdivision::query()->create(['name' => 'DFS Lermontov', 'parent_id' => null, 'level' => 1, 'order' => 0]);
        $other = Subdivision::query()->create(['name' => 'DFS Other', 'parent_id' => null, 'level' => 1, 'order' => 0]);

        $creator = $this->makeUser(300);
        // Both users "приписаны" к Лермонтову в CRM, но по 1С один работает в другом филиале в этот день
        $atLermontovShift = $this->makeUser(301, $lermontov->id, 'Кассир DFS');
        $atOtherShift = $this->makeUser(302, $lermontov->id, 'Кассир DFS');

        $date = '2026-06-10';
        WorkSchedule::query()->create([
            'user_id' => $atLermontovShift->id,
            'date' => $date,
            'shift_type' => 'work',
            'subdivision_id' => $lermontov->id,
        ]);
        WorkSchedule::query()->create([
            'user_id' => $atOtherShift->id,
            'date' => $date,
            'shift_type' => 'work',
            'subdivision_id' => $other->id,
        ]);

        $template = Task::query()->create([
            'title' => 'Cashiers Lermontov only',
            'user_id' => $creator->id,
            'responsible_id' => $atLermontovShift->id,
            'status' => 'created',
            'priority' => 'low',
            'is_template' => true,
            'responsible_position' => 'Кассир DFS',
            'responsible_subdivision_id' => $lermontov->id,
        ]);
        $template->responsibles()->sync([$atLermontovShift->id, $atOtherShift->id]);

        $schedule = Schedule::query()->create([
            'task_id' => $template->id,
            'cycle' => 1,
            'mode' => 'from_1c_schedule',
            'time' => '09:00',
            'timezone' => 'UTC',
        ]);
        $template->update(['schedule_id' => $schedule->id]);

        $occurrence = Carbon::parse("{$date} 09:00:00", 'UTC');

        $service = app(RecurrenceService::class);
        $created = $service->generateTasksFor($schedule, [$occurrence]);

        $this->assertSame(1, $created);

        $child = Task::query()->where('schedule_id', $schedule->id)->where('is_template', false)->first();
        $this->assertNotNull($child);
        $this->assertSame($atLermontovShift->id, (int) $child->responsible_id);
    }

    /** @test */
    public function from_1c_schedule_with_selected_responsible_ignores_position_string_mismatch(): void
    {
        $creator = $this->makeUser(400);
        $manager = $this->makeUser(401, null, 'Управляющий'); // differs from template position label

        $date = '2026-06-12'; // Friday
        WorkSchedule::query()->create([
            'user_id' => $manager->id,
            'date' => $date,
            'shift_type' => 'work',
        ]);

        $template = Task::query()->create([
            'title' => 'Manager checklist',
            'user_id' => $creator->id,
            'responsible_id' => $manager->id,
            'status' => 'created',
            'priority' => 'low',
            'is_template' => true,
            'responsible_position' => 'Управляющий DFS',
            'responsible_subdivision_id' => null,
        ]);
        $template->responsibles()->sync([$manager->id]);

        $schedule = Schedule::query()->create([
            'task_id' => $template->id,
            'cycle' => 1,
            'mode' => 'from_1c_schedule',
            'time' => '09:00',
            'timezone' => 'UTC',
        ]);
        $template->update(['schedule_id' => $schedule->id]);

        $service = app(RecurrenceService::class);
        Carbon::setTestNow(Carbon::parse("{$date} 10:00:00", 'UTC'));

        $occurrences = $service->computeDueOccurrences($schedule);
        $this->assertNotEmpty($occurrences, 'Expected occurrence when selected user is on 1C schedule');

        $created = $service->generateTasksFor($schedule, $occurrences);
        $this->assertSame(1, $created);

        Carbon::setTestNow();
    }

    /** @test */
    public function generated_task_gets_unique_task_number_when_template_has_one(): void
    {
        $creator = $this->makeUser(50);
        $responsible = $this->makeUser(51);

        $template = Task::query()->create([
            'title' => 'Checklist template',
            'user_id' => $creator->id,
            'responsible_id' => $responsible->id,
            'status' => 'created',
            'priority' => 'low',
            'is_template' => true,
            'task_number' => 99999,
        ]);
        $template->responsibles()->sync([$responsible->id]);

        $schedule = Schedule::query()->create([
            'task_id' => $template->id,
            'cycle' => 1,
            'mode' => 'every_n_days',
            'time' => '09:00',
            'timezone' => 'UTC',
        ]);
        $template->update(['schedule_id' => $schedule->id]);

        $service = app(RecurrenceService::class);
        $created = $service->generateTasksFor($schedule, [
            Carbon::parse('2026-05-01 09:00:00', 'UTC'),
        ]);

        $this->assertSame(1, $created);

        $child = Task::query()->where('schedule_id', $schedule->id)
            ->where('is_template', false)
            ->first();

        $this->assertNotNull($child);
        $this->assertNotSame(99999, $child->task_number);
        $this->assertNotNull($child->task_number);
    }
}
