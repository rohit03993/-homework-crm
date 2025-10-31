<?php

namespace App\Http\Controllers;

use App\Models\Homework;
use App\Models\SchoolClass;
use App\Models\User;
use App\Models\Notification;
use App\Notifications\NewHomeworkNotification;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class HomeworkController extends Controller
{
    public function create()
    {
        $classes = SchoolClass::all();
        
        return view('homework.create', compact('classes'));
    }

    public function store(Request $request)
    {
        $rules = [
            'class_id' => 'required|exists:classes,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ];

        $validated = $request->validate($rules);

        // Auto-detect homework type based on file upload
        $homeworkType = 'text'; // Default
        if ($request->hasFile('file')) {
            $mimeType = $request->file('file')->getMimeType();
            if ($mimeType === 'application/pdf') {
                $homeworkType = 'pdf';
            } elseif (str_starts_with($mimeType, 'image/')) {
                $homeworkType = 'image';
            }
        }

        $homework = new Homework();
        $homework->class_id = $validated['class_id'];
        $homework->teacher_id = Auth::id();
        $homework->title = $validated['title'];
        $homework->description = $validated['description'];
        $homework->type = $homeworkType;

        // Handle file uploads if provided
        if ($request->hasFile('file')) {
            $path = $request->file('file')->store('homework', 'public');
            $homework->file_path = $path;
        }

        $homework->save();

        // Send notifications to all students in the class
        $class = SchoolClass::with('students')->find($validated['class_id']);
        $students = $class->students;
        
        $notificationCount = 0;
        $whatsappCount = 0;
        
        if ($students->count() > 0) {
            $whatsappService = new WhatsAppService();
            $homeworkLink = route('homework.show', $homework->id);
            
            foreach ($students as $student) {
                // Create in-app notification
                Notification::create([
                    'user_id' => $student->id,
                    'homework_id' => $homework->id,
                    'title' => 'New Homework: ' . $homework->title,
                    'message' => 'A new homework has been uploaded in ' . $homework->schoolClass->name,
                    'is_read' => false,
                ]);
                $notificationCount++;
                
                // Send WhatsApp notification only if send_whatsapp is checked
                if ($request->has('send_whatsapp') && $request->send_whatsapp) {
                    $phoneNumbers = $student->phoneNumbers()->where('whatsapp_enabled', true)->get();
                    foreach ($phoneNumbers as $phoneNumber) {
                        $result = $whatsappService->sendHomeworkNotification(
                            $phoneNumber->phone_number,
                            $student->name,
                            $homework->title,
                            $homeworkLink
                        );
                        
                        if ($result['success']) {
                            $whatsappCount++;
                        }
                    }
                }
            }
        }

        $message = 'Homework uploaded successfully!';
        if ($notificationCount > 0) {
            $message .= ' ' . $notificationCount . ' in-app notifications sent.';
            if ($whatsappCount > 0) {
                $message .= ' ' . $whatsappCount . ' WhatsApp messages sent.';
            }
        } else {
            $message .= ' No students enrolled in this class yet.';
        }

        return redirect()->route('dashboard')->with('success', $message);
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role === 'admin') {
            // Admin can see all homework
            $homeworkQuery = Homework::with(['schoolClass.students', 'teacher', 'views']);
        } elseif ($user->role === 'teacher') {
            // Teachers can see their own homework
            $homeworkQuery = Homework::where('teacher_id', $user->id)
                ->with(['schoolClass.students', 'views']);
        } else {
            // Students can see homework for their classes
            $homeworkQuery = Homework::whereIn('class_id', $user->classes->pluck('id'))
                ->with(['schoolClass.students', 'teacher', 'views']);
        }
        
        // Apply class filter if provided
        if ($request->has('class_id') && $request->class_id) {
            $homeworkQuery->where('class_id', $request->class_id);
        }
        
        $homework = $homeworkQuery->latest()->paginate(10)->withQueryString();

        return view('homework.index', compact('homework'));
    }

    public function show(Homework $homework)
    {
        $homework->load('schoolClass', 'teacher');
        
        // Mark as viewed if student
        if (Auth::user()->role === 'student') {
            $homework->views()->firstOrCreate([
                'user_id' => Auth::id(),
            ], [
                'viewed_at' => now(),
            ]);

            // Mark notification as read
            Auth::user()->notifications()
                ->where('homework_id', $homework->id)
                ->update(['is_read' => true]);
        }

        return view('homework.show', compact('homework'));
    }

    public function studentStats(Homework $homework)
    {
        // Only teacher who created it or admin can view stats
        if (Auth::user()->role !== 'admin' && $homework->teacher_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $homework->load(['schoolClass.students', 'teacher', 'views']);
        
        // Get all students in the class
        $students = $homework->schoolClass->students;
        
        // Get viewed student IDs
        $viewedStudentIds = $homework->views->pluck('user_id')->toArray();
        
        // Separate viewed and not viewed students
        $viewedStudents = $students->filter(function($student) use ($viewedStudentIds) {
            return in_array($student->id, $viewedStudentIds);
        });
        
        $notViewedStudents = $students->filter(function($student) use ($viewedStudentIds) {
            return !in_array($student->id, $viewedStudentIds);
        });
        
        return view('homework.stats', compact('homework', 'viewedStudents', 'notViewedStudents'));
    }

    public function edit(Homework $homework)
    {
        // Only teacher who created it or admin can edit
        if (Auth::user()->role !== 'admin' && $homework->teacher_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $classes = SchoolClass::all();
        
        return view('homework.edit', compact('homework', 'classes'));
    }

    public function update(Request $request, Homework $homework)
    {
        // Only teacher who created it or admin can update
        if (Auth::user()->role !== 'admin' && $homework->teacher_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $rules = [
            'class_id' => 'required|exists:classes,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ];

        $validated = $request->validate($rules);

        // Auto-detect homework type based on file upload
        $homeworkType = 'text'; // Default
        if ($request->hasFile('file')) {
            $mimeType = $request->file('file')->getMimeType();
            if ($mimeType === 'application/pdf') {
                $homeworkType = 'pdf';
            } elseif (str_starts_with($mimeType, 'image/')) {
                $homeworkType = 'image';
            }
        } else {
            // Keep existing type if no new file uploaded
            $homeworkType = $homework->type;
        }

        // Handle file uploads (only if new file is uploaded)
        if ($request->hasFile('file')) {
            // Delete old file if exists
            if ($homework->file_path) {
                Storage::disk('public')->delete($homework->file_path);
            }
            $path = $request->file('file')->store('homework', 'public');
            $homework->file_path = $path;
        } elseif ($homeworkType === 'text' && $homework->file_path) {
            // If no file and changing to text, delete the old file
            Storage::disk('public')->delete($homework->file_path);
            $homework->file_path = null;
        }

        $homework->class_id = $validated['class_id'];
        $homework->title = $validated['title'];
        $homework->description = $validated['description'];
        $homework->type = $homeworkType;

        $homework->save();

        return redirect()->route('dashboard')->with('success', 'Homework updated successfully!');
    }

    public function destroy(Homework $homework)
    {
        // Only teacher who created it or admin can delete
        if (Auth::user()->role !== 'admin' && $homework->teacher_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        // Delete file if exists
        if ($homework->file_path) {
            Storage::disk('public')->delete($homework->file_path);
        }

        $homework->delete();

        return redirect()->route('dashboard')->with('success', 'Homework deleted successfully!');
    }

    public function download(Homework $homework)
    {
        if (!$homework->file_path) {
            abort(404, 'File not found');
        }

        return Storage::disk('public')->download($homework->file_path);
    }
}
