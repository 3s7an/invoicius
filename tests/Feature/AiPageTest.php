<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AiPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_signed_in_user_see_the_guide_with_the_address(): void
    {
        $guide = fn (AssertableInertia $page) => $page
            ->component('Ai')
            ->where('mcp_url', url('/mcp'))
            ->where('mcp_enabled', true);

        $this->get('/ai')->assertOk()->assertInertia($guide);
        $this->actingAs(User::factory()->create())->get('/ai')->assertOk()->assertInertia($guide);
    }

    public function test_guide_and_links_disappear_when_the_server_is_turned_off(): void
    {
        config(['invoicius.mcp_web_enabled' => false]);

        $this->get('/ai')->assertNotFound();
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('mcp_enabled', false));
    }
}
