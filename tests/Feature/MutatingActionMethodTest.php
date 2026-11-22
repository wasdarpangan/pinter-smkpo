<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Reference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Route::any('.../{action}') routes: actions that change data refuse GET (405),
 * so a link cannot trigger them without a CSRF token.
 */
class MutatingActionMethodTest extends TestCase
{
    use RefreshDatabase;

    public static function mutatingGetUrls(): array
    {
        $urls = [];
        foreach (['store', 'update', 'delete', 'certificate_update', 'publish', 'unpublish'] as $a) $urls[] = "master/course/{$a}";
        foreach (['store', 'update', 'inactive', 'active', 'delete', 'destroy'] as $a) $urls[] = "master/course/category/{$a}";
        foreach (['store', 'update', 'delete'] as $a) $urls[] = "master/course/{course}/sub/{$a}";
        foreach (['store', 'update', 'delete'] as $a) $urls[] = "master/course/{course}/content/{$a}";
        foreach (['store', 'update', 'delete', 'upload'] as $a) $urls[] = "master/course/{course}/question/{$a}";
        foreach (['store', 'update', 'inactive', 'active'] as $a) $urls[] = "master/course/{course}/quiz/{$a}";
        foreach (['store', 'update', 'inactive', 'active'] as $a) $urls[] = "master/course/{course}/survey/{$a}";
        // master/survey/* is disabled entirely (always 404).
        foreach (['store-category', 'update-category', 'upload', 'delete_file', 'destroy-category', 'destroy-category-parent'] as $a) $urls[] = "sharing/document/{$a}";
        $urls[] = 'setting/app/update';
        $urls[] = 'setting/watzap/update';
        $urls[] = 'setting/app/clear_credentials';
        $urls[] = 'setting/watzap/clear_credentials';
        $urls[] = 'setting/siasn/update';
        $urls[] = 'setting/siasn/clear_credentials';
        $urls[] = 'setting/siasn/test_connection';
        $urls[] = 'setting/upload/update';
        foreach (['store', 'update', 'delete', 'update_status'] as $a) $urls[] = "ticket/{$a}";
        foreach (['like', 'comment'] as $a) $urls[] = "course/{$a}";
        foreach (['answer_save', 'remaining_time_update', 'auto_submit', 'survey_submit', 'content_done', 'process'] as $a) $urls[] = "mycourse/{$a}";
        $urls[] = 'monitoring/course/delete';
        $urls[] = 'profile/update';
        $urls[] = 'profile/update_password';
        foreach (['store', 'update', 'inactive', 'active', 'delete', 'verification', 'loginAss'] as $a) $urls[] = "management/user/{$a}";

        return array_combine($urls, array_map(fn ($url) => [$url], $urls));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('mutatingGetUrls')]
    public function test_actions_that_change_data_refuse_get(string $url)
    {
        config(['app.env' => 'local']);

        $admin = User::factory()->create(['role' => 'Super Admin', 'status' => 'Aktif', 'type' => 'Pelaku Usaha', 'phone_number' => '081200000002'])->fresh();
        $category = Reference::forceCreate(['type' => 'Kategori Pelatihan', 'label' => 'Kategori Uji', 'order' => 1]);
        $course = Course::forceCreate(['title' => 'Kursus Uji', 'category_id' => $category->id, 'type' => 'Many', 'order' => 1]);

        $this->actingAs($admin)->withSession([
            'id' => $admin->id,
            'role' => $admin->role,
            'session_version' => (int) $admin->session_version,
        ])->get('/'.str_replace('{course}', $course->id, $url).'?id='.$course->id)->assertStatus(405);
    }
}
