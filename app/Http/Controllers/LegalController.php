<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Privacy\TermsConsent;
use Illuminate\Http\Request;

class LegalController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth-session')->only(['consentForm', 'consentAccept']);
    }

    private function legalData(): array
    {
        return [
            'version' => TermsConsent::currentVersion(),
            'effective_date' => TermsConsent::effectiveDate(),
        ];
    }

    // Public pages: reachable without login (registration form, footer, cookie banner).
    public function terms()
    {
        return view('legal.terms', $this->legalData());
    }

    public function privacy()
    {
        return view('legal.privacy', $this->legalData());
    }

    private function isImpersonating(): bool
    {
        return session()->has('admin_id') && session()->has('impersonation_token');
    }

    public function consentForm()
    {
        $user = User::findOrFail(session('id'));

        if (!TermsConsent::needsConsent($user)) {
            return redirect('dashboard');
        }

        return view('legal.consent', $this->legalData() + [
            'user' => $user,
            'impersonating' => $this->isImpersonating(),
        ]);
    }

    public function consentAccept(Request $request)
    {
        // Consent must come from the account owner, never from an admin using "login sebagai".
        if ($this->isImpersonating()) {
            abort(403);
        }

        $request->validate([
            'terms' => 'accepted',
        ], [
            'terms.accepted' => 'Anda wajib menyetujui Syarat & Ketentuan dan Kebijakan Privasi untuk melanjutkan.',
        ]);

        $user = User::findOrFail(session('id'));

        if (TermsConsent::needsConsent($user)) {
            TermsConsent::record($user, $request);
            addToLog('Menyetujui Syarat & Ketentuan versi '.TermsConsent::currentVersion());
        }

        return redirect('dashboard');
    }
}
