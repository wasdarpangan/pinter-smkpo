<?php

namespace Tests\Unit;

use App\Support\EventCategory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Colour and grouping of the free-text event category on the Kalender Acara
 * page. Display only: nothing here is stored.
 */
class EventCategoryTest extends TestCase
{
    public static function tones(): array
    {
        return [
            'exact' => ['Pelatihan', 'pelatihan'],
            'case and spaces' => ['  WEBINAR ', 'webinar'],
            'keyword as a word' => ['Sosialisasi Registrasi Pangan', 'sosialisasi'],
            'keyword after punctuation' => ['Info/Pengumuman', 'pengumuman'],
            'first keyword wins' => ['Webinar Pelatihan', 'pelatihan'],
            'part of a longer word' => ['Prapelatihan', 'neutral'],
            'other category' => ['Rapat Koordinasi', 'neutral'],
            'empty' => ['', 'neutral'],
            'null' => [null, 'neutral'],
        ];
    }

    #[DataProvider('tones')]
    public function test_tone(?string $category, string $tone)
    {
        $this->assertSame($tone, EventCategory::tone($category));
    }

    public function test_key_ignores_case_and_outer_whitespace_only()
    {
        $this->assertSame('rapat  koordinasi', EventCategory::key("  Rapat  KOORDINASI\t"));
        $this->assertSame('', EventCategory::key(null));
        $this->assertSame('ölçü', EventCategory::key('ÖLÇÜ'));
    }

    public function test_chips_group_order_and_label()
    {
        $chips = EventCategory::chips([
            ['category' => 'Rapat'],
            ['category' => 'webinar'],
            ['category' => 'Webinar '],
            ['category' => 'Webinar'],
            ['category' => 'Audit'],
            ['category' => null],
            ['category' => 'Pengumuman'],
            ['category' => 'Pelatihan Teknis'],
            ['category' => '2026'],
        ]);

        $this->assertSame(
            ['webinar', 'pengumuman', '2026', 'audit', 'pelatihan teknis', 'rapat', ''],
            array_column($chips, 'key')
        );
        $byKey = array_column($chips, null, 'key');
        $this->assertSame('Webinar', $byKey['webinar']['label']);
        $this->assertSame(3, $byKey['webinar']['count']);
        $this->assertSame('pelatihan', $byKey['pelatihan teknis']['tone']);
        $this->assertSame('Tanpa kategori', $byKey['']['label']);
        $this->assertSame('neutral', $byKey['']['tone']);
        $this->assertSame('2026', $byKey['2026']['label']);
    }
}
