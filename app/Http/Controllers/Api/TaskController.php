<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TaskController extends Controller
{
    /**
     * Display a listing of the user's tasks.
     */
    public function index(Request $request)
    {
        try {
            $tasks = $request->user()->tasks()
                ->orderByRaw("CASE WHEN priority = 'high' THEN 1 WHEN priority = 'medium' THEN 2 WHEN priority = 'low' THEN 3 END")
                ->orderBy('due_date', 'asc')
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json($tasks);
        } catch (\Exception $e) {
            Log::error('Error fetching tasks: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to fetch tasks'], 500);
        }
    }

    /**
     * Store a newly created task.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'description' => 'nullable|string',
                'due_date' => 'nullable|date|after_or_equal:today',
                'priority' => 'nullable|in:low,medium,high',
                'is_completed' => 'boolean',
            ]);

            // Set default priority if not provided
            if (!isset($validated['priority'])) {
                $validated['priority'] = 'medium';
            }

            $task = $request->user()->tasks()->create($validated);

            return response()->json($task, 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Error creating task: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to create task'], 500);
        }
    }

    /**
     * Display the specified task.
     */
    public function show(Task $task)
    {
        try {
            // Check if user owns the task
            if ($task->user_id !== auth()->id()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            return response()->json($task);
        } catch (\Exception $e) {
            Log::error('Error showing task: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to fetch task'], 500);
        }
    }

    /**
     * Update the specified task.
     */
    public function update(Request $request, Task $task)
    {
        try {
            // Check if user owns the task
            if ($task->user_id !== auth()->id()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            $validated = $request->validate([
                'title' => 'sometimes|string|max:255',
                'description' => 'nullable|string',
                'due_date' => 'nullable|date|after_or_equal:today',
                'priority' => 'nullable|in:low,medium,high',
                'is_completed' => 'boolean',
            ]);

            $task->update($validated);

            return response()->json($task);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Error updating task: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to update task'], 500);
        }
    }

    /**
     * Remove the specified task.
     */
    public function destroy(Task $task)
    {
        try {
            // Check if user owns the task
            if ($task->user_id !== auth()->id()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            $task->delete();

            return response()->json(null, 204);
        } catch (\Exception $e) {
            Log::error('Error deleting task: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to delete task'], 500);
        }
    }

    /**
     * Get tasks by priority.
     */
    public function getByPriority(Request $request, $priority)
    {
        try {
            $validPriorities = ['low', 'medium', 'high'];

            if (!in_array($priority, $validPriorities)) {
                return response()->json(['error' => 'Invalid priority'], 400);
            }

            $tasks = $request->user()->tasks()
                ->where('priority', $priority)
                ->orderBy('due_date', 'asc')
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json($tasks);
        } catch (\Exception $e) {
            Log::error('Error fetching tasks by priority: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to fetch tasks'], 500);
        }
    }

    /**
     * Get overdue tasks.
     */
    public function getOverdue(Request $request)
    {
        try {
            $today = date('Y-m-d');

            $tasks = $request->user()->tasks()
                ->where('due_date', '<', $today)
                ->where('is_completed', false)
                ->orderBy('due_date', 'asc')
                ->get();

            return response()->json($tasks);
        } catch (\Exception $e) {
            Log::error('Error fetching overdue tasks: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to fetch overdue tasks'], 500);
        }
    }

    /**
     * Get tasks due today.
     */
    public function getDueToday(Request $request)
    {
        try {
            $today = date('Y-m-d');

            $tasks = $request->user()->tasks()
                ->where('due_date', $today)
                ->where('is_completed', false)
                ->orderBy('priority', 'desc')
                ->get();

            return response()->json($tasks);
        } catch (\Exception $e) {
            Log::error('Error fetching today\'s tasks: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to fetch today\'s tasks'], 500);
        }
    }

    /**
     * Toggle task completion status.
     */
    public function toggleComplete(Task $task)
    {
        try {
            // Check if user owns the task
            if ($task->user_id !== auth()->id()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            $task->is_completed = !$task->is_completed;
            $task->save();

            return response()->json($task);
        } catch (\Exception $e) {
            Log::error('Error toggling task completion: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to update task status'], 500);
        }
    }

    /**
     * Bulk delete completed tasks.
     */
    public function deleteCompleted(Request $request)
    {
        try {
            $deleted = $request->user()->tasks()
                ->where('is_completed', true)
                ->delete();

            return response()->json(['message' => "Deleted {$deleted} completed tasks"]);
        } catch (\Exception $e) {
            Log::error('Error deleting completed tasks: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to delete completed tasks'], 500);
        }
    }
}
