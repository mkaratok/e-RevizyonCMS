<?php

namespace Modules\Newsletter\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Newsletter\Models\NewsletterSubscriber;

class NewsletterController extends Controller
{
    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255',
            'locale' => 'nullable|string|max:10',
        ]);

        $subscriber = NewsletterSubscriber::updateOrCreate(
            ['email' => strtolower($validated['email'])],
            [
                'locale' => $validated['locale'] ?? app()->getLocale(),
                'status' => 'subscribed',
                'ip_address' => $request->ip(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'E-bültene başarıyla abone oldunuz.',
            'subscriber' => [
                'id' => $subscriber->id,
                'email' => $subscriber->email,
                'status' => $subscriber->status,
            ],
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        $subscribers = NewsletterSubscriber::latest()->paginate(20);
        return response()->json($subscribers);
    }
}
