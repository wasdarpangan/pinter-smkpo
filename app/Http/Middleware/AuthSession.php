<?php

namespace App\Http\Middleware;

use App\Models\CourseUser;
use App\Models\User;
use App\Services\Privacy\TermsConsent;
use App\Services\Security\PasswordExpiry;
use Closure, Session;

class AuthSession
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if (!Session::has('id')) {
            Session::flush();
            return redirect('login');
        }

        $user = User::whereKey(Session::get('id'))->first();
        if (!$user) {
            Session::flush();
            return redirect('login');
        }

        // After a password reset the user's session_version changes, so every
        // session opened before that reset stops working.
        $sessionVersion = Session::get('session_version');
        if ($sessionVersion === null) {
            // Session from before this feature (or an older login): adopt the current
            // version instead of forcing everybody to log in again after deploying.
            Session::put('session_version', (int) $user->session_version);
        } elseif ((int) $user->session_version !== (int) $sessionVersion) {
            Session::flush();
            return redirect('login')->with('failed', 'Sesi Anda sudah berakhir karena perubahan kredensial akun. Silakan login kembali.');
        }

        // Authorisation follows the account as it is now, not as it was at login:
        // a deactivated or deleted account loses its session, and a changed role
        // (e.g. an admin demoted to Peserta) applies to the next request. While an
        // admin is "logged in as" a user, that user may be inactive on purpose
        // (e.g. checking a pending registration), so only the role is refreshed;
        // instead the admin behind the session must still be an active admin, the
        // same rule as LoginController::loginAss() ("back to admin").
        $impersonating = Session::has('admin_id') && Session::has('impersonation_token');
        if ($impersonating) {
            $adminStillActive = User::whereKey(Session::get('admin_id'))
                ->whereIn('role', ['Super Admin', 'Admin'])
                ->where('status', 'Aktif')
                ->whereNull('deleted_at')
                ->exists();

            if (!$adminStillActive) {
                Session::flush();
                return redirect('login')->with('failed', 'Akun admin tidak aktif. Silakan login kembali.');
            }
        }

        if (!$impersonating && ($user->status !== 'Aktif' || !is_null($user->deleted_at))) {
            Session::flush();
            return redirect('login')->with('failed', 'Akun Anda sudah tidak aktif. Silakan hubungi administrator.');
        }

        if (Session::get('role') !== $user->role) {
            Session::put('role', $user->role);
        }

        // Every role must accept the current Syarat & Ketentuan before using the
        // application, including accounts created before the terms existed. Only
        // the account owner can accept, so an admin "logged in as" a user is not
        // held here (and cannot accept on the user's behalf, see LegalController).
        if (!$impersonating && TermsConsent::needsConsent($user) && !$request->is('persetujuan-syarat-ketentuan')) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'Silakan menyetujui Syarat & Ketentuan terbaru terlebih dahulu.'], 403);
            }

            return redirect('persetujuan-syarat-ketentuan');
        }

        // A password set or reset by an admin, or older than the configured number
        // of months, must be changed by the account owner before anything else.
        // Runs after the S&K check (whose page is let through here) so the two
        // forced pages never redirect to each other. An admin "logged in as" a
        // user is not held here, the same as for S&K.
        if (!$impersonating && !$this->allowedWhilePasswordChangeRequired($request)) {
            $reason = app(PasswordExpiry::class)->reason($user);
            if ($reason !== null && !$this->examInProgress($request, $user)) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['message' => 'Silakan ganti password Anda terlebih dahulu.'], 403);
                }

                return redirect('profile/password');
            }
        }

        return $next($request);
    }

    /**
     * Pages a user who must change the password can still open: the change form
     * and its submit, the S&K consent page, and the own profile photo shown in the
     * header. Logout is not behind this middleware.
     */
    /**
     * The exam timer keeps running on the server, so a password that expires
     * during a Pre Test, Kuis or Post Test is only enforced once that exam is
     * finished: the exam pages and their requests (answers, timer, submit) stay
     * reachable while one of the user's enrolments is in an exam status.
     */
    private function examInProgress($request, User $user): bool
    {
        if (!$request->is(...self::EXAM_PATHS)) {
            return false;
        }

        return CourseUser::where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->whereIn('status', ['Pre Test', 'Kuis', 'Post Test'])
            ->exists();
    }

    private const EXAM_PATHS = [
        'mycourse/pre', 'mycourse/quiz', 'mycourse/post',
        'mycourse/answer_save', 'mycourse/remaining_time_update', 'mycourse/auto_submit',
    ];

    private function allowedWhilePasswordChangeRequired($request): bool
    {
        return $request->is('profile/password', 'profile/update_password', 'persetujuan-syarat-ketentuan', 'files/profile-photo/*');
    }
}
