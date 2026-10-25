<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Form fields sent as arrays (e.g. username[]=) are rejected by validation
 * instead of crashing the request with a server error.
 */
class MalformedInputTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Validator::extend('captcha', fn () => true);
        config(['app.env' => 'local']);
    }

    public function test_login_with_array_fields_is_a_validation_error()
    {
        $this->post('/login', ['username' => ['budi@contoh.id'], 'password' => ['Rahasia#1']])
            ->assertStatus(302)
            ->assertSessionHasErrors(['username', 'password']);
    }

    public function test_forgot_password_with_an_array_number_is_a_validation_error()
    {
        $this->post('/password/send_otp', ['g-recaptcha-response' => 'stub', 'phone_number' => ['081234567890']])
            ->assertStatus(302)
            ->assertSessionHasErrors('phone_number');
    }
}
