<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'password_plain',
        'role',
        'roll_number',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Relationships
    public function classes()
    {
        return $this->belongsToMany(SchoolClass::class, 'class_students', 'student_id', 'class_id');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function homeworkViews()
    {
        return $this->hasMany(HomeworkView::class);
    }

    public function phoneNumbers()
    {
        return $this->hasMany(PhoneNumber::class);
    }

    // Get count of classes for student
    public function getClassesCountAttribute()
    {
        if ($this->role === 'student') {
            return $this->classes()->count();
        }
        return 0;
    }

    // Get unread notifications count
    public function getNotificationsCountAttribute()
    {
        return $this->notifications()->where('is_read', false)->count();
    }
}
