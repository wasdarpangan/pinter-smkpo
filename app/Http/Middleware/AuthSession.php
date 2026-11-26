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
            if ($reason !== null && !$this->examInProgress($request, $user) && !$this->resultOfFinishedExam($request)) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['message' => 'Silakan ganti password Anda terlebih dahulu.'], 403);
                }

                return redirect('profile/password');
            }
        }

        return $next($request);
    }

    /**
     * The exam timer keeps running on the server, so a password that expires
     * (or is reset by an admin) during a Pre Test, Kuis or Post Test is only
     * enforced once that exam is over. The exemption only covers the exam
     * pages and requests (answers, timer, submit) of the enrolment named in the
     * request, and only while that enrolment is in the exam status with its
     * server deadline not yet passed: an abandoned exam or another enrolment
     * cannot be used to put off the password change.
     */
    private function examInProgress($request, User $user): bool
    {
        if (!$request->is(...self::EXAM_PATHS)) {
            return false;
        }

        $id = $request->input('cu_id', $request->input('id'));
        if (!is_string($id) || !\Illuminate\Support\Str::isUuid($id)) {
            return false;
        }

        $cu = CourseUser::whereKey($id)
            ->where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->first(['id', 'status', 'pre_deadline_at', 'quiz_deadline_at', 'post_deadline_at']);
        if (!$cu || !isset(self::EXAM_DEADLINE[$cu->status])) {
            return false;
        }

        $deadline = $cu->{self::EXAM_DEADLINE[$cu->status]};
        if ($deadline === null || !$deadline->copy()->addSeconds(self::EXAM_GRACE_SECONDS)->isFuture()) {
            return false;
        }

        // Remembered so the result page of this exam can still be shown once it ends.
        Session::put(self::FINISHED_EXAM_KEY, ['id' => (string) $cu->id, 'at' => now()->getTimestamp()]);

        return true;
    }

    /**
     * The result page of the exam that has just ended under the exemption above
     * (same enrolment, within a short window) stays visible, with a reminder on
     * the page (exam_result view); every other result page and every button on
     * it still lead to the password change.
     */
    private function resultOfFinishedExam($request): bool
    {
        if (!$request->is('mycourse/exam_result') || $request->expectsJson() || $request->ajax()) {
            return false;
        }

        $finished = Session::get(self::FINISHED_EXAM_KEY);
        if (!is_array($finished) || !isset($finished['id'], $finished['at'])) {
            return false;
        }
        if (now()->getTimestamp() - (int) $finished['at'] > self::FINISHED_EXAM_WINDOW_SECONDS) {
            Session::forget(self::FINISHED_EXAM_KEY);
            return false;
        }

        return is_string($request->input('id')) && hash_equals((string) $finished['id'], $request->input('id'));
    }

    private const FINISHED_EXAM_KEY = 'password_change_finished_exam';

    /** How long after the last exam request its result page stays reachable. */
    private const FINISHED_EXAM_WINDOW_SECONDS = 1800;

    private const EXAM_PATHS = [
        'mycourse/pre', 'mycourse/quiz', 'mycourse/post',
        'mycourse/answer_save', 'mycourse/remaining_time_update', 'mycourse/auto_submit',
    ];

    /** Exam status of an enrolment => column holding the end of that exam. */
    private const EXAM_DEADLINE = [
        'Pre Test' => 'pre_deadline_at',
        'Kuis' => 'quiz_deadline_at',
        'Post Test' => 'post_deadline_at',
    ];

    /** Margin after the deadline for the last answer and the timer submit. */
    private const EXAM_GRACE_SECONDS = 60;

    /**
     * Pages a user who must change the password can still open: the change form
     * and its submit, the S&K consent page, and the own profile photo shown in the
     * header. Logout is not behind this middleware.
     */
    private function allowedWhilePasswordChangeRequired($request): bool
    {
        return $request->is('profile/password', 'profile/update_password', 'persetujuan-syarat-ketentuan', 'files/profile-photo/*');
    }
}
