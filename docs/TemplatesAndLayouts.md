# Templates and layouts

Views are rendered with a _template_ and a _layout_. The template renders the content of the view,
while the layout _decorates_ the result. For instance an `articles/list` template renders a
collection of articles, and a `page` layout decorates it with the layout of the website.

The names are not paths. The `Renderer` of [icanboogie/render][] resolves them with its template
resolver, and renders them with the engine matching their extension. Because templates are usually
organized as a hierarchy in an application, they can be replaced to better suit it.

All templates receive the `content` and `view` locals, along with the locals of the view.



## Template

The template is resolved when the view is turned into a response:

1. The `template` of the view, if it was set e.g. with
   `view($this, configure: fn(ViewConfigurator $c) => $c->template('articles/overview'))`.
2. The action of the route, where the separator is replaced by `/`: `articles:show` gives
   `articles/show`.



## Layout

The layout is resolved when the view is turned into a response:

1. The `layout` of the view, if it was set.
2. As decided by the `LayoutResolver`. `LayoutResolver\Basic` uses:
    - `admin` if the action of the route starts with `admin:`.
    - `home` if the pattern of the route is `/` and the layout exists.
    - `page` if the layout exists.
    - `default` otherwise.

To use another strategy, implement `LayoutResolver`, the route is its only argument.

Set `layout` on the view to override the layout of an action:

```php
<?php

public function dashboard(): View
{
    return $this->view_provider->view(
        $this,
        content: $this->stats(),
        configure: fn(ViewConfigurator $c) => $c->layout('admin'),
    );
}
```



## Decorators

A view can be decorated with additional layouts, applied after the layout. The first decorator added
is the outermost:

```php
<?php

$view->decorate_with('document'); // wraps `sidebar`
$view->decorate_with('sidebar'); // wraps the layout
```



## Partials

`partial()` renders a partial template with the renderer of the view. The view is passed to the
partial, as the `view` local.

```php
<?php

echo $view->partial('articles/overview', $article, [ 'show_author' => false ]);
```



## Sections

Sections let a template give content to the templates rendered after it, such as its layout. The
variables a template defines are not available to its layout, use a section instead.

Sections are for content that templates produce, usually markup. A value known before the view is
rendered, such as the title of a page, should be a local: the template, the layout, and the
decorators all receive it.

A section is written with `section_set()`, which replaces its content, or `section_append()`, which
adds to it. The content is either a string, or a closure that echoes it:

```php
<?php // templates/articles/show.phtml ?>

<?php $view->section_set('sidebar', $view->partial('articles/related', $content->related)) ?>

<?php $view->section_append('page_actions', function () use ($content) { ?>
    <a href="<?= htmlspecialchars($content->edit_url) ?>">Edit</a>
<?php }) ?>
```

> [!WARNING]
> A string is inserted as is, it is up to you to escape it.

A closure must echo the content. `SectionClosureReturnedValue` is thrown if it returns a value, as
`fn() => $view->partial('navigation')` would. Pass the string itself instead.

`section_get()` returns the content of a section, or `null` if it was never written. `section_has()`
tells whether it was written, even with an empty string.

```php
<?php // templates/@page.phtml ?>

<aside><?= $view->section_get('sidebar') ?? $view->partial('navigation') ?></aside>

<?php if ($view->section_has('page_actions')) { ?>
    <nav><?= $view->section_get('page_actions') ?></nav>
<?php } ?>

<?= $content ?>
```

Sections can only be read by what is rendered after they are written: first the template, then the
layout, then the decorators, from the innermost to the outermost. Define a default where the section
is read, with `??`, because a `section_set()` in the layout would replace what the template wrote.

Sections belong to a view. Its template, layout, decorators, and partials share them, but another
view rendered by one of these templates has its own. What is written while a view is rendered is
discarded afterwards, while sections written before, by an event hook for instance, are kept.
