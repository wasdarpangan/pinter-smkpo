<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /**
     * Routes declared with Route::any('.../{action}') also answer GET. Actions
     * that change data must only be reachable by POST, so they always carry a
     * CSRF token and cannot be triggered by a link (405 otherwise).
     */
    protected function requirePost($request, $action, array $mutatingActions): void
    {
        if (in_array($action, $mutatingActions, true) && !$request->isMethod('post')) {
            abort(405);
        }
    }
}
