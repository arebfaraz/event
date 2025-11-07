<?php

namespace Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\PaymentService;
use App\Models\User;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\Booking;
use App\Models\Payment;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function createBooking(float $price = 100.00): Booking
    {
        // create minimal data required for a booking
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'price' => $price,
            'quantity' => 10,
        ]);

        $customer = User::factory()->create();

        // create booking (status pending by default)
        return Booking::create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
            'quantity' => 1,
            'status' => 'pending',
        ]);
    }

    public function test_process_forced_success_creates_payment_and_confirms_booking()
    {
        $booking = $this->createBooking(150.50);
        $service = new PaymentService();

        $payment = $service->process($booking, 150.50, 'success');

        // returned instance
        $this->assertInstanceOf(Payment::class, $payment);

        // payment persisted with correct values
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'booking_id' => $booking->id,
            'amount' => 150.50,
            'status' => 'success',
        ]);

        // booking must be updated to confirmed
        $this->assertEquals('confirmed', $booking->fresh()->status);
    }

    public function test_process_forced_failed_creates_payment_and_does_not_confirm_booking()
    {
        $booking = $this->createBooking(99.99);
        $service = new PaymentService();

        $payment = $service->process($booking, 99.99, 'failed');

        // returned instance
        $this->assertInstanceOf(Payment::class, $payment);

        // payment persisted with failed status
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'booking_id' => $booking->id,
            'amount' => 99.99,
            'status' => 'failed',
        ]);

        // booking must remain in its previous state (pending)
        $this->assertEquals('pending', $booking->fresh()->status);
    }
}