<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/** Employee import (validation, departments, default password), the list filters and the download. */
class EmployeeImportExportTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    private const HEADINGS = ['name', 'email', 'gender', 'phone', 'designation', 'company_id', 'department'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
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

    private function import(UploadedFile $file)
    {
        return $this->actingAs($this->factoryAdmin)->post('/export-employees', ['excel' => $file]);
    }

    private function departments(): array
    {
        return DB::table('departments')->where('factoryId', $this->factory->id)->orderBy('id')->pluck('name')->all();
    }

    public function test_a_valid_file_imports_everyone_with_the_default_password_and_their_departments(): void
    {
        $this->import($this->sheet([
            ['Asha Akter', 'ASHA@Example.com ', 'Female', 1711111111, 'Operator', 'C-1', 'production'],
            ['Rafi Islam', 'rafi@example.com', 'male', '+8801722222222', 'Helper', 'C-2', 'Finishing'],
            ['Nila Das', 'nila@example.com', null, '017 3333-3333', null, null, ' finishing '],
            [null, null, null, null, null, null, null],
        ]))->assertRedirect()->assertSessionHas('success', fn ($message) => str_contains($message, '3 employees imported')
            && str_contains($message, '123456') && str_contains($message, 'Finishing'));

        $asha = User::query()->where('email', 'asha@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('123456', $asha->password));
        $this->assertSame(['Production', 'female', '1711111111', 'C-1', Role::EMPLOYEE, $this->factory->id],
            [$asha->department, $asha->gender, $asha->phone, $asha->companyId, (int) $asha->roleId, (int) $asha->factory_id]);

        $this->assertSame('+8801722222222', User::query()->where('email', 'rafi@example.com')->value('phone'));
        $this->assertSame('01733333333', User::query()->where('email', 'nila@example.com')->value('phone'));
        // Matched ignoring case; a department only another factory has is created here, once.
        $this->assertSame(['Production', 'Finishing'], $this->departments());
        $this->assertSame(['Finishing', 'Finishing'], User::query()->whereIn('email', ['rafi@example.com', 'nila@example.com'])->pluck('department')->all());
    }

    public function test_every_problem_is_reported_and_nothing_is_imported(): void
    {
        $this->makeUser(Role::EMPLOYEE, ['email' => 'taken@example.com', 'phone' => '01799999999', 'companyId' => 'C-9', 'factory_id' => $this->factory->id]);

        $this->import($this->sheet([
            ['Good Row', 'good@example.com', 'male', '01700000001', 'Operator', 'C-1', 'New Dept'],
            [null, 'not-an-email', 'unknown', 'abc', null, null, null],
            ['Copy', 'good@example.com', null, '01700000001', null, 'C-1', null],
            ['Taken', 'taken@example.com', null, '01799999999', null, 'C-9', null],
        ]))->assertRedirect()
            ->assertSessionHas('import_error', fn ($message) => str_contains($message, 'No rows were imported'))
            ->assertSessionHas('import_errors', function (array $errors) {
                $byRow = collect($errors)->keyBy('row')->map(fn ($row) => implode(' ', $row['errors']));

                return $byRow->keys()->all() === [2, 3, 4, 5]
                    && str_contains($byRow[3], 'The name is required.')
                    && str_contains($byRow[3], 'not a valid email')
                    && str_contains($byRow[3], 'Male, Female or Other')
                    && str_contains($byRow[3], '6 to 15 digits')
                    && str_contains($byRow[4], 'email address is duplicated within the uploaded file')
                    && str_contains($byRow[4], 'company ID is duplicated within the uploaded file')
                    && str_contains($byRow[5], 'email address already exists')
                    && str_contains($byRow[5], 'phone number already exists')
                    && str_contains($byRow[5], 'company ID is already used');
            });

        $this->assertFalse(User::query()->where('email', 'good@example.com')->exists());
        $this->assertSame(['Production'], $this->departments());
    }

    public function test_a_company_id_used_in_another_factory_is_allowed(): void
    {
        $this->makeUser(Role::EMPLOYEE, ['companyId' => 'C-1', 'factory_id' => $this->otherFactory->id]);

        $this->import($this->sheet([['Asha', 'asha@example.com', null, '01711111111', null, 'C-1', null]]))
            ->assertSessionHas('success');
    }

    public function test_a_file_without_rows_or_with_missing_columns_is_refused(): void
    {
        $this->import($this->sheet([]))->assertSessionHas('import_error', fn ($m) => str_contains($m, 'no employee rows'));
        $this->import($this->sheet([['Asha', 'asha@example.com']], ['name', 'email']))
            ->assertSessionHas('import_error', fn ($m) => str_contains($m, 'missing column(s) phone'));
        $this->assertSame(0, User::query()->where('email', 'asha@example.com')->count());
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

        $response = $this->actingAs($this->factoryAdmin)->get('/export-users')->assertOk()
            ->assertDownload('employees-demo-garments-ltd-'.now()->format('Y-m-d').'.xlsx');

        $rows = IOFactory::load($response->getFile()->getPathname())->getActiveSheet()->toArray();
        $this->assertSame('Employees of Demo Garments Ltd', $rows[0][0]);
        $this->assertSame(['Sl', 'Name', 'Company Id', 'Email', 'Phone', 'Gender', 'Designation', 'Department', 'Section', 'Role', 'Factory Name'], $rows[1]);
        $asha = collect($rows)->first(fn ($row) => $row[1] === 'Asha Akter');
        $this->assertSame(['00123', '01711111111', 'Female', 'Production'], [$asha[2], $asha[4], $asha[5], $asha[7]]);
        $this->assertNotContains('Elsewhere', array_column($rows, 1));
        // Everyone on the list: the factory admin and the employee from the fixtures, and Asha.
        $this->assertCount(3, array_slice($rows, 2));
    }
}
