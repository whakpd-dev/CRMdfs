<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'parent_id',
        'order',
        'root',
        'leaf',
        'custom_uploader_enabled',
        'custom_uploader_label',
    ];

    public function scopeOrdered($q)
    {
        return $q->orderBy('order');
    }

    public function parent()
    {
        return $this->belongsTo(Department::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Department::class, 'parent_id');
    }

    public function scopeRoot($q)
    {
        return $q->where('root', true);
    }

    public function scopeLeaf($q)
    {
        return $q->where('leaf', true);
    }

    public function isLeaf()
    {
        return $this->leaf;
    }

    public function isRoot()
    {
        return $this->root;
    }

    public function getAncestorNamesAttribute()
    {
        $names = [];
        $department = $this;
        while ($department != null) {
            $names[] = $department->name;
            $department = $department->parent;
        }

        $names = array_reverse($names);

        return implode(" / ", $names);
    }


    public function getRootAncestorAttribute()
    {
        $department = $this;
        while ($department->parent != null) {
            $department = $department->parent;
        }

        return $department;
    }

    public function leaves()
    {
        if ($this->isLeaf()) {
            return collect([$this]);
        }

        $this->leaves = collect();

        foreach ($this->children as $sub) {
            $this->leaves = $this->leaves->merge($sub->leaves());
        }

        return $this->leaves;
    }

    public function leaveIds()
    {
        return $this->leaves()->pluck('id')->toArray();
    }

    public function users()
    {
        return $this->belongsToMany(User::class);
    }

    public function tasks()
    {
        return $this->belongsToMany(Task::class, 'task_department', 'department_id', 'task_id');
    }
}
