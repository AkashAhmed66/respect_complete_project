<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Support\Collection;

/** The people of one factory. */
class UsersExport extends TitledSheetExport
{
    public function __construct(private readonly int $factoryId) {}

    public function collection(): Collection
    {
        return User::query()->factoryMembers()->where('factory_id', $this->factoryId)->orderBy('id')->get();
    }

    protected function sheetHeading(): string
    {
        return 'User Information';
    }

    public function title(): string
    {
        return 'User List';
    }

    protected function columns(): array
    {
        return ['Name', 'Email', 'Phone', 'Factory Name', 'Designation', 'Company Id', 'Department', 'Gender'];
    }

    protected function values(mixed $user): array
    {
        return [$user->name, $user->email, $user->phone, $user->factory_name, $user->designation, $user->companyId, $user->department, $user->gender];
    }
}
