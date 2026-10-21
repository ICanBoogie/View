<?php

namespace Test\ICanBoogie\View;

use ICanBoogie\HTTP\Request;
use ICanBoogie\Routing\IntoResponse;
use ICanBoogie\Routing\Route;
use ICanBoogie\View\LayoutResolver;
use ICanBoogie\View\ViewConfigurator;
use ICanBoogie\View\ViewProvider;
use PHPUnit\Framework\TestCase;

final class ViewProviderTest extends TestCase
{
    private ViewProvider $view_provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->view_provider = new ViewProvider\Basic(
            get_renderer(),
            new class () implements LayoutResolver {
                public function resolve_layout(Route $route): string
                {
                    return 'default';
                }
            }
        );
    }

    public function test_view(): void
    {
        $actual = $this->view_provider->view(
            $this,
            "MADONNA",
            locals: [ "a" => "a" ],
        );

        $this->assertSame("MADONNA", $actual->content);
        $this->assertNull($actual->template);
        $this->assertNull($actual->layout);
        $this->assertSame([ "a" => "a" ], $actual->locals);
    }

    public function test_configure(): void
    {
        $request = Request::from('/');
        $request->context->add(new Route('/', 'json'));

        $actual = $this->view_provider->view(
            $this,
            locals: [ "a" => "a" ],
            configure: fn(ViewConfigurator $c) => $c
                ->template('json')
                ->layout('custom')
                ->content_type('application/rss+xml; charset=utf-8')
                ->decorate_with('decorator'),
        );

        $this->assertSame('json', $actual->template);
        $this->assertSame('custom', $actual->layout);

        $this->assertSame('application/rss+xml; charset=utf-8', $actual->content_type);
        $this->assertSame('a', $actual['a']);
        $this->assertSame(
            'application/rss+xml',
            $actual->into_response($request)->headers->content_type->type
        );
    }

    public function test_defaults_are_resolved_from_route_when_turned_into_response(): void
    {
        $view = $this->view_provider->view($this);
        $this->assertNull($view->template);
        $this->assertNull($view->layout);

        $request = Request::from('/');
        $request->context->add(new Route('/', 'json'));

        $view->into_response($request);

        $this->assertSame('json', $view->template);
        $this->assertSame('default', $view->layout);
    }

    public function test_into_response_does_not_override_template(): void
    {
        $view = $this->view_provider->view($this);
        $view->template = 'json';

        $request = Request::from('/');
        $request->context->add(new Route('/', 'articles:show'));

        $response = $view->into_response($request);

        $this->assertSame('json', $view->template);
        $this->assertSame('text/html', $response->headers->content_type->type);
    }
}
