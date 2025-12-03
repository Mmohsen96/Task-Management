<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\TaskCreateRequest;
use App\Http\Requests\TaskUpdateRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Models\TaskDependecies;
use Illuminate\Http\Request;

class TaskController extends Controller
{

    public function index(Request $request)
    {

        $query = Task::query()->with(['assignedBy', 'assignedTo', 'dependencies.dependsOn']);

        if ($request->user()->role === 'user') {
            $query->where('assigned_user_id', $request->user()->id);
        } elseif ($request->assigned_user_id) {
            $query->where('assigned_user_id', $request->assigned_user_id);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->due_from && $request->due_to) {
            $query->whereBetween('due_date', [$request->due_from, $request->due_to]);
        }

        return TaskResource::collection($query->get());
    }

    public function create(TaskCreateRequest $request)
    {

        $task = $request->validated();
        $task['created_by'] = auth()->user()->id;
        $task['status'] = 'pending';

        $task = Task::query()->create($task);


        return new TaskResource($task);
    }
    public function show(Request $request, Task $task)
    {

        $this->authorize('view', $task);

        return new TaskResource($task);
    }

    public function update(TaskUpdateRequest $request, Task $task)
    {

        $task->update($request->validated());

        return new TaskResource($task);
    }


    public function assign(Request $request, Task $task)
    {

        $this->authorize('assign', Task::class);

        $request->validate([
            'assigned_user_id' => 'required|exists:users,id'
        ]);
        $task->assigned_user_id = $request->assigned_user_id;
        $task->save();

        return new TaskResource($task);
    }

    public function updateStatus(Request $request, Task $task)
    {

        $this->authorize('updateStatus', $task);

        $request->validate([
            'status' => 'required|in:pending,completed,canceled'
        ]);

        if ($request->status === 'completed') {

            $incomplete = $task->dependencies->filter(function ($d) {
                if ($d->dependsOn->status !== 'completed') {
                    return true;
                }
                return false;
            });

            if ($incomplete->isNotEmpty()) {
                return response()->json([
                    'message' => 'Task has dependencies incomplete!',
                    'dependencies' => $incomplete->pluck('depends_on_task_id')

                ], 422);
            }
        }

        $task->status = $request->status;
        $task->save();

        return new TaskResource($task);
    }

    public function addDependecies(Request $request, Task $task)
    {

        $this->authorize('update', Task::class);

        $request->validate([
            'dependecies' => 'required|array',
            'dependecies.*' => 'exists:tasks,id|different:' . $task->id,
        ]);

        $taskIds = $request->dependecies;

        foreach ($taskIds as $key => $dependsOnId) {

            if ($this->isLoopDependency($task->id, $dependsOnId)) {
                return response()->json([
                    'message' => "Loop dependency detected with task $dependsOnId"
                ], 422);
            }
        }

        foreach ($taskIds as $dependsOnId) {

            $task->dependencies()->updateOrCreate([
                'depends_on_task_id' => $dependsOnId
            ]);

            /* TaskDependecies::query()->updateOrCreate([
                'depends_on_task_id' => $dependsOnId
            ]); */
        }

        return response()->json([
            'message' => 'Dependencies created successfully',
            'dependencies' => $task->dependencies
        ]);
    }

    public function isLoopDependency($taskId, $dependsOnId, $visited = [])
    {

        if (in_array($dependsOnId, $visited)) {
            return false;
        }
        array_push($visited, $dependsOnId);


        $dependsOn = Task::query()->find($dependsOnId);

        foreach ($dependsOn->dependencies as $dependency) {

            if ($taskId == $dependency->depends_on_task_id) {
                return true;
            }

            if ($this->isLoopDependency($taskId, $dependency->depends_on_task_id, $visited)) {
                return true;
            }
        }

        return false;
    }
}
