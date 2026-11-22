<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Sharing;
use App\Services\Sharing\InformationLibrary;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\HeaderUtils;

class FileSmkpoController extends Controller
{

    public function index(Request $request)
    {
        $library = InformationLibrary::load();
        $filters = InformationLibrary::filters($request);
        $searching = InformationLibrary::isSearching($filters);

        return view('file_sharing', [
            'filters' => $filters,
            'searching' => $searching,
            'stats' => $library->stats(),
            'listing' => $library->listing(null, $filters),
            'latest' => $searching ? [] : $library->latest(),
        ]);
    }

    public function view(Request $request){
        if (!is_string($request->id) || !Str::isUuid($request->id)) {
            abort(404);
        }
        $library = InformationLibrary::load();
        // Folders only; a folder below a deleted folder is not shown either.
        $folder = $library->folder($request->id);
        if ($folder === null) {
            abort(404);
        }
        $filters = InformationLibrary::filters($request);

        return view('view_sharing', [
            'folder' => $folder,
            'breadcrumb' => $library->breadcrumb($folder),
            'filters' => $filters,
            'searching' => InformationLibrary::isSearching($filters),
            'listing' => $library->listing($folder, $filters),
        ]);
    }

    public function download(Request $request){
        $data = $this->sharedFile($request->id);
        $path = $this->localPath($data);

        return response()->download($path, $this->downloadName($data, $path), [
            'Content-Type' => mime_content_type($path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function preview(Request $request) {
        $data = $this->sharedFile($request->id);
        $path = $this->localPath($data);
        $mime = mime_content_type($path) ?: 'application/octet-stream';
        $inlineTypes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/gif',
            'video/mp4',
            'video/webm',
            'video/ogg'
        ];
        $disposition = in_array($mime, $inlineTypes) ? 'inline' : 'attachment';

        return response()->file($path, [
            'Content-Type' => $mime,
            'Content-Disposition' => HeaderUtils::makeDisposition($disposition, $this->downloadName($data, $path), $this->asciiName($this->downloadName($data, $path))),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Active file entry (not a folder) that is shown on the Pusat Informasi page:
     * a file below a deleted folder is "not found" too, same rule as the page.
     */
    private function sharedFile($id): Sharing
    {
        if (!is_string($id) || !Str::isUuid($id)) {
            abort(404);
        }
        $data = Sharing::where('id', $id)->whereNull('deleted_at')->first();
        if (empty($data) || empty($data->file)) {
            abort(404);
        }
        if (InformationLibrary::load()->document($data->id) === null) {
            abort(404);
        }

        return $data;
    }

    /** Absolute path of the file, only inside storage/app/public/sharing. */
    private function localPath(Sharing $data): string
    {
        if (!Str::startsWith((string) $data->file, 'sharing/') || Str::contains((string) $data->file, ['..', '\\', "\0"])) {
            abort(404);
        }
        $disk = Storage::disk('public');
        $root = realpath($disk->path('sharing'));
        $path = realpath($disk->path((string) $data->file));
        if ($root === false || $path === false || !is_file($path) || !Str::startsWith($path, $root.DIRECTORY_SEPARATOR)) {
            abort(404);
        }

        return $path;
    }

    /** Download name: the title of the file, with the extension of the stored file. */
    private function downloadName(Sharing $data, string $path): string
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $name = trim(preg_replace('#[\\\\/\x00-\x1F\x7F"]+#u', ' ', (string) $data->title));
        if ($name === '') {
            $name = 'dokumen';
        }
        if ($extension !== '' && !Str::endsWith(strtolower($name), '.'.$extension)) {
            $name .= '.'.$extension;
        }

        return $name;
    }

    private function asciiName(string $name): string
    {
        $ascii = preg_replace('/[^\x20-\x7E]|[%\/\\\\"]/', '_', Str::ascii($name));

        return $ascii !== '' ? $ascii : 'dokumen';
    }
}
