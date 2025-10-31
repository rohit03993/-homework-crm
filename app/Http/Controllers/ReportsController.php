<?php

namespace App\Http\Controllers;

use App\Models\Homework;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportsController extends Controller
{
    public function index(Request $request)
    {
        // Get date range from request or use defaults
        $startDate = $request->input('start_date', now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));

        // Get total statistics
        $stats = [
            'total_students' => User::where('role', 'student')->count(),
            'total_teachers' => User::where('role', 'teacher')->count(),
            'total_classes' => SchoolClass::count(),
            'total_homework' => Homework::whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])->count(),
            'total_views' => DB::table('homework_views')->distinct('homework_id', 'user_id')->count(),
        ];

        // Get homework per class with view statistics (filtered by date)
        $classStats = SchoolClass::with(['homework' => function($query) use ($startDate, $endDate) {
                $query->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            }, 'homework.views', 'students'])
            ->get()
            ->map(function ($class) {
                $homeworkCount = $class->homework->count();
                $totalStudents = $class->students->count();
                $totalViews = $class->homework->sum(function ($hw) {
                    return $hw->views->count();
                });
                
                return [
                    'class_name' => $class->name,
                    'total_students' => $totalStudents,
                    'homework_count' => $homeworkCount,
                    'total_views' => $totalViews,
                    'avg_views_per_homework' => $homeworkCount > 0 ? round($totalViews / $homeworkCount, 1) : 0,
                ];
            });

        // Get homework with most views (filtered by date)
        $topHomework = Homework::withCount('views')
            ->with('schoolClass')
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->orderBy('views_count', 'desc')
            ->take(10)
            ->get();

        // Get students who viewed the most homework
        $topStudents = DB::table('homework_views')
            ->join('users', 'homework_views.user_id', '=', 'users.id')
            ->join('homework', 'homework_views.homework_id', '=', 'homework.id')
            ->whereBetween('homework.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->select('users.id', 'users.name', 'users.email', 'users.roll_number', DB::raw('COUNT(DISTINCT homework_views.homework_id) as homework_viewed'))
            ->groupBy('users.id', 'users.name', 'users.email', 'users.roll_number')
            ->orderBy('homework_viewed', 'desc')
            ->take(10)
            ->get();

        return view('reports.index', compact('stats', 'classStats', 'topHomework', 'topStudents', 'startDate', 'endDate'));
    }
}
