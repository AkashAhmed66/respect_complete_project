<?php

namespace App\Exports;

use App\Models\Factory;
use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

/** Everyone on one factory's employee list, with the details the list and the add form hold. */
class UsersExport extends TitledSheetExport implements WithCustomValueBinder
{
    public function __construct(private readonly Factory $factory) {}

    public static function fromPayload(array $args): static
    {
        return new static(Factory::query()->findOrFail($args['factory_id']));
    }

    /** How many people the file will hold (what the controller checks against the row limit). */
    public static function countFor(Factory $factory): int
    {
        return User::query()->factoryMembers()->where('factory_id', $factory->id)->count();
    }

    public function collection(): Collection
    {
        $ids = User::query()->factoryMembers()->where('factory_id', $this->factory->id)->orderBy('id')->pluck('id')->all();
        $people = $this->loadByIds(User::query()->with('role'), $ids);
        $this->beginWriting($people->count());

        return $people;
    }

    protected function sheetHeading(): string
    {
        return 'Employees of '.$this->factory->name;
    }

    public function title(): string
    {
        return 'Employees';
    }

    protected function columns(): array
    {
        return ['Name', 'Company Id', 'Email', 'Phone', 'Gender', 'Designation', 'Department', 'Section', 'Role', 'Factory Name'];
    }

    protected function values(mixed $user): array
    {
        return [
            $user->name,
            $user->companyId,
            $user->email,
            $user->phone,
            $user->gender === null ? null : ucfirst($user->gender),
            $user->designation,
            $user->department,
            $user->section,
            $user->role?->name,
            $this->factory->name,
        ];
    }

    /**
     * Everything but the serial number is written as text, so phone numbers and company IDs keep their
     * leading zeros and are not shown as numbers in scientific notation.
     */
    public function bindValue(Cell $cell, $value): bool
    {
        if ($cell->getColumn() !== 'A' && $value !== null && $value !== '') {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

            return true;
        }

        return (new DefaultValueBinder)->bindValue($cell, $value);
    }
}
