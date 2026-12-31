<?php

namespace App\Http\Controllers;

use App\Models\MailLog;
use App\Services\MailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MailSettingController extends Controller
{
    public function index(Request $request, MailService $mail): View
    {
        $this->authorizeSuperadmin($request);

        return view('admin.mail-settings.index', [
            'mailEnabled' => $mail->isEnabled(),
            'logs' => MailLog::orderByDesc('id')->paginate(20),
        ]);
    }

    public function update(Request $request, MailService $mail): RedirectResponse
    {
        $this->authorizeSuperadmin($request);

        $request->validate(['enabled' => 'required|boolean']);
        $mail->setEnabled($request->boolean('enabled'));

        return redirect()
            ->route('admin.mail-settings')
            ->with('success', $request->boolean('enabled') ? 'Mail sending is turned on.' : 'Mail sending is turned off.');
    }

    private function authorizeSuperadmin(Request $request): void
    {
        abort_unless($request->user()->role === 'superadmin', 403);
    }
}
