<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Notifications\Concerns\InApp;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Гүйцэтгэгчид шинэ дуудлага хуваарилагдсаныг мэйлээр мэдэгдэнэ */
class TicketAssigned extends Notification
{
    use InApp, Queueable;

    public function __construct(public Ticket $ticket) {}

    public function toMail(object $notifiable): MailMessage
    {
        $ticket = $this->ticket->loadMissing(['user.department', 'repairType', 'repairCategory', 'assignee', 'coAssignee']);

        $category = $ticket->repairType?->name
            .($ticket->repairCategory ? ' / '.$ticket->repairCategory->name : '');

        return (new MailMessage)
            ->subject("[{$ticket->urgencyLabel()}] №{$ticket->number} — {$ticket->typeLabel()}")
            ->greeting("Сайн байна уу, {$notifiable->name}!")
            ->line('Танд шинэ дуудлага хуваарилагдлаа.')
            ->line("**Дугаар:** №{$ticket->number}")
            ->line("**Төрөл:** {$ticket->typeLabel()}")
            ->line("**Ангилал:** {$category}")
            ->line("**Яаралтай байдал:** {$ticket->urgencyLabel()}")
            ->line('**Илгээгч:** '.$ticket->user?->name.($ticket->user?->department ? ' ('.$ticket->user->department->name.')' : ''))
            ->line('**Тайлбар:** '.\Illuminate\Support\Str::limit($ticket->description, 500))
            ->lineIf($ticket->co_assignee_id !== null, '**Гүйцэтгэгчид:** '.$ticket->assigneeNames().' (хамтран хариуцна)')
            ->action('Дуудлагыг харах', route('tickets.show', $ticket))
            ->salutation('Диспетчерийн үндэсний төв');
    }

    public function toArray(object $notifiable): array
    {
        $ticket = $this->ticket->loadMissing('user');

        return [
            'kind' => 'ticket',
            'title' => "№{$ticket->number} — танд шинэ {$ticket->typeLabel()} хуваарилагдлаа",
            'body' => '['.$ticket->urgencyLabel().'] '.$ticket->user?->name.': '.\Illuminate\Support\Str::limit($ticket->description, 140),
            'url' => route('tickets.show', $ticket),
        ];
    }
}
