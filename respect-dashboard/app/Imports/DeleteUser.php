<?php

namespace App\Imports;

use App\Models\User;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/** Deletes the people of one factory listed (by `email`) in a sheet. */
class DeleteUser implements ToModel, WithHeadingRow
{
    public function __construct(private readonly int $factoryId) {}

    public function model(array $row)
    {
        if (empty($row['email'])) {
            return null;
        }

        User::query()->factoryMembers()
            ->where('factory_id', $this->factoryId)
            ->where('email', trim((string) $row['email']))
            ->delete();

        return null;
    }
}
