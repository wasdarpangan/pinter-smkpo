<?php

namespace App\Support;

/**
 * Presentation of one enrolment on the "Pelatihan Saya" page: status badge,
 * main action and tab. Display only; the learning flow itself stays in
 * MyCourseController (mycourse/start sends every status to its own step).
 */
class MyCourseCard
{
    public const TAB_ALL = 'semua';
    public const TAB_ONGOING = 'berjalan';
    public const TAB_DONE = 'selesai';

    public const TABS = [
        self::TAB_ALL => 'Semua',
        self::TAB_ONGOING => 'Sedang berjalan',
        self::TAB_DONE => 'Selesai',
    ];

    public const STATUS_DONE = 'Selesai';

    /** Unknown or missing value: the default tab. */
    public static function tab($value): string
    {
        return is_string($value) && array_key_exists($value, self::TABS) ? $value : self::TAB_ALL;
    }

    /**
     * @return array{label: string, tone: string}  tone: neutral|info|warning|success (thm-badge--*)
     */
    public static function badge(?string $status): array
    {
        switch ($status) {
            case null:
            case 'Belum Aktif':
                return ['label' => 'Belum mulai', 'tone' => 'neutral'];
            case 'Pre Test':
            case 'Selesai Pre Test':
                return ['label' => 'Pre Test', 'tone' => 'info'];
            case 'Pembelajaran':
            case 'Kuis':
            case 'Selesai Kuis':
                return ['label' => 'Pembelajaran', 'tone' => 'info'];
            case 'Post Test':
            case 'Selesai Post Test':
                return ['label' => 'Post Test', 'tone' => 'info'];
            case 'Feedback':
                return ['label' => 'Isi feedback', 'tone' => 'warning'];
            case self::STATUS_DONE:
                return ['label' => 'Selesai', 'tone' => 'success'];
            default:
                return ['label' => $status, 'tone' => 'neutral'];
        }
    }

    /**
     * Main button. Every action goes through mycourse/start (same routing as
     * before), except downloading an issued certificate.
     *
     * @return array{label: string, icon: string, style: string, url: string, new_tab: bool}
     *         style: primary|warning|success
     */
    public static function action(string $enrolmentId, ?string $status, ?string $certificateNumber): array
    {
        $start = url('mycourse/start?id='.$enrolmentId);
        $go = fn (string $label, string $icon, string $style = 'primary') => [
            'label' => $label, 'icon' => $icon, 'style' => $style, 'url' => $start, 'new_tab' => false,
        ];

        switch ($status) {
            case null:
            case 'Belum Aktif':
                return $go('Mulai Pre Test', 'uil-arrow-right');
            case 'Pre Test':
                return $go('Lanjutkan Pre Test', 'uil-file-check-alt');
            case 'Selesai Pre Test':
                return $go('Lihat hasil Pre Test', 'uil-chart-bar');
            case 'Pembelajaran':
                return $go('Lanjutkan belajar', 'uil-play');
            case 'Kuis':
                return $go('Kerjakan kuis', 'uil-file-check-alt');
            case 'Selesai Kuis':
                return $go('Lihat hasil kuis', 'uil-chart-bar');
            case 'Post Test':
                return $go('Kerjakan Post Test', 'uil-file-check-alt');
            case 'Selesai Post Test':
                return $go('Lihat hasil Post Test', 'uil-chart-bar');
            case 'Feedback':
                return $go('Isi feedback', 'uil-comment-alt-edit', 'warning');
            case self::STATUS_DONE:
                if ($certificateNumber) {
                    return ['label' => 'Unduh sertifikat', 'icon' => 'uil-award', 'style' => 'success',
                        'url' => url('mycourse/certificate?id='.$enrolmentId), 'new_tab' => true];
                }

                return $go('Lihat hasil', 'uil-check-circle', 'success');
            default:
                return $go('Buka pelatihan', 'uil-arrow-right');
        }
    }
}
