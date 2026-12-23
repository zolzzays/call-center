<?php

namespace App\Notifications\Concerns;

/**
 * Мэдэгдэл системийн хонхонд (notifications хүснэгт) үргэлж хадгалагдана,
 * и-мэйл бүртгэлтэй хэрэглэгчид мэйлээр давхар очно.
 * Класс бүр toArray()-д kind, title, body, url буцаана.
 */
trait InApp
{
    public function via(object $notifiable): array
    {
        return filled($notifiable->email ?? null) ? ['database', 'mail'] : ['database'];
    }
}
