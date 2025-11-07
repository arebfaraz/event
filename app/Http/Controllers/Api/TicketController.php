<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Models\Event;
use App\Models\Ticket;
use App\Http\Controllers\Controller;

class TicketController extends Controller
{
    /**
     * Store a newly created ticket for an event.
     */
    public function store(Request $r, $eventId)
    {
        $event = Event::find($eventId);
        if (!$event) {
            return response()->json([
                'status' => 'error',
                'message' => 'Event not found.'
            ], 404);
        }

        if ($event->created_by !== $r->user()->id && $r->user()->role !== 'admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'You are not authorized to add tickets for this event.'
            ], 403);
        }

        $data = $r->validate([
            'type' => 'required|string|max:100',
            'price' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:1',
        ]);

        $data['event_id'] = $event->id;
        $ticket = Ticket::create($data);

        return response()->json([
            'status' => 'success',
            'message' => 'Ticket created successfully.',
            'data' => $ticket
        ], 201);
    }

    /**
     * Update an existing ticket.
     */
    public function update(Request $r, $id)
    {
        $ticket = Ticket::find($id);
        if (!$ticket) {
            return response()->json([
                'status' => 'error',
                'message' => 'Ticket not found.'
            ], 404);
        }

        if ($ticket->event->created_by !== $r->user()->id && $r->user()->role !== 'admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'You are not authorized to update this ticket.'
            ], 403);
        }

        $data = $r->validate([
            'type' => 'sometimes|string|max:100',
            'price' => 'sometimes|numeric|min:0',
            'quantity' => 'sometimes|integer|min:1',
        ]);

        $ticket->update($data);

        return response()->json([
            'status' => 'success',
            'message' => 'Ticket updated successfully.',
            'data' => $ticket
        ], 200);
    }

    /**
     * Delete a ticket.
     */
    public function destroy(Request $r, $id)
    {
        $ticket = Ticket::find($id);
        if (!$ticket) {
            return response()->json([
                'status' => 'error',
                'message' => 'Ticket not found.'
            ], 404);
        }

        if ($ticket->event->created_by !== $r->user()->id && $r->user()->role !== 'admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'You are not authorized to delete this ticket.'
            ], 403);
        }

        $ticket->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Ticket deleted successfully.'
        ], 200);
    }
}