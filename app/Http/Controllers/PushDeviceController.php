<?php

namespace App\Http\Controllers;

use App\Models\PushDevice;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Called by the store app (never by the website) to say which phone should
 * receive the signed-in member's push notifications.
 */
class PushDeviceController extends Controller
{
    public const SESSION_KEY = 'push_token';

    public function store(Request $request): Response
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['required', Rule::in(PushDevice::PLATFORMS)],
        ]);

        // A phone belongs to whoever is signed in on it now.
        $device = PushDevice::query()->firstOrNew(['token' => $data['token']]);
        $device->user_id = (int) $request->user()?->id;
        $device->platform = $data['platform'];
        $device->save();

        // Remembered so that signing out silences this phone.
        $request->session()->put(self::SESSION_KEY, $data['token']);

        return response()->noContent();
    }
}
