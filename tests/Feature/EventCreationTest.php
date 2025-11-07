<?php

use App\Models\User;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

describe('Event Creation', function () {
    beforeEach(function () {
        $this->eventData = [
            'title' => 'Test Event',
            'date' => now()->addDays(7)->format('Y-m-d H:i:s'),
            'description' => 'This is a test event description',
            'location' => 'Test Location',
        ];
    });

    it('allows organizer to create an event', function () {
        $organizer = User::factory()->create(['role' => 'organizer']);
        Sanctum::actingAs($organizer);

        $response = $this->postJson('/api/events', $this->eventData);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'message' => 'Event created successfully.',
            ])
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'date',
                    'description',
                    'location',
                    'created_by',
                    'created_at',
                    'updated_at',
                ]
            ]);

        $this->assertDatabaseHas('events', [
            'title' => 'Test Event',
            'description' => 'This is a test event description',
            'location' => 'Test Location',
            'created_by' => $organizer->id,
        ]);
    });

    it('allows admin to create an event', function () {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/events', $this->eventData);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'message' => 'Event created successfully.',
            ]);

        $this->assertDatabaseHas('events', [
            'title' => 'Test Event',
            'created_by' => $admin->id,
        ]);
    });

    it('prevents regular user from creating events', function () {
        $user = User::factory()->create(['role' => 'customer']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/events', $this->eventData);

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Forbidden',
            ]);

        $this->assertDatabaseMissing('events', [
            'title' => 'Test Event',
        ]);
    });

    it('prevents unauthenticated user from creating events', function () {
        $response = $this->postJson('/api/events', $this->eventData);

        $response->assertStatus(401);
    });

    it('requires title for event creation', function () {
        $organizer = User::factory()->create(['role' => 'organizer']);
        Sanctum::actingAs($organizer);

        $data = $this->eventData;
        unset($data['title']);

        $response = $this->postJson('/api/events', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    });

    it('requires date for event creation', function () {
        $organizer = User::factory()->create(['role' => 'organizer']);
        Sanctum::actingAs($organizer);

        $data = $this->eventData;
        unset($data['date']);

        $response = $this->postJson('/api/events', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['date']);
    });

    it('requires date to be after today', function () {
        $organizer = User::factory()->create(['role' => 'organizer']);
        Sanctum::actingAs($organizer);

        $data = $this->eventData;
        $data['date'] = now()->subDays(1)->format('Y-m-d H:i:s');

        $response = $this->postJson('/api/events', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['date']);
    });

    it('requires description for event creation', function () {
        $organizer = User::factory()->create(['role' => 'organizer']);
        Sanctum::actingAs($organizer);

        $data = $this->eventData;
        unset($data['description']);

        $response = $this->postJson('/api/events', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['description']);
    });

    it('requires location for event creation', function () {
        $organizer = User::factory()->create(['role' => 'organizer']);
        Sanctum::actingAs($organizer);

        $data = $this->eventData;
        unset($data['location']);

        $response = $this->postJson('/api/events', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['location']);
    });

    it('limits title to 255 characters', function () {
        $organizer = User::factory()->create(['role' => 'organizer']);
        Sanctum::actingAs($organizer);

        $data = $this->eventData;
        $data['title'] = str_repeat('a', 256);

        $response = $this->postJson('/api/events', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    });

    it('successfully creates event with valid future date', function () {
        $organizer = User::factory()->create(['role' => 'organizer']);
        Sanctum::actingAs($organizer);

        $data = $this->eventData;
        $data['date'] = now()->addDays(30)->format('Y-m-d H:i:s');

        $response = $this->postJson('/api/events', $data);

        $response->assertStatus(201);
        $this->assertDatabaseHas('events', [
            'title' => 'Test Event',
            'created_by' => $organizer->id,
        ]);
    });

    it('correctly assigns created_by to authenticated user', function () {
        $organizer = User::factory()->create(['role' => 'organizer']);
        Sanctum::actingAs($organizer);

        $response = $this->postJson('/api/events', $this->eventData);

        $response->assertStatus(201);

        $event = Event::first();
        expect($event->created_by)->toBe($organizer->id);
    });
});