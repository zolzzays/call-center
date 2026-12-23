<?php

namespace App\Notifications;

use App\Models\AccessRequest;
use App\Notifications\Concerns\InApp;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/** МАБ-ын инженерт: тогтмол хяналтын хугацаа хэтэрсэн идэвхтэй эрхүүдийг шалгах сануулга (журмын 7.2) */
class AccessReviewDigest extends Notification
{
    use InApp, Queueable;

    /** @param  Collection<int, AccessRequest>  $requests */
    public function __construct(public Collection $requests) {}

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('МАБ — '.$this->requests->count().' эрхийн тогтмол хяналтын хугацаа хэтэрсэн')
            ->greeting("Сайн байна уу, {$notifiable->name}!")
            ->line('Дараах идэвхтэй хандах эрхүүдийн тогтмол хяналтын хугацаа (энгийн эрх хагас жил, админ/давуу эрх улирал) хэтэрсэн байна. Шаардлагагүй бол түдгэлзүүлж эсвэл цуцалж, зохистой ашиглагдаж байвал «Хянасан» гэж тэмдэглэнэ үү.');

        foreach ($this->requests->take(30) as $r) {
            $mail->line("• {$r->number} — {$r->user?->name} · {$r->system} · {$r->accessTypeLabel()} · ID: ".($r->account_id ?? '—'));
        }

        return $mail
            ->action('Хяналт, аудит', route('access-requests.audit'))
            ->salutation('Диспетчерийн үндэсний төв');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'access',
            'title' => 'МАБ — '.$this->requests->count().' эрхийн тогтмол хяналтын хугацаа хэтэрсэн',
            'body' => 'Шаардлагагүй эрхийг түдгэлзүүлж эсвэл цуцалж, бусдыг «Хянасан» гэж тэмдэглэнэ үү.',
            'url' => route('access-requests.audit'),
        ];
    }
}
