<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Models\Event;
use Illuminate\Support\Facades\Cache;
use App\Http\Controllers\Controller;

class EventController extends Controller
{
    /**
     * List events (cached, paginated).
     */
    public function index(Request $r)
    {
        $page = $r->get('page', 1);
        $cacheKey = "events:" . md5(json_encode($r->all())) . ":page:{$page}";

        $events = Cache::remember($cacheKey, 60, function () use ($r) {
            $q = Event::query()->with('tickets')
                ->searchByTitle($r->get('search'))
                ->filterByDate($r->get('from'), $r->get('to'));

            if ($loc = $r->get('location')) {
                $q->where('location', 'like', "%{$loc}%");
            }

            return $q->paginate(10);
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Events retrieved.',
            'data'    => $events->items(),
            'meta'    => [
                'current_page' => $events->currentPage(),
                'per_page'     => $events->perPage(),
                'total'        => $events->total(),
                'last_page'    => $events->lastPage(),
            ],
        ], 200);
    }

    /**
     * Show a single event with tickets.
     */
    public function show($id)
    {
        $event = Event::with('tickets')->find($id);

        if (! $event) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Event not found.'
            ], 404);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Event retrieved.',
            'data'    => $event
        ], 200);
    }

    /**
     * Create a new event (organizer or admin).
     */
    public function store(Request $r)
    {
        $user = $r->user();
        if (! $user || ! in_array($user->role, ['organizer', 'admin'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'You are not authorized to create events.'
            ], 403);
        }

        $data = $r->validate([
            'title'       => 'required|max:255',
            'date'        => 'required|date|after:today',
            'description' => 'required',
            'location'    => 'required',
        ]);

        $data['created_by'] = $user->id;

        $event = Event::create($data);

        return response()->json([
            'status'  => 'success',
            'message' => 'Event created successfully.',
            'data'    => $event
        ], 201);
    }

    /**
     * Update an existing event.
     */
    public function update(Request $r, $id)
    {
        $event = Event::find($id);
        if (! $event) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Event not found.'
            ], 404);
        }

        $user = $r->user();
        if ($event->created_by !== $user->id && $user->role !== 'admin') {
            return response()->json([
                'status'  => 'error',
                'message' => 'You are not authorized to update this event.'
            ], 403);
        }

        $data = $r->validate([
            'title'       => 'sometimes|string|max:255',
            'date'        => 'sometimes|date|after:today',
            'description' => 'sometimes|string',
            'location'    => 'sometimes|string',
        ]);

        $event->update($data);

        return response()->json([
            'status'  => 'success',
            'message' => 'Event updated successfully.',
            'data'    => $event
        ], 200);
    }

    /**
     * Delete an event.
     */
    public function destroy(Request $r, $id)
    {
        $event = Event::find($id);
        if (! $event) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Event not found.'
            ], 404);
        }

        $user = $r->user();
        if ($event->created_by !== $user->id && $user->role !== 'admin') {
            return response()->json([
                'status'  => 'error',
                'message' => 'You are not authorized to delete this event.'
            ], 403);
        }

        $event->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Event deleted successfully.'
        ], 200);
    }

    // (kept for backward compatibility if other code relies on it)
    protected function authorizeOrganizer($user)
    {
        if (! in_array($user->role, ['organizer', 'admin'])) {
            abort(403);
        }
    }
}