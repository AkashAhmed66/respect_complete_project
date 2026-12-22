<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * "Delete the selected rows" for a table. It runs the controller's own destroy() once per id, so every rule of a
 * single delete (the person's factory, what else goes with the row, badges that are lowered...) applies unchanged.
 * A row that is already gone, or that this person may not delete, is skipped and counted; it never stops the rest.
 */
trait DeletesInBulk
{
    /** The most rows one request may delete: a table page is never longer than this. */
    protected const BULK_LIMIT = 100;

    public function destroyMany(Request $request): JsonResponse
    {
        $ids = $this->bulkIds($request);
        $protected = $this->protectedFromBulkDelete($request);

        $deleted = $skipped = $failed = 0;
        foreach ($ids as $id) {
            if (in_array($id, $protected, true)) {
                $skipped++;

                continue;
            }

            try {
                $this->destroy($id);
                $deleted++;
            } catch (ModelNotFoundException|HttpException) {
                $skipped++;
            } catch (Throwable $e) {
                report($e);
                $failed++;
            }
        }

        return $this->bulkResult($deleted, $skipped, $failed);
    }

    /** @return array<int, int> the ids of the request, whole numbers without repeats */
    protected function bulkIds(Request $request): array
    {
        $input = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:'.self::BULK_LIMIT],
            'ids.*' => ['integer', 'min:1'],
        ]);

        return array_values(array_unique(array_map('intval', $input['ids'])));
    }

    /**
     * Ids that a bulk delete must leave alone even though a single delete would allow them (for example the signed-in
     * person's own account, which is too easy to tick by accident).
     *
     * @return array<int, int>
     */
    protected function protectedFromBulkDelete(Request $request): array
    {
        return [];
    }

    protected function bulkResult(int $deleted, int $skipped, int $failed): JsonResponse
    {
        if ($deleted === 0 && ($skipped + $failed) > 0) {
            Log::info('Bulk delete removed nothing', ['skipped' => $skipped, 'failed' => $failed]);
        }

        return response()->json(['deleted' => $deleted, 'skipped' => $skipped, 'failed' => $failed]);
    }
}
