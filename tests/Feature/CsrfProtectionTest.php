<?php

namespace Tests\Feature;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class CsrfProtectionTest extends TestCase
{
    public function test_login_form_contains_a_csrf_token_field(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="_token"', false);
    }

    public function test_web_post_route_keeps_laravels_csrf_middleware(): void
    {
        $route = app('router')->getRoutes()->getByName('login.store');

        $this->assertNotNull($route);
        $this->assertContains('web', $route->middleware());

    }

    public function test_post_request_without_a_valid_csrf_token_is_rejected(): void
    {
        $session = new Store('csrf-test', new ArraySessionHandler(120));
        $session->start();

        $request = Request::create('/csrf-test', 'POST');
        $request->setLaravelSession($session);

        $middleware = new class(app(), app('encrypter')) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        };

        $this->expectException(TokenMismatchException::class);

        $middleware->handle($request, fn () => new Response());
    }
}
