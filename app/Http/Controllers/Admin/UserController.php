<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with(['phoneNumbers'])->withCount(['classes', 'notifications']);
        
        // Filter by role if provided
        if ($request->has('role') && $request->role !== '') {
            $query->where('role', $request->role);
        }
        
        $users = $query->latest()->paginate(20)->withQueryString();
        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        $classes = \App\Models\SchoolClass::all();
        return view('admin.users.create', compact('classes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:admin,teacher,student',
            'roll_number' => 'nullable|string|max:50',
            'phone_numbers' => 'nullable|array|max:5',
            'phone_numbers.*' => 'nullable|string|regex:/^[6-9]\d{9}$/',
            'class_ids' => 'nullable|array',
            'class_ids.*' => 'exists:classes,id',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'password' => Hash::make($validated['password']),
            'password_plain' => $validated['password'], // Store plaintext password for admin viewing
            'role' => $validated['role'],
            'roll_number' => $validated['roll_number'] ?? null,
        ]);

        // Add phone numbers if provided
        if ($request->has('phone_numbers') && !empty($validated['phone_numbers'])) {
            foreach ($validated['phone_numbers'] as $phoneNumber) {
                if (!empty($phoneNumber)) {
                    \App\Models\PhoneNumber::create([
                        'user_id' => $user->id,
                        'phone_number' => '+91' . $phoneNumber,
                        'whatsapp_enabled' => true, // All numbers get WhatsApp by default
                    ]);
                }
            }
        }

        // Assign to classes if student
        if ($validated['role'] === 'student' && $request->has('class_ids')) {
            foreach ($request->class_ids as $classId) {
                \App\Models\ClassStudent::create([
                    'class_id' => $classId,
                    'student_id' => $user->id,
                ]);
            }
        }

        return redirect()->route('admin.users.index')->with('success', 'User created successfully!');
    }

    public function edit(User $user)
    {
        $user->load(['phoneNumbers', 'classes']);
        $classes = \App\Models\SchoolClass::all();
        return view('admin.users.edit', compact('user', 'classes'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:8|confirmed',
            'role' => 'required|in:admin,teacher,student',
            'roll_number' => 'nullable|string|max:50',
            'phone_numbers' => 'nullable|array|max:5',
            'phone_numbers.*' => 'nullable|string|regex:/^[6-9]\d{9}$/',
            'class_ids' => 'nullable|array',
            'class_ids.*' => 'exists:classes,id',
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'] ?? null;
        $user->role = $validated['role'];
        $user->roll_number = $validated['roll_number'] ?? null;
        
        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
            $user->password_plain = $validated['password']; // Store plaintext password for admin viewing
        }
        
        $user->save();

        // Delete all existing phone numbers and recreate
        $user->phoneNumbers()->delete();
        
        // Add phone numbers if provided
        if ($request->has('phone_numbers') && !empty($validated['phone_numbers'])) {
            foreach ($validated['phone_numbers'] as $phoneNumber) {
                if (!empty($phoneNumber)) {
                    \App\Models\PhoneNumber::create([
                        'user_id' => $user->id,
                        'phone_number' => '+91' . $phoneNumber,
                        'whatsapp_enabled' => true, // All numbers get WhatsApp by default
                    ]);
                }
            }
        }

        // Update class assignments for students
        if ($validated['role'] === 'student' && $request->has('class_ids')) {
            $user->classes()->sync($request->class_ids);
        } elseif ($validated['role'] === 'student' && !$request->has('class_ids')) {
            // If no classes selected, remove all class assignments
            $user->classes()->sync([]);
        }

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully!');
    }

    public function destroy(User $user)
    {
        // Prevent deleting yourself
        if ($user->id === auth()->id()) {
            return redirect()->back()->with('error', 'You cannot delete your own account!');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully!');
    }

    public function downloadTemplate()
    {
        $classes = \App\Models\SchoolClass::all();
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="students_bulk_upload_template.csv"',
        ];

        $callback = function() use ($classes) {
            $file = fopen('php://output', 'w');
            
            // Write BOM for Excel UTF-8 support
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Headers
            $headers = ['name', 'roll_number', 'phone_number_1', 'phone_number_2', 'phone_number_3', 'phone_number_4', 'phone_number_5'];
            foreach ($classes as $class) {
                $headers[] = $class->name;
            }
            fputcsv($file, $headers);
            
            // Sample row
            $sampleRow = ['John Doe', '12345', '9876543210', '', '', '', ''];
            foreach ($classes as $class) {
                $sampleRow[] = 'YES';
            }
            fputcsv($file, $sampleRow);
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function showBulkUpload()
    {
        return view('admin.users.bulk-upload');
    }

    public function processBulkUpload(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|mimes:csv,txt|max:10240',
        ]);

        $file = $request->file('csv_file');
        $classes = \App\Models\SchoolClass::all();
        
        // Get class names for validation
        $classNames = $classes->pluck('name')->toArray();
        
        // Read CSV file
        $lines = file($file->getRealPath(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        // Remove BOM if present
        if (!empty($lines[0]) && substr($lines[0], 0, 3) === "\xEF\xBB\xBF") {
            $lines[0] = substr($lines[0], 3);
        }
        
        // Get headers (first line)
        $headers = str_getcsv(array_shift($lines));
        
        // Extract class columns from headers
        $classColumns = [];
        foreach ($headers as $index => $header) {
            if (in_array(trim($header), $classNames)) {
                $classColumns[trim($header)] = $index;
            }
        }
        
        $successCount = 0;
        $errors = [];
        
        foreach ($lines as $lineNumber => $line) {
            $row = str_getcsv($line);
            
            if (count($row) < 2) {
                $errors[] = "Row " . ($lineNumber + 2) . ": Insufficient data";
                continue;
            }
            
            // Parse student data
            $name = isset($row[0]) ? trim($row[0]) : '';
            $rollNumber = isset($row[1]) ? trim($row[1]) : '';
            
            // Parse phone numbers
            $phoneNumbers = [];
            for ($i = 1; $i <= 5; $i++) {
                $phoneIndex = 1 + $i; // phone_number_1 starts at index 2
                if (isset($row[$phoneIndex]) && !empty(trim($row[$phoneIndex]))) {
                    $phoneNumbers[] = trim($row[$phoneIndex]);
                }
            }
            
            // Validate required fields
            if (empty($name)) {
                $errors[] = "Row " . ($lineNumber + 2) . ": Name is required";
                continue;
            }
            
            // Validate phone numbers
            foreach ($phoneNumbers as $phoneNumber) {
                if (!preg_match('/^[6-9]\d{9}$/', $phoneNumber)) {
                    $errors[] = "Row " . ($lineNumber + 2) . ": Invalid phone number format: $phoneNumber";
                    continue 2;
                }
            }
            
            try {
                // Create user
                $user = User::create([
                    'name' => $name,
                    'email' => null,
                    'password' => Hash::make('123456789'),
                    'password_plain' => '123456789',
                    'role' => 'student',
                    'roll_number' => $rollNumber ?: null,
                ]);
                
                // Add phone numbers
                foreach ($phoneNumbers as $phoneNumber) {
                    \App\Models\PhoneNumber::create([
                        'user_id' => $user->id,
                        'phone_number' => '+91' . $phoneNumber,
                        'whatsapp_enabled' => true,
                    ]);
                }
                
                // Assign to classes
                $classIds = [];
                foreach ($classColumns as $className => $columnIndex) {
                    if (isset($row[$columnIndex])) {
                        $value = strtoupper(trim($row[$columnIndex]));
                        if ($value === 'YES' || $value === 'Y') {
                            $class = $classes->firstWhere('name', $className);
                            if ($class) {
                                $classIds[] = $class->id;
                            }
                        }
                    }
                }
                
                if (!empty($classIds)) {
                    $user->classes()->attach($classIds);
                }
                
                $successCount++;
                
            } catch (\Exception $e) {
                $errors[] = "Row " . ($lineNumber + 2) . ": " . $e->getMessage();
            }
        }
        
        // Prepare response message
        $message = "Bulk upload completed! Successfully imported $successCount student(s).";
        if (!empty($errors)) {
            $message .= " " . count($errors) . " error(s) occurred.";
        }
        
        return redirect()->route('admin.users.index')
            ->with($errors ? 'warning' : 'success', $message)
            ->with('bulk_upload_errors', $errors);
    }
}
