<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Reference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Search filters pass user input as bound parameters: the input never becomes
 * part of the SQL text. Checked on the SQL sent to the driver (beforeExecuting),
 * so it also holds on SQLite, where the PostgreSQL-only ilike cannot run.
 */
class SqlInjectionFilterTest extends TestCase
{
    use RefreshDatabase;

    private const PAYLOAD = "zz' OR '1'='1";

    public static function filterPages(): array
    {
        $p = urlencode(self::PAYLOAD);

        return [
            'manajemen user' => ["management/user/index?email={$p}&name={$p}&phone_number={$p}&nik={$p}&role={$p}&status={$p}"],
            'monitoring pelatihan' => ["monitoring/course/index?title={$p}&name={$p}&certificate_number={$p}&status={$p}"],
            'monitoring ulasan' => ["monitoring/ulasan/index?title={$p}&name={$p}&rating={$p}"],
            'export ulasan' => ["monitoring/ulasan/export?title={$p}&name={$p}&rating={$p}"],
            'tiket' => ["ticket/list?code={$p}&subject={$p}&description={$p}&status={$p}&respond={$p}"],
            'master pelatihan' => ["master/course/index?title={$p}&description={$p}&category={$p}"],
            'master kategori' => ["master/course/category/index?label={$p}"],
            'master submateri' => ["master/course/{course}/sub/index?title={$p}&description={$p}&category={$p}"],
            'master konten' => ["master/course/{course}/content/index?title={$p}&description={$p}&type={$p}"],
            'master pertanyaan' => ["master/course/{course}/question/index?type={$p}&label={$p}&answers={$p}"],
            'master kuis' => ["master/course/{course}/quiz/index?title={$p}&category={$p}"],
            'master survei pelatihan' => ["master/course/{course}/survey/index?label={$p}"],
            'katalog' => ["course/list?q={$p}"],
            'pembelajaran saya' => ["mycourse/index?q={$p}"],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('filterPages')]
    public function test_filter_input_is_bound_and_never_part_of_the_sql(string $url)
    {
        config(['app.env' => 'local']);

        $admin = User::factory()->create(['role' => 'Super Admin', 'status' => 'Aktif', 'type' => 'Pelaku Usaha', 'phone_number' => '081200000001'])->fresh();
        $category = Reference::forceCreate(['type' => 'Kategori Pelatihan', 'label' => 'Kategori Uji', 'order' => 1]);
        $course = Course::forceCreate(['title' => 'Kursus Uji', 'category_id' => $category->id, 'type' => 'Many', 'order' => 1]);

        $statements = [];
        DB::connection()->beforeExecuting(function ($query, $bindings) use (&$statements) {
            $statements[] = [$query, $bindings];
        });

        $response = $this->actingAs($admin)->withSession([
            'id' => $admin->id,
            'role' => $admin->role,
            'session_version' => (int) $admin->session_version,
        ])->get('/'.str_replace('{course}', $course->id, $url));

        $bound = false;
        foreach ($statements as [$query, $bindings]) {
            $this->assertStringNotContainsString("OR '1'='1", $query, 'Input ended up in the SQL text: '.$query);
            foreach ($bindings as $value) {
                if (is_string($value) && str_contains($value, "zz")) {
                    $bound = true;
                }
            }
        }
        $this->assertTrue($bound, 'The filter value was not sent as a bound parameter.');

        // ilike only exists on PostgreSQL: there the filtered page must still work.
        if (DB::connection()->getDriverName() === 'pgsql') {
            $response->assertOk();
        }
    }
}
