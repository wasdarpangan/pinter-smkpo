<?php

namespace Tests\Feature;

use App\Exports\FormulaSafeValueBinder;
use App\Exports\Ticket\DataTicketExport;
use App\Exports\Ulasan\DataUlasanExport;
use App\Exports\User\DataUserExport;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * User-entered text in the Excel exports is written as text: a value such as
 * "=1+1" or "=HYPERLINK(...)" is shown as typed and never runs as a formula.
 */
class ExportFormulaInjectionTest extends TestCase
{
    private const PAYLOADS = ['=1+1', '+SUM(1,2)', '-2+3', '@SUM(1)', "\t=1+1", '=HYPERLINK("http://example.com","klik")'];

    /** Every cell of the first sheet of an exported file: [coordinate => [value, type]]. */
    private function cells($export): array
    {
        $path = tempnam(sys_get_temp_dir(), 'export').'.xlsx';
        file_put_contents($path, Excel::raw($export, ExcelType::XLSX));
        try {
            $sheet = IOFactory::load($path)->getActiveSheet();
            $cells = [];
            foreach ($sheet->getCoordinates() as $coordinate) {
                $cell = $sheet->getCell($coordinate);
                $cells[$coordinate] = [$cell->getValue(), $cell->getDataType()];
            }

            return $cells;
        } finally {
            @unlink($path);
        }
    }

    private function assertNoFormulaAndPayloadsAsText(array $cells): void
    {
        foreach ($cells as $coordinate => [$value, $type]) {
            $this->assertNotSame(DataType::TYPE_FORMULA, $type, "Cell {$coordinate} is a formula: {$value}");
        }
        $values = array_map(fn ($cell) => $cell[0], $cells);
        foreach (self::PAYLOADS as $payload) {
            $this->assertContains(trim($payload), array_map(fn ($value) => is_string($value) ? trim($value) : $value, $values), 'Missing text '.$payload);
        }
    }

    public function test_review_export_writes_formulas_as_text()
    {
        $items = collect(self::PAYLOADS)->map(fn ($payload, $i) => (object) [
            'id' => (string) $i,
            'nama_peserta' => $payload,
            'jenis_user' => 'Pelaku Usaha',
            'email' => 'a@example.com',
            'perusahaan' => $payload,
            'judul_pelatihan' => 'Kursus',
            'rating' => 4.5,
            'feedback' => $payload,
            'created_at' => '2026-11-14 10:00:00',
            'status_akun' => 'Aktif',
            'survey_ratings' => collect(),
        ]);

        $cells = $this->cells(new DataUlasanExport($items));
        $this->assertNoFormulaAndPayloadsAsText($cells);

        // Numbers keep their type.
        $rating = collect($cells)->first(fn ($cell) => $cell[0] === 4.5 || $cell[0] === '4.5');
        $this->assertNotNull($rating);
        $this->assertSame(DataType::TYPE_NUMERIC, $rating[1]);
    }

    public function test_ticket_and_user_exports_write_formulas_as_text()
    {
        $tickets = collect(self::PAYLOADS)->map(fn ($payload, $i) => (object) [
            'id' => (string) $i, 'code' => 'TK'.$i, 'subject' => $payload, 'description' => $payload,
            'file_support' => null, 'user_name' => $payload, 'created_at' => '2026-11-14 10:00:00',
            'status' => 'Open', 'admin_name' => $payload, 'respond' => $payload, 'respond_at' => null,
        ]);
        $this->assertNoFormulaAndPayloadsAsText($this->cells(new DataTicketExport($tickets)));

        $users = collect(self::PAYLOADS)->map(fn ($payload, $i) => (object) [
            'id' => (string) $i, 'name' => $payload, 'email' => 'a@example.com', 'phone_number' => '0812',
            'nik' => '3201234567890001', 'type' => 'Pelaku Usaha', 'type_detail' => $payload,
            'company_name' => $payload, 'address' => $payload, 'position' => $payload, 'status' => 'Aktif',
            'file_letter_assignment' => null, 'last_login_at' => null, 'email_verified_at' => null,
            'phone_number_verified_at' => null,
        ]);
        $this->assertNoFormulaAndPayloadsAsText($this->cells(new DataUserExport($users)));
    }

    public function test_formula_like_detection()
    {
        foreach (self::PAYLOADS as $payload) {
            $this->assertTrue(FormulaSafeValueBinder::isFormulaLike($payload), $payload);
        }
        foreach (['-5', '+62812', '1.5', 'Budi', '', null, 12, '- catatan'] as $value) {
            $expected = $value === '- catatan';
            $this->assertSame($expected, FormulaSafeValueBinder::isFormulaLike($value), var_export($value, true));
        }
    }
}
