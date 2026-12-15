<?php

namespace App\Imports;

use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Illuminate\Validation\Rule;

class UsersImport implements ToCollection, WithHeadingRow, WithValidation
{
    /**
     * The whole sheet is validated up-front (see rules()). This method only
     * runs once EVERY row has passed validation, so by the time we get here the
     * data is clean. The insert is still wrapped in a DB transaction by the
     * controller, so any unexpected error rolls everything back.
     *
     * @param Collection $rows
     */
    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $user = new User();
            $user->name = $row['name'];
            $user->email = $row['email'];
            $user->gender = $row['gender'];
            $user->phone = $row['phone'];
            $user->designation = $row['designation'];
            $user->companyId = $row['company_id'];
            $user->department = $row['department'];
            $user->roleId = 3;
            $user->password = '$2y$12$KYjpyLzfa9xs.jAIVgTYLOO9WW4.0yYLzQGlnydCePDxo96NHBxM.';
            $user->factory_id = auth()->user()->factory_id;
            $user->factory_name = auth()->user()->factory_name;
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
            'name'  => ['required'],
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
            'name.required'  => 'The name is required.',
            'email.required' => 'The email address is required.',
            'email.email'    => 'The email address is not a valid email.',
            'email.distinct' => 'This email address is duplicated within the uploaded file.',
            'email.unique'   => 'This email address already exists in the system.',
            'phone.required' => 'The phone number is required.',
            'phone.distinct' => 'This phone number is duplicated within the uploaded file.',
            'phone.unique'   => 'This phone number already exists in the system.',
        ];
    }
}
