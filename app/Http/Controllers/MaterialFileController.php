<?php

namespace App\Http\Controllers;

use App\Models\CourseUserContent;
use App\Services\Learning\ContentFile;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Material file for the Office Online viewer (ppt/doc). Microsoft fetches the
 * file from its own servers without the participant's session, so this route
 * is protected by a temporary signed URL (middleware "signed") generated on
 * the learning page instead of the login session.
 */
class MaterialFileController extends Controller
{
    public function office(Request $request, $content, $filename = null)
    {
        if (!is_string($content) || !Str::isUuid($content)) {
            abort(404);
        }
        $item = CourseUserContent::whereKey($content)->whereNull('deleted_at')->firstOrFail();
        if (!in_array($item->type, ['ppt', 'word'], true)) {
            abort(404);
        }

        return app(ContentFile::class)->response($item->file);
    }
}
