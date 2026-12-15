<?php

namespace App\Http\Controllers\apps;
use App\Models\Ticket;
use App\Models\TicketResponse;
use App\Http\Controllers\Controller;
use App\Models\Factory;
use App\Models\User;
use Illuminate\Http\Request;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\Crypt;


class Chat extends Controller
{

  protected $firebaseService;

  public function __construct(FirebaseService $firebaseService)
  {
      $this->firebaseService = $firebaseService;
  }
  
  public function index($ticket_id)
  {
    $ticket_id = Crypt::decryptString($ticket_id);
    $ticket = $this->ownedTicket($ticket_id);
    $responses = TicketResponse::with('replyTo')->where('ticket_id', $ticket_id)->get();
    $user = User::where('id', $ticket->user_id)->first();

    return view('content.apps.app-chat', [
      'ticket' => $ticket,
      'responses' => $responses,
      'employee' => $user,
      'time_zone' => $this->timezoneFor($ticket),
    ]);
  }
  /**
   * Find the ticket (404 if missing). Only the super user (factory_id 0) may
   * open tickets of other factories (403 otherwise).
   */
  private function ownedTicket($ticket_id)
  {
    $ticket = Ticket::findOrFail($ticket_id);
    $factory_id = auth()->user()->factory_id;
    $isSuperFactory = $factory_id !== null && $factory_id == 0;
    abort_unless($isSuperFactory || $ticket->factory_id == $factory_id, 403);

    return $ticket;
  }
  public function store(Request $request)
  { 
    $ticket = $this->ownedTicket($request->ticket_id);

    $request->validate([
      'message' => ['required', 'string', 'max:5000'],
      'reply_to_id' => ['nullable', 'integer'],
    ]);
    abort_unless($ticket->status == 'open', 422, 'This ticket is closed.');

    $response = new TicketResponse();
    $response->response = $request->message;
    $response->ticket_id = $ticket->id;
    $response->from = 'admin';
    // Only allow replying to a message of the same ticket
    $response->reply_to_id = TicketResponse::where('ticket_id', $ticket->id)
      ->where('id', $request->reply_to_id)
      ->value('id');
    $response->save();

    $this->firebaseService->pushChat('ViewTicketScreen', $ticket);

    return response()->json(['success' => true, 'html' => $this->messageHtml($response, $ticket)]);
  }
  public function update(Request $request)
  {
    $request->validate(['message' => ['required', 'string', 'max:5000']]);
    [$response, $ticket] = $this->ownMessage($request->message_id);

    $response->response = $request->message;
    $response->edited_at = now();
    $response->save();

    return response()->json(['success' => true, 'html' => $this->messageHtml($response, $ticket)]);
  }

  public function destroy(Request $request)
  {
    [$response, $ticket] = $this->ownMessage($request->message_id);

    $response->response = TicketResponse::DELETED_TEXT;
    $response->is_deleted = true;
    $response->save();

    return response()->json(['success' => true, 'html' => $this->messageHtml($response, $ticket)]);
  }

  /**
   * An admin message the current user may edit or delete: it must belong to a
   * ticket they own, still be open and not already be deleted.
   */
  private function ownMessage($message_id): array
  {
    $response = TicketResponse::findOrFail($message_id);
    $ticket = $this->ownedTicket($response->ticket_id);
    abort_unless($response->from == 'admin' && !$response->is_deleted, 403);
    abort_unless($ticket->status == 'open', 422, 'This ticket is closed.');

    return [$response, $ticket];
  }

  /** The ticket's own factory: the super user (factory_id 0) has none of their own. */
  private function timezoneFor(Ticket $ticket): string
  {
    return Factory::find($ticket->factory_id)?->time_zone ?? 'Asia/Dhaka';
  }

  private function messageHtml(TicketResponse $response, Ticket $ticket): string
  {
    return view('content.apps.partials.chat-message', [
      'response' => $response->load('replyTo'),
      'ticket' => $ticket,
      'time_zone' => $this->timezoneFor($ticket),
    ])->render();
  }

  public function close(Request $request)
  { 
    $ticket = $this->ownedTicket($request->ticket_id);
    $ticket->status = 'closed';
    $ticket->save();
    
    $this->firebaseService->pushChat('ViewTicketScreen', $ticket);
    // $this->firebaseService->pushChat();

    return redirect()->route('ticket-management');
  }
}