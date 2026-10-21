<?php

namespace ICanBoogie\View;

/**
 * Chainable setters for a view, so that it can be configured from an arrow function.
 *
 * @see ViewProvider::view()
 */
final readonly class ViewConfigurator
{
    public function __construct(
        private View $view,
    ) {
    }

    public function template(string $template): self
    {
        $this->view->template = $template;

        return $this;
    }

    public function layout(string $layout): self
    {
        $this->view->layout = $layout;

        return $this;
    }

    public function content_type(string $content_type): self
    {
        $this->view->content_type = $content_type;

        return $this;
    }

    public function decorate_with(string $template): self
    {
        $this->view->decorate_with($template);

        return $this;
    }
}
