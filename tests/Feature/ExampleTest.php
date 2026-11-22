<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        // الصفحة الرئيسية تتطلب تسجيل الدخول، فالسلوك الصحيح هو التحويل لصفحة الدخول.
        $response = $this->get('/');

        $response->assertStatus(302);
    }
}
