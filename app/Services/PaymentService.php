<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;

class PaymentService
{
    // simulate payment, randomly success/failure but allow forcing via $force param
    public function process(Booking $booking, float $amount, string $force = null): Payment
    {
        $status = 'failed';
        if ($force === 'success') $status = 'success';
        elseif ($force === 'failed') $status = 'failed';
        else {
            // naive simulation: 80% success
            $status = rand(1, 100) <= 80 ? 'success' : 'failed';
        }

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'amount' => $amount,
            'status' => $status
        ]);

        // if success, mark booking confirmed
        if ($status === 'success') {
            $booking->update(['status' => 'confirmed']);
        }

        return $payment;
    }
}
