<?php

namespace App\Repositories\Task;

use App\Http\Requests\TaskRequest;
use App\Models\Task;
use Illuminate\Http\Request;

interface TaskRepository
{
    public function list(Request $request);
    public function find($id);
    public function store(TaskRequest $request);
    public function createData();
    public function editData(Task $task);
    public function update(Task $task, TaskRequest $request);
    public function destroy($id);
    public function complete(Task $task);
    public function getTasks(Request $request);
    public function updateStatus($taskId, $status, $completionStatus = null);
    public function getCyclingTasks(Request $request, $user, string $scope = 'my');
    public function deleteSchedule($scheduleId, $user);
}
