<?php

namespace Tests\Support;

use App\Models\Factory;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Database fixtures for tests. The content tables are written by the admin dashboard in production, so the
 * API models are read-only; tests insert rows directly, exactly like the dashboard does.
 */
trait Fixtures
{
    protected function makeFactory(array $attributes = []): Factory
    {
        $id = DB::table('factorys')->insertGetId($attributes + [
            'name' => 'Test Factory',
            'location' => 'Dhaka',
            'number_of_workers' => 100,
            'time_zone' => 'Asia/Dhaka',
            'ticketAccess' => '1',
            'suspand' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Factory::findOrFail($id);
    }

    /** The real schema has a foreign key users.roleId -> roles.roleId, so the lookup rows must exist. */
    protected function ensureRoles(): void
    {
        foreach ([1 => 'Super Admin', 2 => 'Factory Admin', 3 => 'Employee', 4 => 'Visitor'] as $id => $name) {
            DB::table('roles')->insertOrIgnore(['roleId' => $id, 'roleName' => $name]);
        }
    }

    protected function makeUser(array $attributes = [], ?Factory $factory = null): User
    {
        $this->ensureRoles();
        $factory ??= $this->makeFactory();
        static $n = 0;
        $n++;

        $id = DB::table('users')->insertGetId($attributes + [
            'name' => "Worker {$n}",
            'email' => "worker{$n}@example.test",
            'phone' => sprintf('0170%07d', $n),
            'password' => Hash::make('Secret#123'),
            'roleId' => 3,
            'factory_id' => $factory->id,
            'factory_name' => $factory->name,
            'department' => 'Production',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::findOrFail($id);
    }

    /** A published notice/tip/training row. `$table` is notices|tips|trainings. */
    protected function makeContent(string $table, array $attributes = []): int
    {
        return DB::table($table)->insertGetId($attributes + [
            'title' => 'Title',
            'description' => 'Body',
            'date' => '2020-01-01 00:00:00',
            'imageUrl' => 'notice.jpg',
            'author' => 'HR',
            'factory_id' => 0,
            'departments' => null,
        ]);
    }

    /** A quiz with questions. Each question: ['text' => ..., 'options' => [...], 'answer' => 1-based]. */
    protected function makeSurvey(array $attributes = [], array $questions = []): int
    {
        $id = DB::table('surveys')->insertGetId($attributes + [
            'title' => 'Quiz',
            'date' => '2020-01-01 00:00:00',
            'endDate' => '2099-01-01 00:00:00',
            'imageUrl' => 'survey.jpg',
            'author' => 'HR',
            'factory_id' => 0,
            'departments' => null,
        ]);

        foreach ($questions as $q) {
            $opts = array_pad($q['options'] ?? ['Yes', 'No'], 4, null);
            DB::table('questions')->insert([
                'questions' => $q['text'] ?? 'Question?',
                'option1' => $opts[0], 'option2' => $opts[1], 'option3' => $opts[2], 'option4' => $opts[3],
                'surveyId' => $id,
                'answer' => $q['answer'] ?? 1,
            ]);
        }

        return $id;
    }

    /** A satisfaction survey with questions: each question ['text' => ..., 'options' => [up to 5]]. */
    protected function makeHappiness(array $attributes = [], array $questions = []): int
    {
        $id = DB::table('happiness')->insertGetId($attributes + [
            'title' => 'How do you feel?',
            'date' => '2020-01-01 00:00:00',
            'endDate' => '2099-01-01 00:00:00',
            'factory_id' => 0,
            'departments' => null,
        ]);

        foreach ($questions as $q) {
            $opts = array_pad($q['options'] ?? ['Great', 'Good', 'Okay', 'Poor', 'Bad'], 5, null);
            DB::table('happy_questions')->insert([
                'questions' => $q['text'] ?? 'Question?',
                'option1' => $opts[0], 'option2' => $opts[1], 'option3' => $opts[2], 'option4' => $opts[3], 'option5' => $opts[4],
                'happy_id' => $id,
            ]);
        }

        return $id;
    }

    protected function makeTicket(User $user, array $attributes = []): Ticket
    {
        $id = DB::table('tickets')->insertGetId($attributes + [
            'topic' => 'Food',
            'title' => 'Title',
            'details' => 'Details',
            'imageUrl' => 'ticket.jpg', // the column is NOT NULL; this is its default
            'factory_id' => $user->factory_id,
            'status' => 'open',
            'user_id' => $user->id,
            'anonymus' => 0,
            'ticket_number' => 'RES-000001',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Ticket::findOrFail($id);
    }

    protected function bearer(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }
}
