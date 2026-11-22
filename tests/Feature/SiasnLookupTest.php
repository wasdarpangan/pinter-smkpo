<?php

namespace Tests\Feature;

use App\Services\Siasn\EmployeeLookup;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Public NIP lookup of the Pengawas registration (POST get/employee).
 */
class SiasnLookupTest extends TestCase
{
    private const NIP = '199001012020121001';

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local', 'siasn.base_url' => 'https://siasn.test/']);
        // The gateway login is a plain curl call; the lookup itself is faked below.
        $this->app->instance(EmployeeLookup::class, new class extends EmployeeLookup {
            protected function accessToken(): ?string
            {
                return 'token-rahasia';
            }
        });
    }

    private function fakeEmployee(): void
    {
        Http::fake([
            'siasn.test/gateway/api/v2/employee/*' => Http::response(['data' => [
                'nip' => self::NIP,
                'namalengkap' => 'Budi Santoso',
                'email' => 'budi.santoso@pom.go.id',
                'tgl_lahir' => '1990-01-01',
                'jabatan' => ['nama_jabatan' => 'Pengawas Farmasi'],
                'satker' => ['satker_top_nama' => 'BPOM'],
            ]]),
        ]);
    }

    public function test_only_the_form_fields_are_returned_and_the_email_is_masked()
    {
        $this->fakeEmployee();

        $response = $this->post('/get/employee', ['nip' => self::NIP])->assertOk();

        $response->assertExactJson([
            'status' => 'OK',
            'message' => null,
            'name' => 'Budi Santoso',
            'position' => 'Pengawas Farmasi',
            'email' => 'bu***@pom.go.id',
            'phone' => null,
            'nik' => null,
            'work_unit_name' => 'BPOM',
        ]);
        $this->assertStringNotContainsString('budi.santoso@pom.go.id', $response->getContent());

        Http::assertSent(fn (HttpRequest $request) => $request->url() === 'https://siasn.test/gateway/api/v2/employee/'.self::NIP
            && $request->hasHeader('Authorization', 'Bearer token-rahasia'));
    }

    public function test_a_nip_that_is_not_18_digits_never_reaches_siasn()
    {
        Http::fake();

        foreach (['19900101202012100A', '1990010120201210011', '19900101202012100', '../auth/login?x=1234', '199001012020121001/../x', ''] as $nip) {
            $this->post('/get/employee', ['nip' => $nip])->assertOk()->assertJson(['status' => 'ERROR', 'message' => 'NIP wajib 18 digit angka.']);
        }
        $this->post('/get/employee', ['nip' => [self::NIP]])->assertJson(['status' => 'ERROR']);

        Http::assertNothingSent();
    }

    public function test_redirects_from_the_gateway_are_not_followed()
    {
        Http::fake([
            'siasn.test/*' => Http::response('', 302, ['Location' => 'https://evil.example/collect']),
            'evil.example/*' => Http::response(['data' => ['nip' => self::NIP]]),
        ]);

        $this->post('/get/employee', ['nip' => self::NIP])->assertJson(['status' => 'ERROR']);
        Http::assertNotSent(fn (HttpRequest $request) => str_contains($request->url(), 'evil.example'));
    }

    public function test_an_unknown_nip_answers_not_found()
    {
        Http::fake(['siasn.test/*' => Http::response(['data' => null])]);

        $this->post('/get/employee', ['nip' => self::NIP])
            ->assertJson(['status' => 'ERROR', 'message' => 'NIP / NIK ('.self::NIP.') Tidak Ditemukan']);
    }

    public function test_the_masked_email_still_passes_the_registration_email_rule()
    {
        $this->assertSame('bu***@pom.go.id', EmployeeLookup::maskEmail('budi@pom.go.id'));
        $this->assertSame('a***@pom.go.id', EmployeeLookup::maskEmail('ab@pom.go.id'));
        $this->assertNull(EmployeeLookup::maskEmail(null));

        // The Pengawas form submits the (masked) value; RegisterController replaces it
        // with the address from SIASN, but the field still has to pass validation.
        $validator = validator(['email' => 'bu***@pom.go.id'], ['email' => 'required|email:rfc,filter|max:100']);
        $this->assertFalse($validator->fails());
    }
}
