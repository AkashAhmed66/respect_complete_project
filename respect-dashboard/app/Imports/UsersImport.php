<?php

namespace App\Imports;

use App\Models\Department;
use App\Models\Factory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

/**
 * Employees of one factory from the sample spreadsheet (name, email, gender, phone, designation,
 * company_id, department). Every row is checked first; nothing is saved unless all rows are valid.
 */
class UsersImport implements SkipsEmptyRows, ToCollection, WithHeadingRow, WithValidation
{
    /** @var array<int, string> */
    public const GENDERS = ['male', 'female', 'other'];

    /** Rows that were imported (set once collection() has run). */
    public int $imported = 0;

    /** Department names that did not exist in the factory yet and were created. */
    public array $createdDepartments = [];

    public function __construct(private readonly Factory $factory) {}

    /**
     * Runs only once EVERY row has passed rules(). The controller wraps the import in a transaction,
     * so an unexpected error still leaves nothing behind.
     */
    public function collection(Collection $rows): void
    {
        // Hashing is deliberately slow; every imported employee gets the same default password.
        $password = Hash::make(User::DEFAULT_PASSWORD);
        $departments = $this->departments();

        foreach ($rows as $row) {
            $user = new User;
            $user->name = $row['name'];
            $user->email = $row['email'];
            $user->gender = $row['gender'] ?? null;
            $user->phone = $row['phone'];
            $user->designation = $row['designation'] ?? null;
            $user->companyId = $row['company_id'] ?? null;
            $user->department = $this->department($row['department'] ?? null, $departments);
            $user->roleId = Role::EMPLOYEE;
            $user->password = $password;
            $user->factory_id = $this->factory->id;
            $user->factory_name = $this->factory->name;
            $user->save();
            $this->imported++;
        }
    }

    /**
     * Spreadsheet cells arrive as numbers, padded text or mixed case; tidy them before they are checked
     * so the rules (and the saved data) see the value the admin meant.
     */
    public function prepareForValidation(array $data, int $index): array
    {
        foreach ($data as $key => $value) {
            if (is_int($value) || is_float($value)) {
                $value = is_float($value) && floor($value) === $value ? (string) (int) $value : (string) $value;
            }
            if (is_string($value)) {
                $value = trim(preg_replace('/\s+/u', ' ', $value));
            }
            $data[$key] = $value === '' ? null : $value;
        }

        if (isset($data['email'])) {
            $data['email'] = mb_strtolower($data['email']);
        }
        if (isset($data['phone'])) {
            $data['phone'] = preg_replace('/[\s\-().]/', '', $data['phone']);
        }
        if (isset($data['gender'])) {
            $data['gender'] = mb_strtolower($data['gender']);
        }

        return $data;
    }

    /**
     * Per-row rules. With ToCollection the whole sheet is checked in one pass, so every bad row is
     * reported together with its real spreadsheet row number.
     *
     * `unique` = already in the system, `distinct` = repeated within the uploaded file.
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'distinct:ignore_case', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{6,15}$/', 'distinct', Rule::unique('users', 'phone')],
            'gender' => ['nullable', 'string', Rule::in(self::GENDERS)],
            'designation' => ['nullable', 'string', 'max:100'],
            'company_id' => [
                'nullable', 'string', 'max:100', 'distinct:ignore_case',
                Rule::unique('users', 'companyId')->where('factory_id', $this->factory->id),
            ],
            'department' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function customValidationMessages(): array
    {
        return [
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

    public function customValidationAttributes(): array
    {
        return ['company_id' => 'company ID'];
    }

    /** @return array<string, string> the factory's department names, keyed by their lower-case form */
    private function departments(): array
    {
        return Department::query()
            ->where('factoryId', $this->factory->id)
            ->orderBy('id')
            ->pluck('name')
            ->mapWithKeys(fn (string $name) => [mb_strtolower(trim($name)) => $name])
            ->all();
    }

    /**
     * The factory's own spelling of a department (matched ignoring case and spaces). A department the
     * factory does not have yet is created, once, for the rest of the import.
     *
     * @param  array<string, string>  $departments
     */
    private function department(?string $name, array &$departments): ?string
    {
        if ($name === null) {
            return null;
        }

        $key = mb_strtolower($name);
        if (! isset($departments[$key])) {
            $department = new Department;
            $department->name = $name;
            $department->factoryId = $this->factory->id;
            $department->save();

            $departments[$key] = $name;
            $this->createdDepartments[] = $name;
        }

        return $departments[$key];
    }
}
