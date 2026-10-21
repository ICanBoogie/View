# Other formats

Views render HTML by default, the response has the `text/html; charset=utf-8` content type. Set
`content_type` on the view to render something else, such as an RSS feed:

```php
<?php

use ICanBoogie\Routing\Attribute\Get;
use ICanBoogie\View\View;
use ICanBoogie\View\ViewConfigurator;

#[Get('/articles.rss')]
public function feed(): View
{
    return $this->view_provider->view(
        $this,
        content: $this->articles->latest(10),
        configure: fn(ViewConfigurator $c) => $c
            ->template('articles/feed')
            ->layout('feed')
            ->content_type('application/rss+xml; charset=utf-8'),
    );
}
```

For JSON, a view isn't needed, return a response directly:

```php
<?php

use ICanBoogie\HTTP\Response;
use ICanBoogie\Routing\Attribute\Get;

#[Get('/articles.json')]
public function list_json(): Response
{
    return new Response(
        json_encode($this->articles->latest(10)),
        headers: [ 'Content-Type' => 'application/json' ],
    );
}
```

A view is `JsonSerializable`, it serializes its content, template, layout, and locals. It is
useful for debugging, or as a cache key.
