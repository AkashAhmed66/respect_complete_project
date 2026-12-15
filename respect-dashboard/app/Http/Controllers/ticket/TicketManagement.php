<?php

namespace App\Http\Controllers\ticket;

use App\Exports\GrievanceExport;
use App\Exports\UsersExport;
use App\Http\Controllers\Controller;
use App\Models\Factory;
use App\Models\Ticket;
use App\Models\TicketResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Crypt;

class TicketManagement extends Controller
{
  /**
   * Redirect to ticket-management view.
   *
   */
  public function TicketManagement()
  {
    // dd('ticketManagement');
    $total_user = User::where('factory_id', auth()->user()->factory_id)->whereNotIn('roleId', [4, 1])->count();
    $total_ticket = Ticket::where('factory_id', auth()->user()->factory_id)
                            ->count();
    $resolved_ticket = Ticket::where('factory_id', auth()->user()->factory_id)
                        ->where('status', 'closed')
                        ->count();
    if(auth()->user()->factory_id !== null && auth()->user()->factory_id == 0){
      $tickets = Ticket::all();
      $dataCount = $tickets->count();
      $verified = 0;
      $notVerified = 0;
      $usersUnique = 0;
      $userDuplicates = 0;

      return view('content.ticket.ticket-management', [
        'totalUser' => $dataCount,
        'verified' => $verified,
        'notVerified' => $notVerified,
        'userDuplicates' => $userDuplicates,
        'total_user' => $total_user,
        'total_ticket' => $total_ticket,
        'ticket_resolved' => $resolved_ticket,
      ]);
    }else{
      $tickets = Ticket::where('factory_id', auth()->user()->factory_id)->get();
      $dataCount = $tickets->count();
      $verified = 0;
      $notVerified = 0;
      $usersUnique = 0;
      $userDuplicates = 0;

      return view('content.ticket.ticket-management', [
        'totalUser' => $dataCount,
        'verified' => $verified,
        'notVerified' => $notVerified,
        'userDuplicates' => $userDuplicates,
        'total_user' => $total_user,
        'total_ticket' => $total_ticket,
        'ticket_resolved' => $resolved_ticket,
      ]);
    }
  }

  /**
   * Display a listing of the resource (DataTables server-side endpoint).
   *
   * Always returns a valid DataTables JSON payload so the table never throws
   * an Ajax error, regardless of search/order/empty-data conditions.
   *
   * @return \Illuminate\Http\Response
   */
  public function index(Request $request)
  {
    $factory = Factory::where('id', auth()->user()->factory_id)->first();

    // Super factory (factory_id == 0) sees every ticket; everyone else is
    // scoped to their own factory.
    $isSuperFactory = auth()->user()->factory_id !== null && auth()->user()->factory_id == 0;

    // DataTables column index => database column (0 is SL, 5 is chat history, last is actions)
    $columns = [
      1 => 'ticket_number',
      2 => 'topic',
      3 => 'title',
      4 => 'details',
      6 => 'status',
      7 => 'anonymus',
      8 => 'created_at',
      9 => 'updated_at',
    ];

    $limit = $request->input('length');
    $start = $request->input('start');
    $order = $columns[$request->input('order.0.column')] ?? 'created_at';
    $dir   = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
    $searchValue = $request->input('search.value');

    // Build a fresh, factory-scoped base query for each use.
    $baseQuery = function () use ($isSuperFactory) {
      return $isSuperFactory
        ? Ticket::query()
        : Ticket::where('factory_id', auth()->user()->factory_id);
    };

    $applySearch = fn ($query) => $query->search($searchValue);

    $totalData = $baseQuery()->count();

    if (empty($searchValue)) {
      $totalFiltered = $totalData;
      $tickets = $baseQuery()
        ->offset($start)
        ->limit($limit)
        ->orderBy($order, $dir)
        ->get();
    } else {
      $totalFiltered = $applySearch($baseQuery())->count();
      $tickets = $applySearch($baseQuery())
        ->offset($start)
        ->limit($limit)
        ->orderBy($order, $dir)
        ->get();
    }

    // Resolve a usable timezone with a sensible fallback.
    $timezone = $isSuperFactory ? 'Asia/Dhaka' : ($factory->time_zone ?? 'Asia/Dhaka');

    $chatHistory = TicketResponse::historyByTicket($tickets->pluck('id'), $timezone);

    $data = [];
    $sl = 1;
    foreach ($tickets as $ticket) {
      $nestedData = [];
      $nestedData['id'] = $ticket->id;
      $nestedData['ticket_number'] = $ticket->ticket_number;
      $nestedData['encrypted'] = Crypt::encryptString($ticket->id);
      $nestedData['sl'] = $sl;
      $sl++;
      $nestedData['topic'] = $ticket->topic;
      $nestedData['title'] = $ticket->title;
      $nestedData['details'] = $ticket->details;
      $nestedData['chat_history'] = $chatHistory[$ticket->id] ?? null;
      $nestedData['imageUrl'] = $ticket->imageUrl;
      $nestedData['status'] = $ticket->status;
      // Same rule as the chat page: anonymus == 0 hides the employee's identity
      $nestedData['anonymous'] = $ticket->anonymus == 0 ? 'Y' : 'N';
      $nestedData['grievanceDate'] = $ticket->created_at->setTimezone($timezone)->format('Y-m-d H:i:s');
      $nestedData['closedDate'] = ($ticket->status == 'open')
        ? null
        : $ticket->updated_at->setTimezone($timezone)->format('Y-m-d H:i:s');

      $tic = TicketResponse::where('ticket_id', $ticket->id)
        ->orderBy('created_at', 'desc')
        ->first();
      $count = TicketResponse::where('ticket_id', $ticket->id)->count();
      // Guard against tickets that have no responses yet ($tic === null).
      $nestedData['last'] = ($ticket->status == 'open' && $tic && ($tic->from == 'user' || $count == 1)) ? 1 : 0;

      $data[] = $nestedData;
    }

    // Respect per-factory ticket access: hide rows when access is disabled.
    if (!$isSuperFactory && $factory && $factory->ticketAccess == '0') {
      $data = [];
      $totalData = 0;
      $totalFiltered = 0;
    }

    return response()->json([
      'draw' => intval($request->input('draw')),
      'recordsTotal' => intval($totalData),
      'recordsFiltered' => intval($totalFiltered),
      'code' => 200,
      'data' => $data,
    ]);
  }

  /**
   * Show the form for creating a new resource.
   *
   * @return \Illuminate\Http\Response
   */
  public function create()
  {
    //
  }

  /**
   * Store a newly created resource in storage.
   *
   * @param \Illuminate\Http\Request $request
   * @return \Illuminate\Http\Response
   */
  public function store(Request $request)
  {
    $dataID = $request->id;
    // return $request->toArray();
    $imageName = 'ticket.jpg';
    if($request->image){
      $image = $request->image;
      $imageName = time().'.'.$image->getClientOriginalExtension();
      $image->move(public_path('images'), $imageName);
    }

    if ($dataID != -1) {
      $ticket = Ticket::where(['id' => $dataID])->first();
      if($request->image){
        $ticket->imageUrl = $imageName;
      }
      $ticket->title = $request->title;
      $ticket->topic = $request->topic;
      $ticket->details = $request->details;
      $ticket->date =  $request->date;
      $ticket->save();

      // user updated
      return response()->json('Updated');
    } else {
      // create new ticket
      $ticket = new Ticket();
      $ticket->title = $request->title;
      $ticket->topic = $request->topic;
      $ticket->details = $request->details;
      $ticket->imageUrl = $imageName;
      $ticket->factory_id = Auth()->user()->factory_id;
      $ticket->save();

      $responses = new TicketResponse();
      $responses->response = "The Admin will contact you soon!";
      $responses->ticket_id = $ticket->id;
      $responses->from = "admin";
      $responses->save();

      return response()->json('Created');
    }
  }

  /**
   * Display the specified resource.
   *
   * @param int $id
   * @return \Illuminate\Http\Response
   */
  public function show($id)
  {
    //
  }

  /**
   * Show the form for editing the specified resource.
   *
   * @param int $id
   * @return \Illuminate\Http\Response
   */
  public function edit($id): JsonResponse
  {
    $data = Ticket::findOrFail($id);
    return response()->json($data);
  }

  /**
   * Update the specified resource in storage.
   *
   * @param \Illuminate\Http\Request $request
   * @param int $id
   * @return \Illuminate\Http\Response
   */
  public function update(Request $request, $id)
  {
  }

  /**
   * Remove the specified resource from storage.
   *
   * @param int $id
   * @return \Illuminate\Http\Response
   */
  public function destroy($id)
  {
    Ticket::where('id', $id)->delete();
  }

  public function export(Request $request)
  {
      return Excel::download(new GrievanceExport($request->input('search')), 'grievances.xlsx');
  }
}
