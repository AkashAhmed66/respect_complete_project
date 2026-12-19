<?php

namespace Tests\Feature;

use App\Models\BackgroundTask;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Support\BackgroundTaskHelpers;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/** Employee import (validation, departments, default password), the list filters and the download. */
class EmployeeImportExportTest extends TestCase
{
    use BackgroundTaskHelpers, DashboardFixtures, RefreshDatabase;

    private const HEADINGS = ['name', 'email', 'gender', 'phone', 'designation', 'company_id', 'department'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
        $this->useTaskDisk();
        $this->insertRow('departments', ['name' => 'Production', 'factoryId' => $this->factory->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->insertRow('departments', ['name' => 'Finishing', 'factoryId' => $this->otherFactory->id, 'created_at' => now(), 'updated_at' => now()]);
    }

    /** An .xlsx upload with the sample file's headings and these rows (ints as number cells, strings as text cells). */
    private function sheet(array $rows, array $headings = self::HEADINGS): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($headings, null, 'A1');
        foreach ($rows as $index => $row) {
            foreach (array_values($row) as $column => $value) {
                $cell = $sheet->getCell([$column + 1, $index + 2]);
                match (true) {
                    is_int($value) => $cell->setValueExplicit($value, DataType::TYPE_NUMERIC),
                    is_string($value) => $cell->setValueExplicit($value, DataType::TYPE_STRING),
                    default => $cell->setValue($value),
                };
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'employees').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, 'employees.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    /** Uploads the file: the request answers 202 at once, and the (sync) worker has already read it. */
    private function import(UploadedFile $file): BackgroundTask
    {
        return $this->startedTask($this->actingAs($this->factoryAdmin)->postJson('/export-employees', ['excel' => $file]));
    }

    private function departments(): array
    {
        return DB::table('departments')->where('factoryId', $this->factory->id)->orderBy('id')->pluck('name')->all();
    }

    public function test_a_valid_file_imports_everyone_with_the_default_password_and_their_departments(): void
    {
        $task = $this->import($this->sheet([
            ['Asha Akter', 'ASHA@Example.com ', 'Female', 1711111111, 'Operator', 'C-1', 'production'],
            ['Rafi Islam', 'rafi@example.com', 'male', '+8801722222222', 'Helper', 'C-2', 'Finishing'],
            ['Nila Das', 'nila@example.com', null, '017 3333-3333', null, null, ' finishing '],
            [null, null, null, null, null, null, null],
        ]));

        $this->assertSame(BackgroundTask::COMPLETED, $task->status);
        $this->assertSame(100, $task->progress);
        $message = $task->result['message'];
        $this->assertStringContainsString('3 employees imported', $message);
        $this->assertStringContainsString('123456', $message);
        $this->assertStringContainsString('Finishing', $message);

        $asha = User::query()->where('email', 'asha@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('123456', $asha->password));
        $this->assertSame(['Production', 'female', '1711111111', 'C-1', Role::EMPLOYEE, $this->factory->id],
            [$asha->department, $asha->gender, $asha->phone, $asha->companyId, (int) $asha->roleId, (int) $asha->factory_id]);
        $this->assertSame($this->factory->name, $asha->factory_name);

        $this->assertSame('+8801722222222', User::query()->where('email', 'rafi@example.com')->value('phone'));
        $this->assertSame('01733333333', User::query()->where('email', 'nila@example.com')->value('phone'));
        // Matched ignoring case; a department only another factory has is created here, once.
        $this->assertSame(['Production', 'Finishing'], $this->departments());
        $this->assertSame(['Finishing', 'Finishing'], User::query()->whereIn('email', ['rafi@example.com', 'nila@example.com'])->pluck('department')->all());
        // The uploaded file is not kept.
        $this->assertSame([], Storage::disk('tasks')->allFiles('tasks'));
    }

    public function test_every_problem_is_reported_and_nothing_is_imported(): void
    {
        $this->makeUser(Role::EMPLOYEE, ['email' => 'taken@example.com', 'phone' => '01799999999', 'companyId' => 'C-9', 'factory_id' => $this->factory->id]);

        $task = $this->import($this->sheet([
            ['Good Row', 'good@example.com', 'male', '01700000001', 'Operator', 'C-1', 'New Dept'],
            [null, 'not-an-email', 'unknown', 'abc', null, null, null],
            ['Copy', 'good@example.com', null, '01700000001', null, 'C-1', null],
            ['Taken', 'taken@example.com', null, '01799999999', null, 'C-9', null],
        ]));

        $this->assertSame(BackgroundTask::FAILED, $task->status);
        $this->assertStringContainsString('No rows were imported', $task->error);
        $this->assertSame(4, $task->result['error_total']);

        $byRow = collect($task->result['errors'])->keyBy('row')->map(fn ($row) => implode(' ', $row['errors']));
        $this->assertSame([2, 3, 4, 5], $byRow->keys()->all());
        $this->assertStringContainsString('The name is required.', $byRow[3]);
        $this->assertStringContainsString('not a valid email', $byRow[3]);
        $this->assertStringContainsString('Male, Female or Other', $byRow[3]);
        $this->assertStringContainsString('6 to 15 digits', $byRow[3]);
        $this->assertStringContainsString('email address is duplicated within the uploaded file', $byRow[4]);
        $this->assertStringContainsString('company ID is duplicated within the uploaded file', $byRow[4]);
        $this->assertStringContainsString('email address already exists', $byRow[5]);
        $this->assertStringContainsString('phone number already exists', $byRow[5]);
        $this->assertStringContainsString('company ID is already used', $byRow[5]);
        $this->assertStringContainsString('email: good@example.com', $task->result['errors'][0]['data']);

        $this->assertFalse(User::query()->where('email', 'good@example.com')->exists());
        $this->assertSame(['Production'], $this->departments());
    }

    public function test_a_company_id_used_in_another_factory_is_allowed(): void
    {
        $this->makeUser(Role::EMPLOYEE, ['companyId' => 'C-1', 'factory_id' => $this->otherFactory->id]);

        $task = $this->import($this->sheet([['Asha', 'asha@example.com', null, '01711111111', null, 'C-1', null]]));

        $this->assertSame(BackgroundTask::COMPLETED, $task->status);
    }

    public function test_a_file_without_rows_or_with_missing_columns_is_refused(): void
    {
        $empty = $this->import($this->sheet([]));
        $this->assertSame(BackgroundTask::FAILED, $empty->status);
        $this->assertStringContainsString('no employee rows', $empty->error);

        $missing = $this->import($this->sheet([['Asha', 'asha@example.com']], ['name', 'email']));
        $this->assertSame(BackgroundTask::FAILED, $missing->status);
        $this->assertStringContainsString('missing column(s) phone', $missing->error);
        $this->assertSame(0, User::query()->where('email', 'asha@example.com')->count());
    }

    public function test_a_wrong_file_type_is_refused_before_anything_is_queued(): void
    {
        $this->actingAs($this->factoryAdmin)
            ->postJson('/export-employees', ['excel' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
            ->assertStatus(422)->assertJsonPath('message', 'Invalid file type. Please upload an Excel (.xlsx, .xls) or CSV file.');
        $this->actingAs($this->factoryAdmin)->postJson('/export-employees', [])->assertStatus(422);

        $this->assertSame(0, BackgroundTask::query()->count());
    }

    public function test_a_big_file_is_checked_and_saved_in_batches(): void
    {
        config(['tasks.import.batch' => 100]);
        $rows = [];
        for ($i = 1; $i <= 450; $i++) {
            $rows[] = ["Worker $i", "w$i@bulk.test", $i % 2 ? 'male' : 'female', '017'.str_pad((string) $i, 8, '0', STR_PAD_LEFT), 'Operator', "ID-$i", 'Production'];
        }

        $task = $this->import($this->sheet($rows));

        $this->assertSame(BackgroundTask::COMPLETED, $task->status);
        $this->assertSame(450, $task->result['imported']);
        $this->assertSame(450, User::query()->where('email', 'like', '%@bulk.test')->count());
        $this->assertSame(450, $task->processed_rows);
    }

    public function test_a_file_over_the_row_limit_is_refused(): void
    {
        config(['tasks.import.max_rows' => 2]);

        $task = $this->import($this->sheet([
            ['A', 'a@example.com', null, '01711111111', null, null, null],
            ['B', 'b@example.com', null, '01722222222', null, null, null],
            ['C', 'c@example.com', null, '01733333333', null, null, null],
        ]));

        $this->assertSame(BackgroundTask::FAILED, $task->status);
        $this->assertStringContainsString('at most 2 can be imported at once', $task->error);
        $this->assertFalse(User::query()->where('email', 'a@example.com')->exists());
    }

    public function test_employees_listed_in_a_file_are_deleted_in_the_background(): void
    {
        $gone = $this->makeUser(Role::EMPLOYEE, ['email' => 'gone@example.com', 'factory_id' => $this->factory->id]);
        $other = $this->makeUser(Role::EMPLOYEE, ['email' => 'other@example.com', 'factory_id' => $this->otherFactory->id]);

        $response = $this->actingAs($this->factoryAdmin)->postJson('/delete-employees', [
            'excel' => $this->sheet([['x', 'gone@example.com'], ['y', 'other@example.com'], ['z', 'nobody@example.com']], ['name', 'email']),
        ]);
        $task = $this->startedTask($response);

        $this->assertSame(BackgroundTask::COMPLETED, $task->status);
        $this->assertSame(1, $task->result['deleted']);
        $this->assertFalse(User::query()->whereKey($gone->id)->exists());
        $this->assertTrue(User::query()->whereKey($other->id)->exists(), 'Another factory\'s people are never deleted.');
    }

    public function test_people_added_on_the_forms_get_the_default_password(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson('/store-employee/'.$this->factory->id, [
            'id' => -1, 'name' => 'Form Worker', 'email' => 'form@example.com', 'userContact' => '01700000077',
        ])->assertOk();

        $this->assertTrue(Hash::check('123456', User::query()->where('email', 'form@example.com')->value('password')));
        $this->assertSame('123456', User::DEFAULT_PASSWORD);
    }

    public function test_the_list_filters_by_name_company_id_phone_email_department_designation_gender_and_role(): void
    {
        $this->makeUser(Role::EMPLOYEE, ['name' => 'Asha Akter', 'email' => 'asha@example.com', 'phone' => '01711111111', 'companyId' => 'NBM-100', 'department' => 'Production', 'designation' => 'Operator', 'gender' => 'female', 'factory_id' => $this->factory->id]);
        $this->makeUser(Role::EMPLOYEE, ['name' => 'Rafi Islam', 'email' => 'rafi@example.com', 'phone' => '01822222222', 'companyId' => 'NBM-200', 'department' => 'Quality', 'designation' => 'Helper', 'gender' => 'male', 'factory_id' => $this->factory->id]);
        $this->makeUser(Role::EMPLOYEE, ['name' => 'Asha Other', 'factory_id' => $this->otherFactory->id]);

        $names = fn (array $filters) => collect($this->actingAs($this->factoryAdmin)
            ->getJson('/show-all-employee/'.$this->factory->id.'?'.http_build_query($this->dataTable(['length' => 50] + $filters)))
            ->assertOk()->json('data'))->pluck('name')->sort()->values()->all();

        $this->assertSame(['Asha Akter'], $names(['name' => 'asha']));
        $this->assertSame(['Rafi Islam'], $names(['company_id' => '200']));
        $this->assertSame(['Asha Akter'], $names(['phone' => '0171']));
        $this->assertSame(['Rafi Islam'], $names(['email' => 'rafi@']));
        $this->assertSame(['Rafi Islam'], $names(['department' => 'Quality']));
        $this->assertSame(['Asha Akter'], $names(['designation' => 'Operator']));
        $this->assertSame(['Asha Akter'], $names(['gender' => 'female']));
        $this->assertSame(['Asha Akter'], $names(['name' => 'asha', 'department' => 'Production']));
        $this->assertSame([], $names(['name' => '%']));
        $this->assertContains($this->factoryAdmin->name, $names(['role' => Role::FACTORY_ADMIN]));
        $this->assertNotContains('Asha Akter', $names(['role' => Role::FACTORY_ADMIN]));
    }

    public function test_download_all_employees_gives_every_person_of_the_factory_with_phone_numbers_as_text(): void
    {
        $this->makeUser(Role::EMPLOYEE, ['name' => 'Asha Akter', 'phone' => '01711111111', 'companyId' => '00123', 'department' => 'Production', 'gender' => 'female', 'factory_id' => $this->factory->id]);
        $this->makeUser(Role::EMPLOYEE, ['name' => 'Elsewhere', 'factory_id' => $this->otherFactory->id]);

        $this->actingAs($this->factoryAdmin);
        $task = $this->startedTask($this->getJson('/export-users'));
        $this->assertSame('employees-demo-garments-ltd-'.now()->format('Y-m-d').'.xlsx', $task->download_name);
        $rows = $this->sheetOf($task)->toArray();
        $this->assertSame('Employees of Demo Garments Ltd', $rows[0][0]);
        $this->assertSame(['Sl', 'Name', 'Company Id', 'Email', 'Phone', 'Gender', 'Designation', 'Department', 'Section', 'Role', 'Factory Name'], $rows[1]);
        $asha = collect($rows)->first(fn ($row) => $row[1] === 'Asha Akter');
        $this->assertSame(['00123', '01711111111', 'Female', 'Production'], [$asha[2], $asha[4], $asha[5], $asha[7]]);
        $this->assertNotContains('Elsewhere', array_column($rows, 1));
        // Everyone on the list: the factory admin and the employee from the fixtures, and Asha.
        $this->assertCount(3, array_slice($rows, 2));
    }
}
