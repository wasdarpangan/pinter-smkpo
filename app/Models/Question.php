<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Uuids;

class Question extends Model
{
    use HasFactory, Uuids;

    protected $table = 'questions';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $dateFormat = 'Y-m-d H:i:s.u';

    /**
     * Comparison key of a question: its text plus its answer options. Case,
     * spacing and punctuation do not count, comparison and math symbols do,
     * and the order of the options does not matter. "Apa itu HACCP?" and
     * "apa itu  haccp" with the same options are the same question; the same
     * text with other options, or "pH < 4,6" and "pH > 4,6", are not.
     */
    public static function questionKey($label, $answers): string
    {
        if (is_string($answers)) {
            $answers = json_decode($answers, true);
        }
        $options = array_map(fn ($answer) => static::normalizeText(is_array($answer) ? ($answer['label'] ?? '') : $answer), is_array($answers) ? $answers : []);
        sort($options, SORT_STRING);

        return static::normalizeText($label).'|'.implode('|', $options);
    }

    private static function normalizeText($text): string
    {
        $text = mb_strtolower((string) $text);
        $text = preg_replace('/[^\p{L}\p{N}<>=≤≥≠+\-−%\/×÷]+/u', ' ', $text);
        return trim((string) $text);
    }

    /**
     * Number of distinct active questions in a course's question bank.
     */
    public static function uniqueCount($courseId): int
    {
        return static::where('course_id', $courseId)->whereNull('deleted_at')->get(['label', 'answers'])
            ->map(fn ($question) => static::questionKey($question->label, $question->answers))->unique()->count();
    }

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id', 'id');
    }

    public function userCreated()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function userUpdated()
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }
}
