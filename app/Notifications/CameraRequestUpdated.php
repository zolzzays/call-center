<?php

namespace App\Notifications;

use App\Models\CameraRequest;
use App\Notifications\Concerns\InApp;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Камерын бичлэг шүүх хүсэлтийн мэйл.
 * Гүйцэтгэх захиралд: pending. Системийн админ инженерт: execute (зөвшөөрсөн), rejected_info (татгалзсан).
 * Хүсэгчид: approved, rejected, completed.
 */
class CameraRequestUpdated extends Notification
{
    use InApp, Queueable;

    public function __construct(public CameraRequest $request, public string $event) {}

    public function toMail(object $notifiable): MailMessage
    {
        $r = $this->request->loadMissing(['user', 'decider', 'executor']);

        [$subject, $intro] = $this->headline();

        $mail = (new MailMessage)
            ->subject("{$r->number} — камерын бичлэг {$subject}")
            ->greeting("Сайн байна уу, {$notifiable->name}!")
            ->line($intro)
            ->line("**Дугаар:** {$r->number}")
            ->line("**Хүсэлт гаргасан:** {$r->requesterLabel()}")
            ->line("**Байршил, камер:** {$r->locationLabel()}")
            ->line("**Бичлэгийн хугацаа:** {$r->intervalLabel()}")
            ->line("**Хүсэж буй мэдээлэл:** {$r->wantsLabel()}");

        if (in_array($this->event, ['pending', 'execute'], true)) {
            $mail->line('**Үндэслэл, зорилго:** '.Str::limit($r->purpose, 1000));
        }
        if (in_array($this->event, ['approved', 'rejected', 'execute', 'rejected_info'], true)) {
            $mail->line('**Шийдвэр:** '.$r->decisionLabel().' — '.$r->decider?->name.', '.$r->decided_at?->format('Y-m-d H:i'));
            if ($r->decision_note) {
                $mail->line('**'.(str_starts_with($this->event, 'rejected') ? 'Шалтгаан' : 'Тайлбар').':** '.Str::limit($r->decision_note, 1000));
            }
        }
        if ($this->event === 'completed') {
            $mail->line("**Гүйцэтгэсэн:** {$r->executor?->name}, {$r->executed_on?->format('Y-m-d')}")
                ->line('**Тэмдэглэл:** '.Str::limit($r->execution_note, 1000));
        }

        return $mail
            ->action('Хүсэлтийг харах', route('camera-requests.show', $r))
            ->salutation('Диспетчерийн үндэсний төв');
    }

    /** @return array{0: string, 1: string} [гарчиг, тайлбар] */
    private function headline(): array
    {
        return match ($this->event) {
            'pending' => ['шийдвэр гаргана уу', 'Хяналтын камерын бичлэг шүүх хүсэлт ирлээ. Зөвшөөрөх эсэхийг шийдвэрлэнэ үү.'],
            'execute' => ['зөвшөөрөгдлөө, бичлэг шүүнэ үү', 'Гүйцэтгэх захирал камерын бичлэг шүүх хүсэлтийг ЗӨВШӨӨРЛӨӨ. Бичлэгийг шүүж, мэдээлэл олгоод гүйцэтгэлийг тэмдэглэнэ үү.'],
            'rejected_info' => ['татгалзлаа', 'Гүйцэтгэх захирал камерын бичлэг шүүх хүсэлтийг ТАТГАЛЗЛАА. Гүйцэтгэл хийх шаардлагагүй.'],
            'approved' => ['зөвшөөрөгдлөө', 'Таны камерын бичлэг шүүх хүсэлтийг Гүйцэтгэх захирал зөвшөөрлөө. Системийн админ инженер бичлэгийг шүүж олгоно.'],
            'rejected' => ['татгалзлаа', 'Таны камерын бичлэг шүүх хүсэлтийг татгалзлаа.'],
            'completed' => ['гүйцэтгэгдлээ', 'Таны камерын бичлэг шүүх хүсэлт гүйцэтгэгдлээ.'],
        };
    }

    public function toArray(object $notifiable): array
    {
        $r = $this->request;
        [$subject, $intro] = $this->headline();

        return [
            'kind' => 'camera',
            'request_id' => $r->id,
            'event' => $this->event,
            'title' => "{$r->number} — камерын бичлэг {$subject}",
            'body' => $intro.' · '.$r->locationLabel(),
            'url' => route('camera-requests.show', $r),
        ];
    }
}
