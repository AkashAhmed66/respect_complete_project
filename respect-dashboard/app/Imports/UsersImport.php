<?php

namespace App\Imports;

use App\Models\Factory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class UsersImport implements ToCollection, WithHeadingRow, WithValidation
{
    /** Password hash given to imported employees until they set their own in the app. */
    private const DEFAULT_PASSWORD_HASH = '$2y$12$KYjpyLzfa9xs.jAIVgTYLOO9WW4.0yYLzQGlnydCePDxo96NHBxM.';

    public function __construct(private readonly Factory $factory) {}

    /**
     * The whole sheet is validated up-front (see rules()). This method only
     * runs once EVERY row has passed validation, so by the time we get here the
     * data is clean. The insert is still wrapped in a DB transaction by the
     * controller, so any unexpected error rolls everything back.
     */
    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $user = new User();
            $user->name = $row['name'];
            $user->email = $row['email'];
            $user->gender = $row['gender'] ?? null;
            $user->phone = $row['phone'];
            $user->designation = $row['designation'] ?? null;
            $user->companyId = $row['company_id'] ?? null;
            $user->department = $row['department'] ?? null;
            $user->roleId = Role::EMPLOYEE;
            $user->password = self::DEFAULT_PASSWORD_HASH;
            $user->factory_id = $this->factory->id;
            $user->factory_name = $this->factory->name;
            $user->save();
        }
    }

    /**
     * Per-row validation rules. Because we use ToCollection, the entire sheet is
     * validated in one pass, so EVERY offending row is reported together (each
     * failure carries its real spreadsheet row number).
     *
     * - `unique`   -> the value already exists in the database.
     * - `distinct` -> the value is duplicated within the uploaded file itself.
     */
    public function rules(): array
    {
        return [
            'name' => ['required'],
            'email' => ['required', 'email', 'distinct', Rule::unique('users', 'email')],
            'phone' => ['required', 'distinct', Rule::unique('users', 'phone')],
        ];
    }

    /**
     * Human-friendly messages for each validation failure.
     */
    public function customValidationMessages(): array
    {
        return [
            'name.required' => 'The name is required.',
            'email.required' => 'The email address is required.',
            'email.email' => 'The email address is not a valid email.',
            'email.distinct' => 'This email address is duplicated within the uploaded file.',
            'email.unique' => 'This email address already exists in the system.',
            'phone.required' => 'The phone number is required.',
            'phone.distinct' => 'This phone number is duplicated within the uploaded file.',
            'phone.unique' => 'This phone number already exists in the system.',
        ];
    }
}
