<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        PostTooLargeException::class,
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
        'otp',
        // Pengaturan -> SIASN: the service account is never kept in the session.
        'siasn_username',
        'siasn_password',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // Request body above post_max_size: rejected before the session starts, so
        // answer with an explicit message instead of a bare 413 page.
        $this->renderable(function (PostTooLargeException $e, $request) {
            $message = uploadPolicy()->tooLargeMessage();
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 413);
            }

            return response()->view('errors.413', ['exception' => new PostTooLargeException($message)], 413);
        });

        // "Keluar" from a page left open until the session expired: the CSRF token no
        // longer matches (419). Nothing is logged out here; the login page sends a
        // still logged-in user to the dashboard, everyone else sees the login form.
        $this->renderable(function (HttpExceptionInterface $e, $request) {
            if ($e->getStatusCode() === 419 && $request->is('logout')) {
                return redirect('login');
            }
        });
    }
}
