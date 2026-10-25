<?php

namespace Tests\Feature\Smoke;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Form markup after replacing laravelcollective/html with spatie/laravel-html
 * (App\Support\Html\Html): escaping, CSRF, old input and the markup details the
 * views relied on must stay the same.
 */
class FormHtmlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);

        Route::middleware('web')->get('/_form-html-test', function () {
            $model = (object) ['title' => 'Model "A" <b>&amp;</b>', 'type' => 'Many', 'description' => "Baris 1\n</textarea><script>x()</script>"];

            return view()->file(__DIR__.'/fixtures/form-html.blade.php', ['model' => $model])->render();
        });
    }

    public function test_values_are_escaped_and_bound_from_the_model()
    {
        $html = $this->get('/_form-html-test')->assertOk()->getContent();

        $this->assertStringContainsString('accept-charset="UTF-8"', $html);
        $this->assertStringContainsString('enctype="multipart/form-data"', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*name="_token"[^>]*value="[^"]+"/', $html);

        // Model value, escaped; an existing entity is not double encoded (same as before).
        $this->assertStringContainsString('value="Model &quot;A&quot; &lt;b&gt;&amp;&lt;/b&gt;"', $html);
        $this->assertStringNotContainsString('<script>x()</script>', $html);
        $this->assertStringContainsString('&lt;/textarea&gt;&lt;script&gt;x()&lt;/script&gt;', $html);

        // No automatic id; explicit ids are kept.
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*name="title"[^>]*id=/', $html);
        $this->assertMatchesRegularExpression('/<select[^>]*id="input-type"/', $html);

        // Textarea keeps the old default size; explicit rows win.
        $this->assertMatchesRegularExpression('/<textarea[^>]*cols="50"[^>]*rows="3"|<textarea[^>]*rows="3"[^>]*cols="50"/', $html);

        // Model value selected, placeholder present, boolean attribute rendered.
        $this->assertMatchesRegularExpression('/<option[^>]*value="Many"[^>]*selected/', $html);
        $this->assertStringContainsString('Choose ..', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*name="order"[^>]*required/', $html);

        // Password fields never echo a value.
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*type="password"[^>]*value="[^"]+"/', $html);
    }

    public function test_old_input_wins_over_the_model_value()
    {
        $html = $this->withSession(['_old_input' => ['title' => 'Lama <x>', 'type' => 'One', 'password' => 'rahasia', 'description' => 'Lama </textarea><b>tebal</b>']])
            ->get('/_form-html-test')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('value="Lama &lt;x&gt;"', $html);
        $this->assertMatchesRegularExpression('/<option[^>]*value="One"[^>]*selected/', $html);
        $this->assertStringNotContainsString('rahasia', $html);
        $this->assertStringContainsString('Lama &lt;/textarea&gt;&lt;b&gt;tebal&lt;/b&gt;</textarea>', $html);
    }
}
