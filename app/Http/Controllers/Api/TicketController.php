<?php

namespace App\Http\Controllers\Api;

use App\Enums\Priority;
use App\Enums\ResolutionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\Ticket\ChangePriorityRequest;
use App\Http\Requests\Ticket\ClaimTicketRequest;
use App\Http\Requests\Ticket\RateTicketRequest;
use App\Http\Requests\Ticket\ReleaseTicketRequest;
use App\Http\Requests\Ticket\ReopenTicketRequest;
use App\Http\Requests\Ticket\ResolveTicketRequest;
use App\Http\Requests\Ticket\StoreTicketCommentRequest;
use App\Http\Requests\Ticket\TransferTicketRequest;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

    public function index(Request $request): JsonResponse
    {
        $tickets = $this->tickets->filtered($request->user(), $request->only([
            'q', 'status', 'priority', 'category_id', 'sla', 'assignee', 'sort',
        ]));

        return response()->json([
            'data' => TicketResource::collection($tickets->items()),
            'meta' => [
                'current_page' => $tickets->currentPage(),
                'last_page' => $tickets->lastPage(),
                'per_page' => $tickets->perPage(),
                'total' => $tickets->total(),
            ],
        ]);
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        $ticket = $this->tickets->create($request->user(), $request->validated());

        foreach ($request->file('photos', []) as $photo) {
            $path = $photo->store("tickets/{$ticket->id}", 'local');

            $this->tickets->attach(
                $ticket,
                $path,
                $photo->getClientOriginalName(),
                (int) $photo->getSize(),
                $photo->getMimeType(),
            );
        }

        $ticket->load(['reporter', 'category', 'location', 'assignee', 'attachments']);

        return response()->json([
            'message' => 'Tiket berhasil dibuat.',
            'data' => new TicketResource($ticket),
        ], 201);
    }

    public function show(Request $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('view', $ticket);

        $ticket->load([
            'reporter', 'category', 'location', 'assignee', 'attachments',
            'comments.user', 'histories.user',
        ]);

        return response()->json(['data' => new TicketResource($ticket)]);
    }

    public function claim(ClaimTicketRequest $request, Ticket $ticket): JsonResponse
    {
        return $this->transitionResponse(
            $this->tickets->claim($ticket, $request->user(), (int) $request->validated('version')),
            'Tiket berhasil diambil.',
        );
    }

    public function release(ReleaseTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $data = $request->validated();

        return $this->transitionResponse(
            $this->tickets->release($ticket, $request->user(), (int) $data['version'], $data['reason']),
            'Tiket dilepas.',
        );
    }

    public function transfer(TransferTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $data = $request->validated();

        $target = User::query()->findOrFail($data['assignee_id']);

        return $this->transitionResponse(
            $this->tickets->transfer($ticket, $request->user(), (int) $data['version'], $target, $data['reason']),
            "Tiket dialihkan kepada {$target->name}.",
        );
    }

    public function resolve(ResolveTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $data = $request->validated();

        return $this->transitionResponse(
            $this->tickets->resolve(
                $ticket,
                $request->user(),
                (int) $data['version'],
                ResolutionType::from($data['resolution_type']),
                $data['note'],
            ),
            'Tiket ditandai selesai.',
        );
    }

    public function reopen(ReopenTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $data = $request->validated();

        return $this->transitionResponse(
            $this->tickets->reopen($ticket, $request->user(), (int) $data['version'], $data['reason']),
            'Tiket dibuka ulang.',
        );
    }

    public function priority(ChangePriorityRequest $request, Ticket $ticket): JsonResponse
    {
        $data = $request->validated();

        return $this->transitionResponse(
            $this->tickets->changePriority(
                $ticket,
                $request->user(),
                (int) $data['version'],
                Priority::from($data['priority']),
            ),
            'Prioritas diperbarui dan SLA dihitung ulang.',
        );
    }

    public function comment(StoreTicketCommentRequest $request, Ticket $ticket): JsonResponse
    {
        $comment = $this->tickets->comment($ticket, $request->user(), $request->validated('body'));

        return response()->json([
            'message' => 'Komentar ditambahkan.',
            'data' => [
                'id' => $comment->id,
                'body' => $comment->body,
                'user' => ['id' => $request->user()->id, 'name' => $request->user()->name],
                'created_at' => $comment->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function rate(RateTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $data = $request->validated();

        return $this->transitionResponse(
            $this->tickets->rate(
                $ticket,
                $request->user(),
                (int) $data['version'],
                (int) $data['rating'],
                $data['review'] ?? null,
            ),
            'Rating tersimpan.',
        );
    }

    public function histories(Request $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('view', $ticket);

        $histories = $ticket->histories()->with('user')->paginate(25);

        return response()->json([
            'data' => $histories->getCollection()->map(fn ($history) => [
                'id' => $history->id,
                'action' => $history->action,
                'note' => $history->note,
                'from_status' => $history->from_status,
                'to_status' => $history->to_status,
                'from_version' => $history->from_version,
                'to_version' => $history->to_version,
                'user' => $history->user?->name,
                'ip_address' => $history->ip_address,
                'created_at' => $history->created_at?->toIso8601String(),
            ]),
            'meta' => [
                'current_page' => $histories->currentPage(),
                'last_page' => $histories->lastPage(),
                'total' => $histories->total(),
            ],
        ]);
    }

    private function transitionResponse(Ticket $ticket, string $message): JsonResponse
    {
        $ticket->load(['reporter', 'category', 'location', 'assignee']);

        return response()->json([
            'message' => $message,
            'data' => new TicketResource($ticket),
        ]);
    }
}
