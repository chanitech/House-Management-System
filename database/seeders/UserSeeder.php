<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        
            // Create an Admin
            User::create([
                'name' => 'Admin User',
                'email' => 'admin@example.com',
                'password' => Hash::make('password'),
                'role' => 'admin'
            ]);
    
            // Create a Teacher
            User::create([
                'name' => 'Teacher John',
                'email' => 'teacher@example.com',
                'password' => Hash::make('password'),
                'role' => 'teacher'
            ]);
    
            // Create 10 Students
            for ($i = 1; $i <= 10; $i++) {
                User::create([
                    'name' => 'Student ' . $i,
                    'email' => 'student' . $i . '@example.com',
                    'password' => Hash::make('password'),
                    'role' => 'student',
                    'classroom_id' => rand(1, 6), // Assign random classroom
                    'house_id' => rand(1, 4) // Assign random house
                ]);
            }
    }
}
