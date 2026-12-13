<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Trang chủ mở được khi chưa đăng nhập.
     */
    public function test_home_page_is_available_to_guests(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
