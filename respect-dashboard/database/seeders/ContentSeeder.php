<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Notices, tips, training, one quiz and one happiness survey for factory 1.
 * `departments` is a comma separated list of the departments the content is published to.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $f = 1;
        $all = 'Production, Quality, HR'; // departments the content is published to

        DB::table('tipscategories')->insert([
            ['id' => 1, 'category' => 'Financial Literacy', 'logoUrl' => 'about.jpg', 'created_at' => $now],
            ['id' => 2, 'category' => 'Health And Well-Being', 'logoUrl' => 'about.jpg', 'created_at' => $now],
            ['id' => 3, 'category' => 'Work Place Safety', 'logoUrl' => 'about.jpg', 'created_at' => $now],
            ['id' => 4, 'category' => 'People Development', 'logoUrl' => 'about.jpg', 'created_at' => $now],
            ['id' => 5, 'category' => 'Others', 'logoUrl' => 'about.jpg', 'created_at' => $now],
        ]);

        DB::table('notices')->insert([
            ['title' => 'Welcome to Respect', 'description' => 'Use this app to read factory notices, learn safety tips, take quizzes and raise a grievance safely.', 'date' => $now->copy()->subDay(), 'imageUrl' => 'notice.jpg', 'author' => 'HR Department', 'factory_id' => $f, 'departments' => $all],
            ['title' => 'Holiday notice', 'description' => 'The factory will remain closed on the upcoming public holiday. Normal shifts resume the next working day.', 'date' => $now->copy()->subHours(3), 'imageUrl' => 'notice.jpg', 'author' => 'HR Department', 'factory_id' => $f, 'departments' => $all],
        ]);

        DB::table('tips')->insert([
            ['title' => 'Save a little every month', 'description' => 'Set aside a small fixed amount each payday. Even a small habit builds a safety net over time.', 'date' => $now->copy()->subDays(2), 'imageUrl' => 'tips.jpg', 'author' => 'CSR Team', 'categoryId' => 1, 'factory_id' => $f, 'departments' => $all, 'link' => null],
            ['title' => 'Lifting safely', 'description' => 'Bend your knees, keep your back straight and hold the load close to your body.', 'date' => $now->copy()->subDay(), 'imageUrl' => 'tips.jpg', 'author' => 'Safety Team', 'categoryId' => 3, 'factory_id' => $f, 'departments' => $all, 'link' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
        ]);

        DB::table('trainings')->insert([
            ['title' => 'Fire safety basics', 'description' => 'A short video on what to do when the fire alarm sounds and how to use the nearest exit.', 'imageUrl' => 'training.jpg', 'factory_id' => $f, 'date' => $now->copy()->subDays(3), 'author' => 'Safety Team', 'departments' => $all, 'link' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Quiz: `answer` is the 1-based index of the correct option.
        $surveyId = DB::table('surveys')->insertGetId([
            'title' => 'Workplace safety quiz', 'date' => $now->copy()->subDay(), 'imageUrl' => 'survey.jpg', 'author' => 'Safety Team',
            'factory_id' => $f, 'endDate' => $now->copy()->addYears(5), 'departments' => $all,
        ]);
        DB::table('questions')->insert([
            ['questions' => 'What should you do first when the fire alarm rings?', 'option1' => 'Keep working', 'option2' => 'Leave calmly by the nearest exit', 'option3' => 'Collect your belongings', 'option4' => 'Call a friend', 'surveyId' => $surveyId, 'answer' => 2],
            ['questions' => 'Which item protects your hearing?', 'option1' => 'Gloves', 'option2' => 'Safety shoes', 'option3' => 'Ear plugs', 'option4' => 'Mask', 'surveyId' => $surveyId, 'answer' => 3],
            ['questions' => 'A machine guard is missing. What do you do?', 'option1' => 'Report it to your supervisor', 'option2' => 'Use the machine carefully', 'option3' => 'Ignore it', 'option4' => null, 'surveyId' => $surveyId, 'answer' => 1],
        ]);

        // Happiness survey: no right answer, five-point scale.
        $happyId = DB::table('happiness')->insertGetId([
            'factory_id' => $f, 'title' => 'How do you feel at work?', 'date' => $now->copy()->subDay(), 'endDate' => $now->copy()->addYears(5),
            'departments' => $all, 'imageUrl' => 'happinesss.jpg', 'category' => null,
        ]);
        $scale = ['option1' => 'Very satisfied', 'option2' => 'Satisfied', 'option3' => 'Neutral', 'option4' => 'Dissatisfied', 'option5' => 'Very dissatisfied'];
        DB::table('happy_questions')->insert([
            ['questions' => 'How satisfied are you with your working hours?', 'happy_id' => $happyId, 'created_at' => $now, 'updated_at' => $now] + $scale,
            ['questions' => 'How safe do you feel in your workplace?', 'happy_id' => $happyId, 'created_at' => $now, 'updated_at' => $now] + $scale,
        ]);
    }
}
