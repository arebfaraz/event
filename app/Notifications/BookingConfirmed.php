<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use App\Models\Booking;

class BookingConfirmed extends Notification implements ShouldQueue
{
    use Queueable;

    protected $booking;

    public function __construct(Booking $booking)
    {
        $this->booking = $booking;
    }

    public function via($notifiable)
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Booking Confirmed')
            ->line("Your booking #{$this->booking->id} is confirmed.")
            ->line("Event: {$this->booking->ticket->event->title}")
            ->line("Tickets: {$this->booking->quantity}");
    }

    public function toArray($notifiable)
    {
        return [
            'booking_id' => $this->booking->id,
            'event' => $this->booking->ticket->event->title,
        ];
    }
}
