<?php

namespace App\Http\Controllers;

use App\Models\GoogleIntegration;
use App\Services\GoogleMeetService;
use Illuminate\Http\Request;

class GoogleAuthController extends Controller
{
    public function __construct(private readonly GoogleMeetService $googleMeet) {}

    public function redirect(Request $request)
    {
        if (! $this->googleMeet->isConfigured()) {
            return back()->with('error', 'Google OAuth is not configured yet. Please add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in .env.');
        }

        $returnTo = $request->input('return_to') ?: url()->previous();
        $state = base64_encode(json_encode([
            'return_to' => $returnTo,
        ]));

        return redirect()->away($this->googleMeet->getAuthUrl($state));
    }

    public function callback(Request $request)
    {
        $returnTo = route('leads.index');
        if ($request->filled('state')) {
            $decoded = json_decode(base64_decode((string) $request->input('state')), true);
            if (! empty($decoded['return_to']) && str_starts_with($decoded['return_to'], url('/'))) {
                $returnTo = $decoded['return_to'];
            }
        }

        if ($request->filled('error')) {
            return redirect($returnTo)->with('error', 'Google connection was cancelled: ' . $request->input('error'));
        }

        $code = (string) $request->input('code');
        if ($code === '') {
            return redirect($returnTo)->with('error', 'Google did not return an authorization code.');
        }

        try {
            $integration = $this->googleMeet->handleCallback($code, auth()->user());

            return redirect($returnTo)->with('success', 'Connected Google account (' . ($integration->google_email ?: 'Active') . '). You can now create Google Meet links.');
        } catch (\Throwable $e) {
            return redirect($returnTo)->with('error', $e->getMessage());
        }
    }

    public function disconnect(Request $request)
    {
        GoogleIntegration::where('user_id', auth()->id())->delete();

        return back()->with('success', 'Disconnected your Google account.');
    }
}
