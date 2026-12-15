<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use App\Models\User;

class DeleteUser implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        $user = User::where('email', $row['email'])->first();
        if($user) $user->delete();
    }
}
