<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Task extends Model
{
    use HasFactory;

    protected $table = 'tasks';

    protected $fillable = [
        'title',
        'description',
        'due_date',
        'priority',
        'is_completed',
        'user_id'
    ];

    protected $casts = [
        'is_completed' => 'boolean',
        'due_date' => 'date',
    ];

    // Accessor to format due date nicely
    public function getFormattedDueDateAttribute()
    {
        if (!$this->due_date) {
            return 'No due date';
        }

        $dueDate = Carbon::parse($this->due_date);
        $today = Carbon::today();

        if ($dueDate->isToday()) {
            return 'Today';
        } elseif ($dueDate->isTomorrow()) {
            return 'Tomorrow';
        } elseif ($dueDate->isPast()) {
            return 'Overdue - ' . $dueDate->format('M d, Y');
        } else {
            return $dueDate->format('M d, Y');
        }
    }

    // Get priority color for styling
    public function getPriorityColorAttribute()
    {
        return match($this->priority) {
            'high' => 'red',
            'medium' => 'yellow',
            'low' => 'green',
            default => 'gray',
        };
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
