<?php

namespace Tests\Feature;

use App\Http\Requests\TaskRequest;
use App\Models\Task;
use App\Models\User;
use App\Repositories\Task\EloquentTaskRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

/**
 * @group database
 */
class TaskRepositoryUpdateObserversTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(int $n): User
    {
        return User::query()->create([
            'name' => 'U'.$n,
            'surname' => 'T',
            'middle_name' => null,
            'username' => 'tou_'.$n.'_'.uniqid(),
            'email' => "tou{$n}_".uniqid().'@test.local',
            'password' => bcrypt('password'),
        ]);
    }

    /** @test */
    public function update_without_observers_key_preserves_observers_and_user_id(): void
    {
        $creator = $this->makeUser(1);
        $responsible = $this->makeUser(2);
        $observer = $this->makeUser(3);

        $task = Task::query()->create([
            'title' => 'Task',
            'user_id' => $creator->id,
            'responsible_id' => $responsible->id,
            'status' => 'created',
            'priority' => 'low',
        ]);
        $task->responsibles()->sync([$responsible->id]);
        $task->observers()->sync([$observer->id]);

        $payload = [
            'title' => 'Task updated',
            'status' => 'created',
            'priority' => 'low',
            'responsible_ids' => [$responsible->id],
            'responsible_id' => $responsible->id,
            'description' => null,
            'departments' => [],
            'task_labels' => [],
            'subtasks' => [],
            'needs_review' => false,
            'result' => null,
            'user_id' => $responsible->id,
        ];

        $request = Mockery::mock(TaskRequest::class);
        $request->shouldReceive('validated')->andReturn($payload);

        app(EloquentTaskRepository::class)->update($task, $request);

        $task->refresh();
        $this->assertTrue($task->observers->contains('id', $observer->id));
        $this->assertSame($creator->id, $task->user_id);
    }

    /** @test */
    public function update_with_empty_observers_key_clears_observers(): void
    {
        $creator = $this->makeUser(4);
        $responsible = $this->makeUser(5);
        $observer = $this->makeUser(6);

        $task = Task::query()->create([
            'title' => 'Task B',
            'user_id' => $creator->id,
            'responsible_id' => $responsible->id,
            'status' => 'created',
            'priority' => 'low',
        ]);
        $task->responsibles()->sync([$responsible->id]);
        $task->observers()->sync([$observer->id]);

        $payload = [
            'title' => 'Task B',
            'status' => 'created',
            'priority' => 'low',
            'responsible_ids' => [$responsible->id],
            'responsible_id' => $responsible->id,
            'description' => null,
            'departments' => [],
            'task_labels' => [],
            'subtasks' => [],
            'needs_review' => false,
            'result' => null,
            'observers' => [],
        ];

        $request = Mockery::mock(TaskRequest::class);
        $request->shouldReceive('validated')->andReturn($payload);

        app(EloquentTaskRepository::class)->update($task, $request);

        $task->refresh();
        $this->assertCount(0, $task->observers);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
