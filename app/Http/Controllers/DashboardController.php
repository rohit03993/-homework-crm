<?php

namespace App\Http\Controllers;

use App\Models\Homework;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        switch ($user->role) {
            case 'admin':
                return $this->adminDashboard($user);
            case 'teacher':
                return $this->teacherDashboard($user);
            case 'student':
                return $this->studentDashboard($user);
            default:
                abort(403, 'Unauthorized');
        }
    }

    private function adminDashboard($user)
    {
        $stats = [
            'total_students' => User::where('role', 'student')->count(),
            'total_teachers' => User::where('role', 'teacher')->count(),
            'total_classes' => SchoolClass::count(),
            'total_homework' => Homework::count(),
        ];

        return view('admin.dashboard', compact('stats'));
    }

    private function teacherDashboard($user)
    {
        // Get all classes for teachers to upload homework
        $classes = SchoolClass::with('homework.teacher')->get();

        return view('teacher.dashboard', compact('classes'));
    }

    private function studentDashboard($user)
    {
        // Get classes this student is enrolled in
        $classes = $user->classes()->get();
        
        // Get date filter from request or use defaults
        $selectedDate = request('date_filter');
        
        // Get homework for all student's classes
        $classIds = $classes->pluck('id');
        $homeworkQuery = Homework::whereIn('class_id', $classIds)
            ->with('schoolClass', 'teacher');
        
        // Apply date filter if provided
        if ($selectedDate) {
            $homeworkQuery->whereDate('created_at', $selectedDate);
        }
        
        $allHomework = $homeworkQuery->latest()->get();
        
        // Separate assigned (unopened) and viewed homework
        $viewedHomeworkIds = $user->homeworkViews()->pluck('homework_id')->toArray();
        
        $assignedHomework = $allHomework->filter(function($hw) use ($viewedHomeworkIds) {
            return !in_array($hw->id, $viewedHomeworkIds);
        })->take(10);
        
        $viewedHomework = $allHomework->filter(function($hw) use ($viewedHomeworkIds) {
            return in_array($hw->id, $viewedHomeworkIds);
        })->take(10);
        
        // Get unread notifications
        $unreadCount = $user->notifications()->where('is_read', false)->count();
        
        return view('student.dashboard', compact('classes', 'assignedHomework', 'viewedHomework', 'unreadCount', 'selectedDate'));
    }
}
