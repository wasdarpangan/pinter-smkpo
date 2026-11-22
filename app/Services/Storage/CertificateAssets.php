<?php

namespace App\Services\Storage;

use App\Models\Course;
use App\Models\CourseUser;
use App\Services\Upload\PrivateUploadFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Background (courses.certificate_bg, "public" disk) and signature specimen
 * (courses.certificate_sign, private disk) of a course certificate.
 *
 * Both are required: a course cannot be published without them and a
 * participant cannot download a certificate while one of the files is missing.
 * The background of a deleted course is moved to quarantine (FileQuarantine) and
 * is still read from there for certificates that were already issued.
 */
class CertificateAssets
{
    public const PUBLISH_MESSAGE = 'Background dan spesimen TTD sertifikat wajib di-upload di menu Sertifikat sebelum pelatihan dipublikasikan.';
    public const DOWNLOAD_MESSAGE = 'Sertifikat belum dapat diunduh karena file template sertifikat (background/TTD) tidak ditemukan. Silakan hubungi Admin.';
    public const WARNING_MESSAGE = 'Sertifikat pelatihan ini belum lengkap (background/TTD). Peserta tidak dapat mengunduh sertifikat sampai keduanya di-upload.';

    public function __construct(private PrivateUploadFile $files, private FileQuarantine $quarantine)
    {
    }

    /** The course that owns the certificate: the parent of a sub-course, else the course itself. */
    public function certificateCourse(Course $course): Course
    {
        if ($course->course_id) {
            $parent = Course::find($course->course_id);
            if ($parent) {
                return $parent;
            }
        }

        return $course;
    }

    /** Absolute path of the background image, or null when it is not set or the file is missing. */
    public function backgroundPath($course): ?string
    {
        $path = $course->certificate_bg ?? null;
        if (!FileReferences::isSafePath($path)) {
            return null;
        }

        $disk = Storage::disk('public');
        $root = realpath($disk->path(''));
        $full = realpath($disk->path($path));
        if ($root !== false && $full !== false && is_file($full) && Str::startsWith($full, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)) {
            return $full;
        }

        // Course deleted after certificates were issued: the background is in quarantine.
        return $this->quarantine->locate('public', $path);
    }

    /** Absolute path of the signature specimen, or null when it is not set or the file is missing. */
    public function signaturePath($course): ?string
    {
        return $this->files->absolutePath(PrivateUploadFile::SIGN, $course->certificate_sign ?? null);
    }

    /**
     * What is missing: "background" and/or "ttd" (not uploaded, or the file is
     * not found in storage). Empty when the certificate is complete.
     *
     * @param  Course|object  $course  a model or a query row with certificate_bg/certificate_sign
     * @return array<int, string>
     */
    public function missing($course): array
    {
        $missing = [];
        if ($this->backgroundPath($course) === null) {
            $missing[] = 'background';
        }
        if ($this->signaturePath($course) === null) {
            $missing[] = 'ttd';
        }

        return $missing;
    }

    public function isComplete($course): bool
    {
        return $this->missing($course) === [];
    }

    /**
     * Warning shown to the admin (not blocking) when the certificate of the
     * course is incomplete, with a link to the certificate menu; null when complete.
     */
    public function warning(Course $course): ?string
    {
        $owner = $this->certificateCourse($course);
        if ($this->isComplete($owner)) {
            return null;
        }

        return e(self::WARNING_MESSAGE).' <a href="'.e(url('master/course/certificate?id='.$owner->id)).'">Buka menu Sertifikat</a>.';
    }

    /** Background as a data URI for the certificate PDF, or null when the file is missing. */
    public function backgroundDataUri($course): ?string
    {
        $full = $this->backgroundPath($course);
        if ($full === null) {
            return null;
        }

        // Same image type as before: taken from the stored file name.
        $type = pathinfo((string) $course->certificate_bg, PATHINFO_EXTENSION);

        return 'data:image/'.$type.';base64,'.base64_encode(file_get_contents($full));
    }

    /**
     * True when at least one certificate was ever issued for the course or one
     * of its sub-courses (course_users.certificate = true or certificate_number
     * set), including enrolments that were deleted later.
     */
    public function hasIssuedCertificate(string $courseId): bool
    {
        $ids = Course::where('course_id', $courseId)->pluck('id')->push($courseId)->all();

        return CourseUser::whereIn('course_id', $ids)
            ->where(function ($query) {
                $query->where('certificate', true)->orWhereNotNull('certificate_number');
            })
            ->exists();
    }
}
