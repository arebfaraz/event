<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1️⃣ Create fixed admin user
        $admin1 = User::create([
            'name' => 'Admin User 1',
            'email' => 'admin1@example.com',
            'password' => Hash::make('12345678'), // default password
            'phone' => '9999999999',
            'role' => 'admin',
        ]);
        $admin2 = User::create([
            'name' => 'Admin User 2',
            'email' => 'admin2@example.com',
            'password' => Hash::make('12345678'), // default password
            'phone' => '8888888888',
            'role' => 'admin',
        ]);

        // 2️⃣ Create fixed organizers
        $organizers = collect([
            User::create([
                'name' => 'Organizer One',
                'email' => 'organizer1@example.com',
                'password' => Hash::make('12345678'),
                'phone' => '8888888888',
                'role' => 'organizer',
            ]),
            User::create([
                'name' => 'Organizer Two',
                'email' => 'organizer2@example.com',
                'password' => Hash::make('12345678'),
                'phone' => '7777777777',
                'role' => 'organizer',
            ]),
            User::create([
                'name' => 'Organizer Three',
                'email' => 'organizer3@example.com',
                'password' => Hash::make('12345678'),
                'phone' => '6666666666',
                'role' => 'organizer',
            ]),
        ]);

        // 3️⃣ Create random customers using factory
        $customers = User::factory()->count(10)->create();

        // 4️⃣ Create events (5 total), each by random organizer
        $events = collect();
        for ($i = 0; $i < 5; $i++) {
            $org = $organizers->random();
            $events->push(Event::factory()->create([
                'created_by' => $org->id,
            ]));
        }

        // 5️⃣ Create 3 tickets per event (~15 total)
        foreach ($events as $event) {
            Ticket::factory()->count(3)->create([
                'event_id' => $event->id,
            ]);
        }

        // 6️⃣ Create 20 random bookings + payments
        $tickets = Ticket::all();
        for ($i = 0; $i < 20; $i++) {
            $ticket = $tickets->random();
            $customer = $customers->random();

            $booking = Booking::create([
                'user_id' => $customer->id,
                'ticket_id' => $ticket->id,
                'quantity' => 1,
                'status' => (rand(1, 100) <= 70) ? 'confirmed' : 'pending',
            ]);

            Payment::create([
                'booking_id' => $booking->id,
                'amount' => $ticket->price * $booking->quantity,
                'status' => ($booking->status === 'confirmed') ? 'success' : 'failed',
            ]);
        }
    }
}
