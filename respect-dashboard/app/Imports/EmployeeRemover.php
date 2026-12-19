<?php

namespace App\Imports;

use App\Models\BackgroundTask;
use App\Models\User;
use App\Support\Tasks\TaskException;
use App\Support\Tasks\TaskProgress;
use App\Support\Tasks\Worker;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/** Deletes the people of one factory who are listed (by `email`) in a spreadsheet, a batch at a time. */
class EmployeeRemover
{
    public function run(BackgroundTask $task, TaskProgress $progress): void
    {
        $factoryId = (int) $task->payload['factory_id'];

        $progress->stage('Reading the file', 4);
        $sheet = new SheetRows;
        Worker::quietly(fn () => Excel::import($sheet, $task->payload['input'], config('tasks.disk')));

        $emails = collect($sheet->rows)->pluck('email')
            ->map(fn ($email) => trim((string) $email))->filter()->unique()->values();
        unset($sheet);

        if ($emails->isEmpty()) {
            throw new TaskException('The file has no emails. Put one employee email per row under an "email" heading.');
        }
        if ($emails->count() > (int) config('tasks.import.max_rows')) {
            throw new TaskException('The file lists more than '.number_format((int) config('tasks.import.max_rows')).' emails. Split it into smaller files.');
        }

        $progress->rows('Deleting employees', $emails->count(), 10, 97);
        $deleted = 0;
        foreach ($emails->chunk((int) config('tasks.import.batch')) as $batch) {
            $deleted += User::query()->factoryMembers()
                ->where('factory_id', $factoryId)
                ->whereIn('email', $batch->all())
                ->delete();
            $progress->tick($batch->count());
        }

        $progress->settle();
        $message = $deleted.' '.Str::plural('employee', $deleted).' deleted.';
        $task->complete(['deleted' => $deleted, 'message' => $message], null, $message);
    }
}
