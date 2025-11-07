<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use App\Models\User;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\Booking;

class TicketBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_book_ticket_and_quantity_decrements()
    {
        // create organizer and event
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->create(['created_by' => $organizer->id]);

        // create a ticket with quantity 10
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'quantity' => 10,
            'price' => 100.00,
        ]);

        // create a customer and authenticate via Sanctum
        $customer = User::factory()->create(); // default factory role should be 'customer'
        Sanctum::actingAs($customer, [], 'sanctum');

        // book 2 tickets
        $response = $this->postJson("/api/tickets/{$ticket->id}/bookings", [
            'quantity' => 2,
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'status',
                'message',
                'data' // contains booking model
            ]);

        // verify booking exists in database
        $this->assertDatabaseHas('bookings', [
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
            'quantity' => 2,
            'status' => 'pending'
        ]);

        // verify ticket quantity decremented (10 - 2 = 8)
        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'quantity' => 8
        ]);

        // verify returned booking data matches DB (optional deeper check)
        $bookingData = $response->json('data');
        $this->assertEquals($customer->id, $bookingData['user_id']);
        $this->assertEquals($ticket->id, $bookingData['ticket_id']);
        $this->assertEquals(2, $bookingData['quantity']);
    }

    public function test_cannot_book_more_than_available_tickets()
    {
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->create(['created_by' => $organizer->id]);

        // ticket quantity only 3
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'quantity' => 3,
            'price' => 50.00,
        ]);

        $customer = User::factory()->create();
        Sanctum::actingAs($customer, [], 'sanctum');

        // attempt to book 5 (more than available)
        $response = $this->postJson("/api/tickets/{$ticket->id}/bookings", [
            'quantity' => 5,
        ]);

        $response->assertStatus(422)
            ->assertJsonFragment([
                'status' => 'error',
                'message' => 'Not enough tickets available.'
            ]);

        // ensure no booking was created and ticket quantity unchanged
        $this->assertDatabaseMissing('bookings', [
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
        ]);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'quantity' => 3
        ]);
    }

    public function test_unauthenticated_user_cannot_book()
    {
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->create(['created_by' => $organizer->id]);

        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'quantity' => 5,
            'price' => 25.00,
        ]);

        // no authentication
        $response = $this->postJson("/api/tickets/{$ticket->id}/bookings", [
            'quantity' => 1,
        ]);

        $response->assertStatus(401); // unauthorized
        $this->assertDatabaseMissing('bookings', [
            'ticket_id' => $ticket->id,
        ]);
    }
}