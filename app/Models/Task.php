<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @mixin \Illuminate\Database\Eloquent\Builder
 * @mixin \Illuminate\Database\Query\Builder
 * @mixin \Illuminate\Database\Eloquent\Relations\Relation
 */

/**
 * @extends \Illuminate\Database\Eloquent\Builder<Task>
 * @mixin IdeHelperTask
 */

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'assigned_user_id',
        'created_by',
        'due_date',
        'status'
    ];

    protected $casts = [
        'due_date' => 'date:Y-m-d',
    ];

    public function assignedTo(){
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

     public function assignedBy(){
        return $this->belongsTo(User::class, 'created_by');
    }

    public function dependencies(){
        return $this->hasMany(TaskDependecies::class,'task_id');
    }

    public function dependents(){

        return $this->hasMany( TaskDependecies::class,'depends_on_task_id');
    }
}
