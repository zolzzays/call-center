<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Notifications\Concerns\InApp;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** Илгээгчид дуудлага хаагдсан, хойшлогдсон эсвэл буцаагдсаныг мэйлээр мэдэгдэнэ */
class TicketStatusChanged extends Notification
{
    use InApp, Queueable;

    public function __construct(public Ticket $ticket) {}

    public function toMail(object $notifiable): MailMessage
    {
        $ticket = $this->ticket->loadMissing(['assignee', 'coAssignee', 'handler']);
        $closed = $ticket->isClosed();
        $returned = $ticket->isReturned();
        $what = $this->what();

        $mail = (new MailMessage)
            ->subject("№{$ticket->number} — {$what}")
            ->greeting("Сайн байна уу, {$notifiable->name}!")
            ->line("Таны илгээсэн №{$ticket->number} {$ticket->typeLabel()} {$what}.");

        if ($closed) {
            $mail->line('**Шийдвэрлэсэн байдал:** '.Str::limit((string) $ticket->resolution, 1000));
        } elseif ($returned) {
            $reason = $ticket->activities()->where('action', 'returned')->latest('id')->value('note');
            $mail->line('**Шалтгаан:** '.Str::limit((string) $reason, 1000))
                ->line('Хүсэлтийн хуудсанд орж тодруулгаа бичээд дахин илгээнэ үү.');
        } else {
            $reason = $ticket->activities()->where('action', 'postponed')->latest('id')->value('note');
            $mail->line('**Шинэ хугацаа:** '.$ticket->postponed_until?->format('Y-m-d H:i'))
                ->line('**Шалтгаан:** '.Str::limit((string) $reason, 1000));
        }

        return $mail
            ->line('**Гүйцэтгэгч:** '.($ticket->assigneeDisplay() ?: '—'))
            ->action('Дуудлагыг харах', route('tickets.show', $ticket))
            ->salutation('Диспетчерийн үндэсний төв');
    }

    private function what(): string
    {
        return match (true) {
            $this->ticket->isClosed() => 'шийдвэрлэгдэж хаагдлаа',
            $this->ticket->isReturned() => 'тодруулга авахаар танд буцаагдлаа',
            default => 'хойшлогдлоо',
        };
    }

    public function toArray(object $notifiable): array
    {
        $ticket = $this->ticket;

        return [
            'kind' => 'ticket',
            'title' => "№{$ticket->number} — {$this->what()}",
            'body' => $ticket->isClosed() ? Str::limit((string) $ticket->resolution, 140) : $ticket->typeLabel(),
            'url' => route('tickets.show', $ticket),
        ];
    }
}
