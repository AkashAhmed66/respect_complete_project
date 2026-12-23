<?php

namespace App\Http\Controllers\Grievance;

use App\Http\Controllers\Controller;
use App\Models\Factory;
use App\Models\Ticket;
use App\Models\TicketResponse;
use App\Models\User;
use App\Services\FirebaseService;
use App\Services\Media\ImageStore;
use App\Services\Notifications\NotificationBadges;
use App\Support\Tenancy\FactoryContext;
use App\Support\Text\RichText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * A super admin opens a grievance conversation with chosen workers. Each worker gets their own grievance (it appears in
 * their app's list, marked as from the Super Admin) and can reply to it like to any other.
 */
class GrievanceSendController extends Controller
{
    /** The topics the app knows (config/respect.php of the API). */
    public const TOPICS = ['ChildLabor', 'ForcedLabor', 'HarassmentAbuse', 'Discrimination', 'WorkingHours', 'WagesBenefits', 'HealthSafety', 'Food', 'Dormitory', 'Environment', 'Others'];

    public const MAX_WORKERS = 200;

    public const FIRST_MESSAGE = 'The Super Admin sent you this grievance. You can reply here.';

    public function __construct(
        private readonly FactoryContext $context,
        private readonly ImageStore $images,
        private readonly FirebaseService $push,
        private readonly NotificationBadges $badges,
    ) {}

    /** Workers of a factory (optionally one department, optionally matching a search) to choose from. */
    public function recipients(Request $request): JsonResponse
    {
        abort_unless($this->context->canAccessAll(), 403);

        $input = $request->validate([
            'factory_id' => ['required', 'integer'],
            'department' => ['nullable', 'string', 'max:255'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        abort_unless($this->context->canAccess($input['factory_id']), 403);

        $query = User::query()->workers()->where('factory_id', $input['factory_id'])
            ->when($input['department'] ?? null, fn ($q, $department) => $q->whereRaw('TRIM(department) = ?', [trim($department)]))
            ->when($input['q'] ?? null, function ($q, $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn ($any) => $any->where('name', 'like', $like)->orWhere('companyId', 'like', $like)->orWhere('email', 'like', $like));
            });

        return response()->json([
            'total' => (clone $query)->count(),
            'workers' => $query->orderBy('name')->limit(self::MAX_WORKERS)->get(['id', 'name', 'companyId', 'department'])
                ->map(fn (User $user) => ['id' => $user->id, 'name' => $user->name, 'company_id' => $user->companyId, 'department' => trim((string) $user->department)])->values(),
            'limit' => self::MAX_WORKERS,
        ]);
    }

    public function send(Request $request): JsonResponse
    {
        abort_unless($this->context->canAccessAll(), 403);

        $html = RichText::clean($request->input('details'));
        abort_if(strlen($html) > RichText::MAX_HTML, 422, 'The text is too long.');
        $request->merge(['details' => RichText::toPlain($html)]);

        $input = $request->validate([
            'factory_id' => ['required', 'integer'],
            'user_ids' => ['required', 'array', 'min:1', 'max:'.self::MAX_WORKERS],
            'user_ids.*' => ['integer', 'min:1'],
            'topic' => ['required', 'string', Rule::in(self::TOPICS)],
            'title' => ['required', 'string', 'max:1000'],
            'details' => ['required', 'string', 'max:4000'],
            'image' => ImageStore::RULES,
        ], ['user_ids.required' => 'Choose at least one worker.', 'user_ids.min' => 'Choose at least one worker.']);

        $factoryId = (int) $input['factory_id'];
        abort_unless($this->context->canAccess($factoryId) && Factory::query()->whereKey($factoryId)->exists(), 403);

        $ids = array_values(array_unique(array_map('intval', $input['user_ids'])));
        $workers = User::query()->workers()->where('factory_id', $factoryId)->whereIn('id', $ids)->get();
        if ($workers->count() !== count($ids)) {
            throw ValidationException::withMessages(['user_ids' => 'One of the chosen people is not a worker of that factory.']);
        }

        $image = $this->images->storeOr($request->file('image'), Ticket::NO_IMAGE);
        $adminId = $this->context->user()->id;

        $tickets = DB::transaction(function () use ($workers, $input, $html, $image, $adminId, $factoryId) {
            return $workers->map(function (User $worker) use ($input, $html, $image, $adminId, $factoryId) {
                $ticket = new Ticket;
                $ticket->forceFill([
                    'topic' => $input['topic'],
                    'title' => $input['title'],
                    'details' => $input['details'],
                    'details_html' => $html,
                    'imageUrl' => $image,
                    'factory_id' => $factoryId,
                    'user_id' => $worker->id,
                    'status' => 'open',
                    // The conversation is with a named worker, so it is not anonymous.
                    'anonymus' => Ticket::DISCLOSED,
                    'by_platform' => true,
                    'posted_by' => $adminId,
                ])->save();
                $ticket->forceFill(['ticket_number' => 'RES-'.str_pad((string) $ticket->id, 6, '0', STR_PAD_LEFT)])->save();

                $reply = new TicketResponse;
                $reply->response = self::FIRST_MESSAGE;
                $reply->ticket_id = $ticket->id;
                $reply->from = 'admin';
                $reply->save();

                return $ticket;
            });
        });

        // After the grievances exist: the worker's unread badge, and a notification on their phone.
        foreach ($tickets as $ticket) {
            $this->badges->raiseFor('ticket_count', (int) $ticket->user_id, $factoryId);
            $this->push->pushChat('ViewTicketScreen', $ticket, FirebaseService::CHAT_SENT);
        }

        return response()->json(['created' => $tickets->count()]);
    }
}
