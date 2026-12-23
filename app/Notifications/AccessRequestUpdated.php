<?php

namespace App\Notifications;

use App\Models\AccessRequest;
use App\Notifications\Concerns\InApp;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * МАБ-ын хандах эрхийн хүсэлтийн мэйл.
 * Батлагчид: pending. Систем хариуцсан ажилтанд: grant (гүйцэтгэх), disable (системээс хаах).
 * Хүсэгчид: approved, rejected (буцаасан/татгалзсан), granted (ID, олгосон эрх, заавар), executed (бусад гүйцэтгэл),
 * suspended, revoked, expired, password (нууц үг солих).
 */
class AccessRequestUpdated extends Notification
{
    use InApp, Queueable;

    public function __construct(public AccessRequest $request, public string $event) {}

    public function toMail(object $notifiable): MailMessage
    {
        $r = $this->request->loadMissing(['user.department', 'steps', 'modules.parent', 'accessType', 'requestType']);
        $last = $r->steps->last();

        [$subject, $intro] = $this->headline();

        $mail = (new MailMessage)
            ->subject("{$r->number} — {$subject}")
            ->greeting("Сайн байна уу, {$notifiable->name}!")
            ->line($intro)
            ->line("**Дугаар:** {$r->number}")
            ->line('**Хэрэглэгч:** '.$r->user?->name.($r->user?->department ? ' ('.$r->user->department->name.')' : ''))
            ->line("**Хүсэлтийн төрөл:** {$r->requestTypeLabel()}")
            ->line("**Хандах системийн нэр:** {$r->system}")
            ->lineIf($r->modules->isNotEmpty(), '**Модулиуд:** '.implode(', ', $r->moduleNames()))
            ->line("**Хандах эрхийн түвшин:** {$r->accessTypeLabel()}")
            ->line("**Хугацаа:** {$r->periodLabel()}");

        if (in_array($this->event, ['pending', 'grant'], true)) {
            $mail->lineIf(filled($r->scope), '**Хандах эх үүсвэр, орон зай, хугацаа:** '.Str::limit((string) $r->scope, 500))
                ->line('**Зорилго:** '.Str::limit($r->reason, 500));
        }

        if (in_array($this->event, ['granted', 'executed', 'disable', 'password'], true) && $r->account_id) {
            $mail->line("**Хэрэглэгчийн нэр / ID:** {$r->account_id}");
        }

        if (in_array($this->event, ['granted', 'executed'], true)) {
            $mail->lineIf(filled($r->exec_rights), '**Олгосон эрх:** '.Str::limit((string) $r->exec_rights, 1000))
                ->lineIf(filled($r->exec_note), '**Тайлбар:** '.Str::limit((string) $r->exec_note, 1000));
            if ($r->instructions) {
                $mail->line('**Заавар:** '.Str::limit($r->instructions, 2000));
            }
        }

        if (in_array($this->event, ['rejected', 'suspended', 'revoked', 'expired', 'disable'], true) && $last?->note) {
            $mail->line('**Шалтгаан:** '.Str::limit($last->note, 1000));
        }

        return $mail
            ->action('Хүсэлтийг харах', route('access-requests.show', $r))
            ->salutation('Диспетчерийн үндэсний төв');
    }

    /** @return array{0: string, 1: string} [гарчиг, тайлбар] */
    private function headline(): array
    {
        $r = $this->request;

        return match ($this->event) {
            'pending' => ['хянах хүсэлт ирлээ', 'Танд «'.AccessRequest::STAGES[$r->stage()].'» шатанд хянах МАБ-ын хандах эрхийн хүсэлт ирлээ.'],
            'approved' => ['батлагдлаа', 'Таны хандах эрхийн хүсэлт бүх шатанд батлагдлаа. Систем хариуцсан ажилтан гүйцэтгэнэ.'],
            'grant' => ['гүйцэтгэнэ үү', 'Батлагдсан хандах эрхийн хүсэлтийг хүсэлтэд заасан хүрээнд гүйцэтгэж, гүйцэтгэлийг системд бүртгэнэ үү.'],
            'rejected' => [$r->status === 'rejected' ? 'татгалзлаа' : 'буцаагдлаа', 'Таны хандах эрхийн хүсэлтийг '.($r->status === 'rejected' ? 'татгалзлаа.' : 'буцаалаа. Дутууг нөхөж шинээр хүсэлт гаргана уу.')],
            'granted' => ['эрх олгогдлоо', 'Таны хүссэн хандах эрхийг олголоо.'],
            'executed' => ['гүйцэтгэгдлээ', 'Таны хандах эрхийн хүсэлт гүйцэтгэгдлээ: '.(AccessRequest::EXEC_ACTIONS[$r->exec_action] ?? '').' · '.(AccessRequest::EXEC_RESULTS[$r->exec_result] ?? '').'.'],
            'suspended' => ['эрх түдгэлзлээ', 'Таны хандах эрхийг түр түдгэлзүүллээ. Сэргээхэд шинээр хүсэлт гаргана.'],
            'revoked' => ['эрх цуцлагдлаа', 'Таны хандах эрхийг цуцаллаа.'],
            'expired' => ['эрхийн хугацаа дууслаа', 'Таны хандах эрхийн хугацаа дууссан тул цуцлагдлаа.'],
            'disable' => ['эрхийг системээс хаана уу', 'Дараах хандах эрх цуцлагдсан / түдгэлзсэн тул системээс хааж, идэвхгүй болгоно уу.'],
            'password' => ['нууц үгээ солино уу', 'МАБ-ын журмын дагуу 6 сар тутам нууц үгээ солих шаардлагатай. Дараах системийн нууц үгээ солино уу.'],
        };
    }

    /** Системийн мэдэгдэл (хонх) */
    public function toArray(object $notifiable): array
    {
        $r = $this->request->loadMissing('user');
        [$subject, $intro] = $this->headline();

        return [
            'kind' => 'access',
            'request_id' => $r->id,
            'event' => $this->event,
            'stage' => $this->event === 'pending' ? $r->stage() : null,
            'title' => "{$r->number} — {$subject}",
            'body' => $intro.' · '.$r->user?->name.' · '.$r->system,
            'url' => route('access-requests.show', $r),
        ];
    }
}
