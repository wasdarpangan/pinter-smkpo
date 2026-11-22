<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use App\Services\Upload\PrivateUploadFile;
use App\Support\UserRolePolicy;

/**
 * Personal uploads on the private disk (Services/Upload/PrivateUploadFile).
 * Every route requires a login (auth-session) and checks on the server who may
 * open the file. The signature specimen has no route: it is only read by the
 * server for the certificate PDF.
 */
class PrivateFileController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth-session');
    }

    /** Surat tugas registrasi: Admin/Super Admin, for the accounts whose detail they may open (UserRolePolicy). */
    public function letter($user)
    {
        if (!isAdmin()) {
            abort(403);
        }
        $user = User::uuid($user);
        if (!UserRolePolicy::canEdit(session('role'), session('id'), $user)) {
            abort(403);
        }

        return app(PrivateUploadFile::class)->response(PrivateUploadFile::LETTER, $user->file_letter_assignment);
    }

    /** Lampiran tiket: the user who created the ticket, and Admin/Super Admin. */
    public function ticket($ticket)
    {
        $ticket = Ticket::whereNull('deleted_at')->uuid($ticket);
        if ((string) $ticket->user_id !== (string) session('id') && !isAdmin()) {
            abort(403);
        }

        return app(PrivateUploadFile::class)->response(PrivateUploadFile::TICKET, $ticket->file_support);
    }

    /**
     * Foto profil: any logged-in user, as before. Photos of other users are shown
     * on the dashboards and on the course page (reviews/discussion), so this only
     * removes access without login. The random file name must belong to an account.
     */
    public function profilePhoto($filename)
    {
        $files = app(PrivateUploadFile::class);
        $path = $files->profilePath(is_string($filename) ? $filename : null);
        if ($path === null || !User::where('profile_photo_path', $filename)->exists()) {
            abort(404);
        }

        // The file name changes on every upload, so a short private cache is safe.
        return $files->response(PrivateUploadFile::PROFILE, $path, 'private, max-age=3600');
    }
}
