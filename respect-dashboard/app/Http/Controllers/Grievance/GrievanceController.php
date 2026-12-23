<?php

namespace App\Http\Controllers\Grievance;

use App\Exports\GrievanceExport;
use App\Http\Controllers\Concerns\DeletesInBulk;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketResponse;
use App\Models\User;
use App\Services\Content\Audience;
use App\Services\Media\ImageStore;
use App\Services\Tasks\TaskLauncher;
use App\Support\DataTables\DataTable;
use App\Support\Tenancy\FactoryContext;
use App\Support\Text\RichText;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Grievances (tickets) raised by workers in the mobile app. A factory can turn dashboard access off
 * (`factorys.ticketAccess = 0`): the `grievances` middleware then blocks every route here for its users,
 * while super admins keep full access. Workers still submit from the app either way.
 */
class GrievanceController extends Controller
{
    use DeletesInBulk;

    public const AUTO_REPLY = 'The Admin will contact you soon!';

    public function __construct(
        private readonly FactoryContext $context,
        private readonly ImageStore $images,
        private readonly TaskLauncher $tasks,
    ) {}

    public function page(): View
    {
        $factoryId = $this->context->id();

        return view('content.ticket.ticket-management', [
            'total_user' => User::query()->factoryMembers()->where('factory_id', $factoryId)->count(),
            'total_ticket' => Ticket::query()->where('factory_id', $factoryId)->count(),
            'ticket_resolved' => Ticket::query()->where('factory_id', $factoryId)->where('status', 'closed')->count(),
            'factoryName' => $this->context->factory()?->name,
            // Filters: the topics in use here, and (platform view only) the factories.
            'topics' => $this->context->scope(Ticket::query())->whereNotNull('topic')->distinct()->orderBy('topic')->pluck('topic'),
            'factories' => $this->filtersByFactory() ? $this->context->accessibleFactories() : collect(),
            // A super admin can open a grievance with chosen workers.
            'sendFactories' => $this->context->canAccessAll() ? Audience::factoryOptions() : null,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = $this->filtered($request)->with(['user:id,companyId', 'factory:id,name']);

        $timezone = $this->timezone();

        return DataTable::of($query)
            ->sortable([
                'sl' => 'id', 'ticket_number', 'topic', 'title', 'details', 'status',
                'anonymous' => 'anonymus', 'grievanceDate' => 'created_at', 'closedDate' => 'updated_at',
            ])
            ->searchable(['id', 'ticket_number', 'title', 'details', 'topic', 'status'])
            ->defaultOrder('created_at')
            ->preparePage(fn ($tickets) => $this->loadConversations($tickets, $timezone))
            ->transform(fn (Ticket $ticket) => $this->row($ticket, $timezone))
            ->respond($request);
    }

    public function store(Request $request): JsonResponse
    {
        $html = RichText::clean($request->input('details'));
        abort_if(strlen($html) > RichText::MAX_HTML, 422, 'The text is too long.');
        $request->merge(['details' => RichText::toPlain($html)]);

        $input = $request->validate([
            'id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:1000'],
            'topic' => ['required', 'string', 'max:255'],
            'details' => ['required', 'string', 'max:4000'],
            'image' => ImageStore::RULES,
        ]);

        $isNew = (int) $input['id'] === -1;
        $ticket = $isNew ? new Ticket : $this->find($input['id']);
        $ticket->title = $input['title'];
        $ticket->topic = $input['topic'];
        $ticket->details = $input['details'];
        $ticket->details_html = $html;
        $ticket->imageUrl = $this->images->storeOr($request->file('image'), $ticket->imageUrl ?: Ticket::NO_IMAGE);

        DB::transaction(function () use ($ticket, $isNew) {
            if ($isNew) {
                $ticket->factory_id = $this->context->id();
            }
            $ticket->save();

            if ($isNew) {
                $reply = new TicketResponse;
                $reply->response = self::AUTO_REPLY;
                $reply->ticket_id = $ticket->id;
                $reply->from = 'admin';
                $reply->save();
            }
        });

        return response()->json($isNew ? 'Created' : 'Updated');
    }

    public function edit(int $id): JsonResponse
    {
        return response()->json($this->find($id));
    }

    public function destroy(int $id): Response
    {
        $ticket = $this->find($id);

        DB::transaction(function () use ($ticket) {
            TicketResponse::query()->where('ticket_id', $ticket->id)->delete();
            $ticket->delete();
        });

        return response()->noContent();
    }

    /**
     * The grievance register as Excel, built in the background. The ids of the grievances the list shows (same filters
     * and search) are recorded now, so the file holds exactly what the person was looking at.
     */
    public function export(Request $request): JsonResponse|RedirectResponse
    {
        $query = $this->filtered($request);
        if (filled($search = $request->input('search'))) {
            $query->search($search);
        }
        $max = (int) config('tasks.export.max_rows');
        $ids = $query->orderByDesc('created_at')->orderByDesc('id')->limit($max + 1)->pluck('id')->all();

        return $this->tasks->export(
            $request, 'grievances.export', 'Grievance register'.($this->context->factory()?->name ? ' - '.$this->context->factory()->name : ''),
            'grievance-register-'.now()->format('Y-m-d').'.xlsx',
            GrievanceExport::class,
            [
                'ids' => array_slice($ids, 0, $max),
                'timezone' => $this->timezone(),
                'with_factory' => $this->filtersByFactory(),
                'factory_name' => $this->context->factory()?->name,
            ],
            count($ids),
        );
    }

    /**
     * The grievances of the current context narrowed by the list filters: status, topic,
     * anonymous (yes/no), a date range on the grievance date (in the shown time zone) and,
     * in the platform view only, a factory.
     */
    private function filtered(Request $request): Builder
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:open,closed'],
            'topic' => ['nullable', 'string', 'max:255'],
            'anonymous' => ['nullable', 'in:yes,no'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'factory' => ['nullable', 'integer'],
        ]);
        $timezone = $this->timezone();
        $dayStart = fn (string $date) => CarbonImmutable::createFromFormat('!Y-m-d', $date, $timezone)->utc();

        return $this->context->scope(Ticket::query())
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['topic'] ?? null, fn (Builder $q, string $topic) => $q->where('topic', $topic))
            ->when($filters['anonymous'] ?? null, fn (Builder $q, string $anonymous) => $q->anonymous($anonymous === 'yes'))
            ->when($filters['date_from'] ?? null, fn (Builder $q, string $date) => $q->where('created_at', '>=', $dayStart($date)))
            ->when($filters['date_to'] ?? null, fn (Builder $q, string $date) => $q->where('created_at', '<', $dayStart($date)->addDay()))
            ->when($this->filtersByFactory() ? ($filters['factory'] ?? null) : null, fn (Builder $q, int|string $factory) => $q->where('factory_id', $factory));
    }

    /** Only the platform view (every factory at once, super admins) filters by factory. */
    private function filtersByFactory(): bool
    {
        return $this->context->isPlatform() && $this->context->canAccessAll();
    }

    private function find(int|string $id): Ticket
    {
        return $this->context->scope(Ticket::query())->findOrFail($id);
    }

    private function timezone(): string
    {
        return $this->context->isPlatform() ? 'Asia/Dhaka' : $this->context->timezone();
    }

    /**
     * Adds `chat_history` (the conversation as text) and `needs_reply` (open,
     * and the worker spoke last or only the automatic reply exists) to a page
     * of tickets, with one query for the whole page.
     */
    private function loadConversations($tickets, string $timezone): void
    {
        $ids = $tickets->pluck('id');
        $history = TicketResponse::historyByTicket($ids, $timezone);
        $messages = TicketResponse::query()->whereIn('ticket_id', $ids)
            ->orderBy('created_at')->orderBy('id')
            ->get(['ticket_id', 'from'])
            ->groupBy('ticket_id');

        foreach ($tickets as $ticket) {
            $thread = $messages->get($ticket->id, collect());
            $ticket->chat_history = $history[$ticket->id] ?? null;
            $ticket->needs_reply = $ticket->status === 'open'
                && $thread->isNotEmpty()
                && ($thread->last()->from === 'user' || $thread->count() === 1);
        }
    }

    private function row(Ticket $ticket, string $timezone): array
    {
        return [
            'id' => $ticket->id,
            'ticket_number' => $ticket->ticket_number,
            'encrypted' => Crypt::encryptString((string) $ticket->id),
            'topic' => $ticket->topic,
            'title' => $ticket->title,
            'details' => $ticket->details,
            'chat_history' => $ticket->chat_history,
            'imageUrl' => $ticket->imageUrl,
            'evidence_url' => $ticket->evidenceUrl(),
            'status' => $ticket->status,
            'anonymous' => $ticket->isAnonymous() ? 'Yes' : 'No',
            'worker_id' => $ticket->workerId(),
            'factory_name' => $ticket->factory?->name,
            'grievanceDate' => $ticket->created_at?->setTimezone($timezone)->format('Y-m-d H:i:s'),
            'closedDate' => $ticket->status === 'open' ? null : $ticket->updated_at?->setTimezone($timezone)->format('Y-m-d H:i:s'),
            'last' => $ticket->needs_reply ? 1 : 0,
            'by_platform' => (bool) $ticket->by_platform,
        ];
    }
}
