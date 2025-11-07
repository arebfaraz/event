<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Notifications\BookingConfirmed;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PaymentController extends Controller
{
    protected $ps;

    public function __construct(PaymentService $ps)
    {
        $this->ps = $ps;
    }

    /**
     * Process payment for a booking.
     *
     * Optional query/body param: force = 'success'|'failed' (useful for tests)
     */
    public function pay(Request $r, $bookingId)
    {
        $booking = Booking::with('ticket.event', 'user')->find($bookingId);

        if (! $booking) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Booking not found.'
            ], Response::HTTP_NOT_FOUND);
        }

        // Ensure the authenticated user owns this booking
        $user = $r->user();
        if ($booking->user_id !== $user->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'You are not authorized to pay for this booking.'
            ], Response::HTTP_FORBIDDEN);
        }

        // Prevent paying an already confirmed booking
        if ($booking->status === 'confirmed') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Booking is already confirmed.'
            ], Response::HTTP_BAD_REQUEST);
        }

        $amount = $booking->ticket->price * $booking->quantity;

        try {
            // process payment (PaymentService simulates)
            $payment = $this->ps->process($booking, $amount, $r->get('force'));

            // on success, notify (queued) and return success
            if ($payment->status === 'success') {
                // queued notification
                $booking->user->notify(new BookingConfirmed($booking));
            }

            return response()->json([
                'status'  => 'success',
                'message' => 'Payment processed.',
                'data'    => $payment
            ], Response::HTTP_OK);
        } catch (Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Payment processing failed. Please try again later.'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Show payment details.
     */
    public function show(Request $r, $id)
    {
        $payment = Payment::with('booking')->find($id);

        if (! $payment) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Payment not found.'
            ], Response::HTTP_NOT_FOUND);
        }

        $user = $r->user();
        if ($user && $payment->booking && $payment->booking->user_id !== $user->id && $user->role !== 'admin') {
            return response()->json([
                'status'  => 'error',
                'message' => 'You are not authorized to view this payment.'
            ], Response::HTTP_FORBIDDEN);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Payment retrieved.',
            'data'    => $payment
        ], Response::HTTP_OK);
    }
}