<?php

namespace App\Http\Resources;

use App\Models\Ticket;
use App\Support\SlaStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Ticket
 */
class TicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $sla = SlaStatus::for($this->resource);

        return [
            'id' => $this->id,
            'code' => $this->code,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'priority' => $this->priority->value,
            'priority_label' => $this->priority->label(),
            'version' => $this->version,
            'reporter' => $this->whenLoaded('reporter', fn () => [
                'id' => $this->reporter->id,
                'name' => $this->reporter->name,
                'nim' => $this->reporter->nim,
            ]),
            'assignee' => $this->whenLoaded('assignee', fn () => $this->assignee ? [
                'id' => $this->assignee->id,
                'name' => $this->assignee->name,
            ] : null),
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'group' => $this->category->group->value,
            ]),
            'location' => $this->whenLoaded('location', fn () => [
                'id' => $this->location->id,
                'building' => $this->location->building,
                'room' => $this->location->room,
                'label' => $this->location->label(),
            ]),
            'response_due_at' => $this->response_due_at?->toIso8601String(),
            'resolution_due_at' => $this->resolution_due_at?->toIso8601String(),
            'responded_at' => $this->responded_at?->toIso8601String(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'reopened_at' => $this->reopened_at?->toIso8601String(),
            'resolution_type' => $this->resolution_type?->value,
            'resolution_note' => $this->resolution_note,
            'rating' => $this->rating,
            'review' => $this->review,
            'sla' => [
                'state' => $sla['state'],
                'label' => $sla['label'],
                'percent' => $sla['percent'],
            ],
            'attachments' => $this->whenLoaded('attachments', fn () => $this->attachments->map(fn ($file) => [
                'id' => $file->id,
                'original_name' => $file->original_name,
                'size' => $file->size,
                'mime_type' => $file->mime_type,
                'url' => route('attachments.download', [$this->id, $file->id]),
            ])),
            'comments' => $this->whenLoaded('comments', fn () => $this->comments->map(fn ($comment) => [
                'id' => $comment->id,
                'body' => $comment->body,
                'user' => ['id' => $comment->user->id, 'name' => $comment->user->name],
                'created_at' => $comment->created_at?->toIso8601String(),
            ])),
            'histories' => $this->whenLoaded('histories', fn () => $this->histories->map(fn ($history) => [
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
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
