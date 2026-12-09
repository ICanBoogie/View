<?php

namespace ICanBoogie\View;

use ArrayAccess;
use Closure;
use ICanBoogie\HTTP\Request;
use ICanBoogie\HTTP\Response;
use ICanBoogie\OffsetNotDefined;
use ICanBoogie\Render\Renderer;
use ICanBoogie\Render\RenderOptions;
use ICanBoogie\Routing\IntoResponse;
use JsonSerializable;
use Stringable;

use function array_key_exists;
use function array_merge;
use function array_reverse;
use function is_string;
use function ob_end_clean;
use function ob_get_contents;
use function ob_get_level;
use function ob_start;

/**
 * A view.
 *
 * @implements ArrayAccess<string, mixed>
 */
class View implements ArrayAccess, JsonSerializable, Stringable, IntoResponse
{
    public const string LOCAL_CONTENT = 'content';
    public const string LOCAL_VIEW = 'view';

    /**
     * The content to render.
     */
    public mixed $content = null;

    /**
     * The name of the template that should render the content.
     *
     * @see ViewConfigurator::template() To set it from the `configure` argument of `ViewProvider::view()`.
     */
    public ?string $template = null;

    /**
     * The name of the layout that should decorate the content.
     *
     * @see ViewConfigurator::layout() To set it from the `configure` argument of `ViewProvider::view()`.
     */
    public ?string $layout = null;

    /**
     * The content type of the response.
     */
    public string $content_type = 'text/html; charset=utf-8';

    /**
     * View's variables.
     *
     * @var array<string, mixed>
     */
    public array $locals = [];

    /**
     * @param (Closure(View, Request): void)|null $prepare
     *     Completes the view, with its default template and layout for instance, when it is turned
     *     into a response. The route of the request is available in its context.
     */
    public function __construct(
        public readonly Renderer $renderer,
        private readonly ?Closure $prepare = null,
    ) {
    }

    public function into_response(Request $request): Response
    {
        if ($this->prepare) {
            ($this->prepare)($this, $request);
        }

        return new Response($this->render(), headers: [

            'Content-Type' => $this->content_type,

        ]);
    }

    public function __toString(): string
    {
        return $this->render();
    }

    /**
     * @inheritdoc
     *
     * @return array{ content: mixed, template: ?string, layout: ?string, locals: array<string, mixed> }
     */
    public function jsonSerialize(): array
    {
        return [

            'content' => $this->content,
            'template' => $this->template,
            'layout' => $this->layout,
            'locals' => $this->locals

        ];
    }

    /**
     * @param string $offset
     */
    public function offsetExists(mixed $offset): bool
    {
        return array_key_exists($offset, $this->locals);
    }

    /**
     * @param string $offset
     *
     * @throws OffsetNotDefined if the offset is not defined.
     */
    public function offsetGet(mixed $offset): mixed
    {
        if (!$this->offsetExists($offset)) {
            throw new OffsetNotDefined(offset: $offset, container: $this);
        }

        return $this->locals[$offset];
    }

    /**
     * @param string $offset
     */
    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->locals[$offset] = $value;
    }

    /**
     * @param string $offset
     */
    public function offsetUnset(mixed $offset): void
    {
        unset($this->locals[$offset]);
    }

    /**
     * Assign multiple variables.
     *
     * @param array<string, mixed> $locals
     *
     * @return $this
     */
    public function assign(array $locals): self
    {
        $this->locals = array_merge($this->locals, $locals);

        return $this;
    }

    /**
     * Additional layout templates to decorate the rendered content with.
     *
     * @var string[]
     */
    private array $decorators = [];

    /**
     * Add a template to decorate the content with. The first template added is the outermost.
     */
    public function decorate_with(string $template): void
    {
        $this->decorators[] = $template;
    }

    /**
     * @param array<string, mixed> $locals
     */
    private function decorate(string $content, array $locals): string
    {
        $decorators = array_reverse($this->decorators);

        foreach ($decorators as $template) {
            $content = $this->renderer->render(
                $content,
                new RenderOptions(layout: $template, locals: $locals)
            );
        }

        return $content;
    }

    /**
     * Content that templates provide to the templates rendered after them.
     *
     * @var array<string, string>
     */
    private array $sections = [];

    /**
     * Sets the content of a section, replacing any previous content.
     *
     * @param (Closure(): mixed)|string $content
     *     Either the content, inserted as is, without escaping, or a closure that echoes it.
     *
     * @throws SectionClosureReturnedValue if the closure returns a value.
     */
    public function section_set(string $name, Closure|string $content): void
    {
        $this->sections[$name] = $this->resolve_section_content($name, $content);
    }

    /**
     * Appends content to a section, which is created if needed.
     *
     * @param (Closure(): mixed)|string $content
     *     Either the content, inserted as is, without escaping, or a closure that echoes it.
     *
     * @throws SectionClosureReturnedValue if the closure returns a value.
     */
    public function section_append(string $name, Closure|string $content): void
    {
        // Resolved first, because a closure may itself append to the section.
        $appended = $this->resolve_section_content($name, $content);

        $this->sections[$name] = ($this->sections[$name] ?? '') . $appended;
    }

    /**
     * Whether a section was written, even with an empty string.
     */
    public function section_has(string $name): bool
    {
        return array_key_exists($name, $this->sections);
    }

    /**
     * Returns the content of a section, or `null` if it was never written.
     */
    public function section_get(string $name): ?string
    {
        return $this->sections[$name] ?? null;
    }

    /**
     * @param (Closure(): mixed)|string $content
     */
    private function resolve_section_content(string $name, Closure|string $content): string
    {
        if (is_string($content)) {
            return $content;
        }

        $level = ob_get_level();
        ob_start();

        try {
            $returned = $content();
            $output = (string) ob_get_contents();
        } finally {
            // The closure may have failed with buffers of its own still open.
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }

        if ($returned !== null) {
            throw new SectionClosureReturnedValue($name);
        }

        return $output;
    }

    /**
     * Render the content with template, layout, and decorators.
     *
     * Sections written while rendering are discarded afterwards, so that the view can be rendered
     * again.
     */
    public function render(): string
    {
        $sections = $this->sections;
        $locals = [
            self::LOCAL_CONTENT => $this->content,
            self::LOCAL_VIEW => $this,
        ] + $this->locals;

        try {
            return $this->decorate(
                $this->renderer->render(
                    $this->content,
                    new RenderOptions(
                        template: $this->template,
                        layout: $this->layout,
                        locals: $locals,
                    )
                ),
                $locals,
            );
        } finally {
            $this->sections = $sections;
        }
    }

    /**
     * Renders a partial template.
     *
     * @param array<string, mixed> $locals
     */
    public function partial(string $template, mixed $content = null, array $locals = []): string
    {
        return $this->renderer->render(
            $content,
            new RenderOptions(
                partial: $template,
                locals: [
                    self::LOCAL_VIEW => $this,
                ] + $locals
            )
        );
    }
}
