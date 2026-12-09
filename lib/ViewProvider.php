<?php

namespace ICanBoogie\View;

use Closure;

interface ViewProvider
{
    /**
     * Provides a new view for a controller.
     *
     * The template and layout are resolved from the route when the view is turned into a response,
     * unless they were set.
     *
     * @param array<string, mixed>|null $locals
     * @param (Closure(ViewConfigurator): mixed)|null $configure
     *     Configures the view, after the other arguments were applied. The return value is ignored,
     *     which allows arrow functions.
     *
     * @see ViewConfigurator
     * @link ../docs/TemplatesAndLayouts.md
     */
    public function view(
        object $controller,
        mixed $content = null,
        ?array $locals = null,
        ?Closure $configure = null,
    ): View;
}
