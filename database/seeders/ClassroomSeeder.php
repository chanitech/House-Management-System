<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Classroom;

class ClassroomSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $classes = ['Form 1A', 'Form 2B', 'Form 3C', 'Form 4D', 'Form 5E', 'Form 6F'];

        foreach ($classes as $class) {
            Classroom::create(['name' => $class]);
        }
    }
}
