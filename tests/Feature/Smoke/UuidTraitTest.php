<?php

namespace Tests\Feature\Smoke;

use App\Models\Reference;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * App\Models\Concerns\Uuids replaces emadadly/laravel-uuid. The registration
 * guards (pendingRegistration) and every "?id=" page rely on ::uuid() turning
 * anything but an existing, well-formed UUID into ModelNotFoundException (404).
 */
class UuidTraitTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_models_get_a_uuid_primary_key()
    {
        $reference = Reference::forceCreate(['type' => 'Uji', 'label' => 'Label']);

        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $reference->id);
        $this->assertFalse($reference->incrementing);
    }

    public function test_the_uuid_of_a_saved_model_cannot_be_changed()
    {
        $reference = Reference::forceCreate(['type' => 'Uji', 'label' => 'Label']);
        $original = $reference->id;

        $reference->id = '00000000-0000-4000-8000-000000000000';
        $reference->label = 'Baru';
        $reference->save();

        $this->assertSame($original, $reference->fresh()->id);
        $this->assertSame('Baru', Reference::uuid($original)->label);
    }

    public function test_lookup_finds_an_existing_uuid()
    {
        $reference = Reference::forceCreate(['type' => 'Uji', 'label' => 'Label']);

        $this->assertTrue($reference->is(Reference::uuid($reference->id)));
        $this->assertSame(1, Reference::uuid($reference->id, false)->count());
    }

    public static function invalidIds(): array
    {
        return [
            'not a uuid' => ['abc'],
            'sql' => ["' OR '1'='1"],
            'empty' => [''],
            'null' => [null],
            'array' => [['00000000-0000-4000-8000-000000000000']],
            'unknown uuid' => ['00000000-0000-4000-8000-000000000000'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidIds')]
    public function test_anything_else_is_not_found($id)
    {
        Reference::forceCreate(['type' => 'Uji', 'label' => 'Label']);

        $this->expectException(ModelNotFoundException::class);

        Reference::uuid($id);
    }
}
