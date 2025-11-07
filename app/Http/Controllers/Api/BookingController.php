<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Models\Ticket;
use App\Models\Booking;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class BookingController extends Controller
{
    /**
     * Create a booking for a ticket.
     */
    public function store(Request $r, $ticketId)
    {
        $ticket = Ticket::find($ticketId);
        if (! $ticket) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Ticket not found.'
            ], Response::HTTP_NOT_FOUND);
        }

        $data = $r->validate([
            'quantity' => 'required|integer|min:1'
        ]);

        try {
            $booking = DB::transaction(function () use ($r, $ticket, $data) {
                // reload the ticket row for latest quantity
                $ticket->refresh();

                if ($ticket->quantity < $data['quantity']) {
                    throw new \RuntimeException('Not enough tickets');
                }

                // create booking
                $booking = Booking::create([
                    'user_id'   => $r->user()->id,
                    'ticket_id' => $ticket->id,
                    'quantity'  => $data['quantity'],
                    'status'    => 'pending',
                ]);

                // decrement available tickets
                $ticket->decrement('quantity', $data['quantity']);

                return $booking;
            }, 5); // retry attempts for transaction
        } catch (\RuntimeException $ex) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Not enough tickets available.'
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $ex) {
            // unexpected error
            return response()->json([
                'status'  => 'error',
                'message' => 'Could not create booking. Please try again.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Booking created successfully.',
            'data'    => $booking
        ], Response::HTTP_CREATED);
    }

    /**
     * List bookings for the authenticated user.
     */
    public function index(Request $r)
    {
        $bookings = $r->user()->bookings()->with('ticket.event')->get();

        return response()->json([
            'status'  => 'success',
            'message' => 'Bookings retrieved.',
            'data'    => $bookings
        ], Response::HTTP_OK);
    }

    /**
     * Cancel a booking (only owner can cancel).
     */
    public function cancel(Request $r, $id)
    {
        $booking = Booking::with('ticket')->find($id);
        if (! $booking) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Booking not found.'
            ], Response::HTTP_NOT_FOUND);
        }

        // ensure booking belongs to current user
        if ($booking->user_id !== $r->user()->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'You are not authorized to cancel this booking.'
            ], Response::HTTP_FORBIDDEN);
        }

        if ($booking->status === 'cancelled') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Booking already cancelled.'
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            DB::transaction(function () use ($booking) {
                $booking->update(['status' => 'cancelled']);

                // return tickets back to pool (only if booking had decreased quantity before)
                if ($booking->ticket) {
                    $booking->ticket->increment('quantity', $booking->quantity);
                }
            });
        } catch (\Throwable $ex) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Could not cancel booking. Please try again.'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Booking cancelled successfully.',
            'data'    => $booking->fresh()
        ], Response::HTTP_OK);
    }
}