<?php

namespace Database\Seeders;

use App\Models\ClassStudent;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Database\Seeder;

class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        // Create sample classes
        $class1 = SchoolClass::create([
            'name' => 'Class 11 JEE',
            'description' => 'JEE Preparation Class',
        ]);

        $class2 = SchoolClass::create([
            'name' => 'Class 12 Board',
            'description' => 'Board Exam Preparation',
        ]);

        // Get student
        $student = User::where('email', 'student@school.com')->first();
        
        // Assign student to classes
        if ($student) {
            ClassStudent::create([
                'class_id' => $class1->id,
                'student_id' => $student->id,
            ]);
        }
    }
}
