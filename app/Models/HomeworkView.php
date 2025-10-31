<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomeworkView extends Model
{
    protected $fillable = [
        'homework_id',
        'user_id',
        'viewed_at',
    ];

    protected function casts(): array
    {
        return [
            'viewed_at' => 'datetime',
        ];
    }

    // Relationships
    public function homework()
    {
        return $this->belongsTo(Homework::class, 'homework_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
