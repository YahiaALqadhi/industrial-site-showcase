<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_main_public_pages_render_successfully(): void
    {
        $pages = [
            '/',
            '/about',
            '/contact',
            '/services',
            '/products',
        ];

        foreach ($pages as $path) {
            $this->get($path)->assertOk();
        }
    }
}
