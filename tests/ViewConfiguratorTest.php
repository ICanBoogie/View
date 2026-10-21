<?php

namespace Test\ICanBoogie\View;

use ICanBoogie\View\View;
use ICanBoogie\View\ViewConfigurator;
use PHPUnit\Framework\TestCase;

final class ViewConfiguratorTest extends TestCase
{
    public function test_setters_are_chainable_and_configure_the_view(): void
    {
        $view = new View(get_renderer());
        $view->content = 'CONTENT';
        $view->assign([ 'v1' => 'V1', 'v2' => 'V2' ]);
        $sut = new ViewConfigurator($view);

        $actual = $sut
            ->template('decorated')
            ->layout('custom')
            ->content_type('application/rss+xml')
            ->decorate_with('decorator');

        $this->assertSame($sut, $actual);
        $this->assertSame('decorated', $view->template);
        $this->assertSame('custom', $view->layout);
        $this->assertSame('application/rss+xml', $view->content_type);

        $rendered = $view->render();
        $this->assertStringContainsString('<DECORATED>', $rendered);
        $this->assertStringContainsString('CONTENT: CONTENT|', $rendered);
    }
}
