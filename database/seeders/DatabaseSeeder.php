<?php

namespace Database\Seeders;

use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@hiremind.ai'],
            [
                'name' => 'Platform Admin',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'company_name' => 'HIRE_MIIND AI',
                'email_verified_at' => now(),
            ]
        );

        $recruiter = User::updateOrCreate(
            ['email' => 'recruiter@techcorp.test'],
            [
                'name' => 'Sarah Khan',
                'password' => Hash::make('password'),
                'role' => 'recruiter',
                'company_name' => 'TechCorp Solutions',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'candidate@example.test'],
            [
                'name' => 'Ali Raza',
                'password' => Hash::make('password'),
                'role' => 'candidate',
                'company_name' => null,
                'email_verified_at' => now(),
            ]
        );

        Job::updateOrCreate(
            [
                'recruiter_id' => $recruiter->id,
                'title' => 'Senior Full-Stack Laravel & React Developer',
            ],
            [
                'description' => 'We are seeking an experienced Full-Stack Developer to architect and build scalable web applications using PHP, Laravel, MySQL, Bootstrap 5, and React. You will design RESTful APIs, optimize relational databases, mentor junior developers, and collaborate closely with product and AI engineering teams.',
                'required_skills' => [
                    'PHP',
                    'Laravel',
                    'MySQL',
                    'React',
                    'REST APIs',
                    'Bootstrap 5',
                    'Git',
                ],
                'min_experience_years' => 4,
                'min_match_score' => 75,
                'status' => 'open',
            ]
        );

        Job::updateOrCreate(
            [
                'recruiter_id' => $recruiter->id,
                'title' => 'Backend Software Engineer (PHP / Laravel & AI Integration)',
            ],
            [
                'description' => 'Join our backend team to build automated recruitment pipelines, asynchronous job queues, document parsing workflows, and LLM API integrations. Strong proficiency in Laravel, Eloquent ORM, database indexing, API security, and automated testing is required.',
                'required_skills' => [
                    'PHP',
                    'Laravel',
                    'MySQL',
                    'Queue Workers',
                    'API Integration',
                    'PHPUnit',
                    'Docker',
                ],
                'min_experience_years' => 2,
                'min_match_score' => 70,
                'status' => 'open',
            ]
        );
    }
}
