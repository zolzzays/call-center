<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Системийн мэдэгдэл (хонх): жагсаалт, уншсан болгох, дээд мөрний шинэчлэл
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(25),
        ]);
    }

    /** Дээд мөрний хонх: уншаагүйн тоо, сүүлийн мэдэгдлүүд (30 сек тутам шинэчлэгдэнэ) */
    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'count' => $user->unreadNotifications()->count(),
            'latest' => $user->notifications()->value('id'),
            'html' => view('notifications._list', ['items' => $user->notifications()->limit(8)->get()])->render(),
        ]);
    }

    /** Мэдэгдлийг уншсан болгоод холбогдох хүсэлт рүү шилжинэ */
    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect($notification->data['url'] ?? route('notifications.index'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', 'Бүх мэдэгдлийг уншсан болголоо.');
    }
}
