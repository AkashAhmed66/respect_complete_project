<?php

namespace App\Imports;

use App\Models\BackgroundTask;
use App\Models\Department;
use App\Models\Factory;
use App\Models\Role;
use App\Models\User;
use App\Support\Tasks\TaskException;
use App\Support\Tasks\TaskProgress;
use App\Support\Tasks\Worker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Creates the employees of one factory from the sample spreadsheet (name, email, gender, phone, designation,
 * company_id, department). All or nothing: every row is checked first, and only a file without a single problem is
 * saved. Built for big files: the sheet is read once, rows are checked and saved in batches, and duplicates and
 * existing accounts are found with a few queries per batch, never one per row.
 */
class EmployeeImporter
{
    /** @var array<int, string> */
    public const GENDERS = ['male', 'female', 'other'];

    private const FIELDS = ['name', 'email', 'gender', 'phone', 'designation', 'company_id', 'department'];

    private const REQUIRED_COLUMNS = ['name', 'email', 'phone'];

    public function run(BackgroundTask $task, TaskProgress $progress): void
    {
        $factory = Factory::query()->findOrFail($task->payload['factory_id']);
        $max = (int) config('tasks.import.max_rows');

        $progress->stage('Reading the file', 4);
        $sheet = new SheetRows;
        Worker::quietly(fn () => Excel::import($sheet, $task->payload['input'], config('tasks.disk')));

        $headings = array_keys($sheet->rows[0] ?? []);
        $missing = $sheet->rows === [] ? [] : array_values(array_diff(self::REQUIRED_COLUMNS, $headings));
        if ($missing) {
            throw new TaskException('Invalid file format: missing column(s) '.implode(', ', $missing).'. Please use the sample file.');
        }

        // Spreadsheet row number => tidied row. The first data row is row 2 (row 1 holds the headings).
        $records = [];
        foreach ($sheet->rows as $index => $row) {
            $row = $this->tidy($row);
            if (array_filter($row, fn ($value) => $value !== null) !== []) {
                $records[$index + 2] = $row;
            }
        }
        unset($sheet);

        if ($records === []) {
            throw new TaskException('The file has no employee rows. Add one row per employee below the headings.');
        }
        if (count($records) > $max) {
            throw new TaskException('The file has '.number_format(count($records)).' rows; at most '.number_format($max).' can be imported at once. Split it into smaller files.');
        }

        $problems = $this->check($records, $factory, $progress);
        if ($problems !== []) {
            $this->reject($task, $records, $problems);

            return;
        }

        $result = DB::transaction(fn () => $this->save($records, $factory, $progress));

        $progress->settle();
        $count = $result['imported'];
        $message = $count.' '.Str::plural('employee', $count).' imported. Their password is '.User::DEFAULT_PASSWORD.'.';
        if ($result['departments']) {
            $message .= ' New '.Str::plural('department', count($result['departments'])).' added: '.implode(', ', $result['departments']).'.';
        }
        $task->complete($result + ['message' => $message], null, $count.' '.Str::plural('employee', $count).' imported');
    }

    /**
     * Spreadsheet cells arrive as numbers, padded text or mixed case; tidy them before they are checked so the rules
     * (and the saved data) see the value the admin meant.
     *
     * @param  array<string|int, mixed>  $row
     * @return array<string|int, mixed>
     */
    private function tidy(array $row): array
    {
        $row = $row + array_fill_keys(self::FIELDS, null);

        foreach ($row as $key => $value) {
            if (is_int($value) || is_float($value)) {
                $value = is_float($value) && floor($value) === $value ? (string) (int) $value : (string) $value;
            }
            if (is_string($value)) {
                $value = trim(preg_replace('/\s+/u', ' ', $value));
            }
            $row[$key] = $value === '' ? null : $value;
        }

        if (isset($row['email'])) {
            $row['email'] = mb_strtolower($row['email']);
        }
        if (isset($row['phone'])) {
            $row['phone'] = preg_replace('/[\s\-().]/', '', $row['phone']);
        }
        if (isset($row['gender'])) {
            $row['gender'] = mb_strtolower($row['gender']);
        }

        return $row;
    }

    /**
     * Every problem in the file, by spreadsheet row, so the person can fix them all in one go.
     *
     * @param  array<int, array<string, mixed>>  $records
     * @return array<int, array<int, string>> row number => messages
     */
    private function check(array $records, Factory $factory, TaskProgress $progress): array
    {
        $progress->rows('Checking rows', count($records), 10, 45);

        // `distinct`: what appears more than once in the file (every row that shares it is told).
        $repeated = [];
        foreach (['email', 'phone', 'company_id'] as $field) {
            $counts = [];
            foreach ($records as $row) {
                if ($row[$field] !== null) {
                    $key = mb_strtolower((string) $row[$field]);
                    $counts[$key] = ($counts[$key] ?? 0) + 1;
                }
            }
            $repeated[$field] = array_filter($counts, fn ($count) => $count > 1);
        }

        $problems = [];
        foreach (array_chunk($records, (int) config('tasks.import.batch'), true) as $batch) {
            $byField = $this->ruleMessages($batch);
            $taken = $this->alreadyInTheSystem($batch, $factory);

            foreach ($batch as $number => $row) {
                $messages = [];
                foreach (self::FIELDS as $field) {
                    array_push($messages, ...($byField[$number][$field] ?? []));
                    if (in_array($field, ['email', 'phone', 'company_id'], true) && $row[$field] !== null) {
                        $key = mb_strtolower((string) $row[$field]);
                        if (isset($repeated[$field][$key])) {
                            $messages[] = self::MESSAGES["{$field}.distinct"];
                        }
                        if (isset($taken[$field][$key])) {
                            $messages[] = self::MESSAGES["{$field}.unique"];
                        }
                    }
                }
                if ($messages) {
                    $problems[$number] = $messages;
                }
            }
            $progress->tick(count($batch));
        }

        return $problems;
    }

    /**
     * The rules every row must satisfy on its own.
     *
     * @param  array<int, array<string, mixed>>  $batch
     * @return array<int, array<string, array<int, string>>> row number => field => messages
     */
    private function ruleMessages(array $batch): array
    {
        $validator = Validator::make($batch, [
            '*.name' => ['required', 'string', 'max:255'],
            '*.email' => ['required', 'email', 'max:255'],
            '*.phone' => ['required', 'string', 'regex:/^\+?[0-9]{6,15}$/'],
            '*.gender' => ['nullable', 'string', Rule::in(self::GENDERS)],
            '*.designation' => ['nullable', 'string', 'max:100'],
            '*.company_id' => ['nullable', 'string', 'max:100'],
            '*.department' => ['nullable', 'string', 'max:100'],
        ], collect(self::MESSAGES)
            ->reject(fn ($text, $key) => str_ends_with($key, '.distinct') || str_ends_with($key, '.unique'))
            ->mapWithKeys(fn ($text, $key) => ['*.'.$key => $text])->all(), ['*.company_id' => 'company ID']);

        $found = [];
        foreach ($validator->errors()->messages() as $attribute => $messages) {
            [$row, $field] = explode('.', $attribute, 2);
            $found[(int) $row][$field] = $messages;
        }

        return $found;
    }

    /**
     * Which of this batch's emails, phones and company ids belong to someone already: three queries for the batch.
     *
     * @param  array<int, array<string, mixed>>  $batch
     * @return array<string, array<string, true>> field => lower-cased value => true
     */
    private function alreadyInTheSystem(array $batch, Factory $factory): array
    {
        $values = fn (string $field) => collect($batch)->pluck($field)->filter()->unique()->values()->all();
        $lower = fn ($found) => $found->mapWithKeys(fn ($value) => [mb_strtolower((string) $value) => true])->all();

        return [
            'email' => $lower(User::query()->whereIn('email', $values('email'))->pluck('email')),
            'phone' => $lower(User::query()->whereIn('phone', $values('phone'))->pluck('phone')),
            'company_id' => $lower(User::query()->where('factory_id', $factory->id)->whereIn('companyId', $values('company_id'))->pluck('companyId')),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $records
     * @param  array<int, array<int, string>>  $problems
     */
    private function reject(BackgroundTask $task, array $records, array $problems): void
    {
        ksort($problems);
        $shown = [];
        foreach (array_slice($problems, 0, (int) config('tasks.import.max_reported_errors'), true) as $number => $messages) {
            $shown[] = [
                'row' => $number,
                'data' => collect($records[$number])
                    ->map(fn ($value, $key) => $key.': '.($value === null || $value === '' ? '—' : $value))
                    ->implode(' | '),
                'errors' => $messages,
            ];
        }

        $task->fail(
            'Import failed. No rows were imported. Please fix the following and upload again:',
            ['errors' => $shown, 'error_total' => count($problems)],
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $records
     * @return array{imported: int, departments: array<int, string>}
     */
    private function save(array $records, Factory $factory, TaskProgress $progress): array
    {
        $progress->rows('Saving employees', count($records), 45, 97);

        // Hashing is deliberately slow; every imported employee gets the same default password.
        $password = Hash::make(User::DEFAULT_PASSWORD);
        $departments = Department::query()->where('factoryId', $factory->id)->orderBy('id')->pluck('name')
            ->mapWithKeys(fn (string $name) => [mb_strtolower(trim($name)) => $name])->all();
        $created = [];
        $now = now();

        foreach (array_chunk($records, (int) config('tasks.import.batch')) as $batch) {
            $rows = [];
            foreach ($batch as $row) {
                $rows[] = [
                    'name' => $row['name'],
                    'email' => $row['email'],
                    'gender' => $row['gender'],
                    'phone' => $row['phone'],
                    'designation' => $row['designation'],
                    'companyId' => $row['company_id'],
                    'department' => $this->department($row['department'], $factory, $departments, $created),
                    'roleId' => Role::EMPLOYEE,
                    'password' => $password,
                    'factory_id' => $factory->id,
                    'factory_name' => $factory->name,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('users')->insert($rows);
            $progress->tick(count($rows));
        }

        return ['imported' => count($records), 'departments' => $created];
    }

    /**
     * The factory's own spelling of a department (matched ignoring case and spaces). A department the factory does
     * not have yet is created, once, for the rest of the import.
     *
     * @param  array<string, string>  $departments
     * @param  array<int, string>  $created
     */
    private function department(?string $name, Factory $factory, array &$departments, array &$created): ?string
    {
        if ($name === null) {
            return null;
        }

        $key = mb_strtolower($name);
        if (! isset($departments[$key])) {
            $department = new Department;
            $department->name = $name;
            $department->factoryId = $factory->id;
            $department->save();

            $departments[$key] = $name;
            $created[] = $name;
        }

        return $departments[$key];
    }

    /** The wording of every rule (kept from the original importer, so people see the same sentences). */
    private const MESSAGES = [
        'name.required' => 'The name is required.',
        'name.max' => 'The name can have at most 255 characters.',
        'email.required' => 'The email address is required.',
        'email.email' => 'The email address is not a valid email.',
        'email.max' => 'The email address can have at most 255 characters.',
        'email.distinct' => 'This email address is duplicated within the uploaded file.',
        'email.unique' => 'This email address already exists in the system.',
        'phone.required' => 'The phone number is required.',
        'phone.regex' => 'The phone number must be 6 to 15 digits (an optional leading + is allowed).',
        'phone.distinct' => 'This phone number is duplicated within the uploaded file.',
        'phone.unique' => 'This phone number already exists in the system.',
        'gender.in' => 'The gender must be Male, Female or Other.',
        'designation.max' => 'The designation can have at most 100 characters.',
        'company_id.max' => 'The company ID can have at most 100 characters.',
        'company_id.distinct' => 'This company ID is duplicated within the uploaded file.',
        'company_id.unique' => 'This company ID is already used by another person in this factory.',
        'department.max' => 'The department can have at most 100 characters.',
    ];
}
