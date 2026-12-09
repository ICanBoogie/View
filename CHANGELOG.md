# CHANGELOG

## v7.0.0

### New Requirements

PHP 8.4+

### New features

- `View` implements `IntoResponse`, it can be returned by actions of stateless controllers. The router turns it into a response.
- The template and layout of a view are resolved from the route of the request when the view is turned into a response, unless they were set.
- `View::$content_type` sets the content type of the response, `text/html; charset=utf-8` by default.
- `ViewProvider::view()` accepts optional `content`, `locals`, and `configure` arguments. `configure` is a closure that receives a `ViewConfigurator`, which provides chainable `template()`, `layout()`, `content_type()`, and `decorate_with()` methods.
- `View\AlterEvent` is sent by the controller that created the view, so that hooks can target specific controllers.
- Added documentation in `docs/`.
- `ViewConfigurator`, `View::$template`, `View::$layout`, and `ViewProvider::view()` document how to choose a template
  or a layout per request with the `configure` argument.
- Templates can give content to the templates rendered after them, such as their layout, with
  sections: `View::section_set()`, `section_append()`, `section_has()`, and `section_get()`.

### Deprecated Features

None

### Backward Incompatible Changes

- Requires the stateless controllers of `icanboogie/routing`.
- `RenderTrait` is removed, and so are `render()` and `render_to_string()`. Return the view created with `ViewProvider::view()` from the action instead.
- `ViewProvider::view_for_controller(ControllerAbstract)` is replaced by `ViewProvider::view(object $controller)`, any controller is supported.
- `View::$template` is nullable until the view is turned into a response.
- `View\AlterEvent` is sent by the controller instead of the view, the view is available as `$event->view`. The event also provides the `Request`, and is emitted when the view is turned into a response.

### Other changes

- Fixed: decorators receive the `content` and `view` locals, along with the locals of the view.



## v5.x to v6.0

### New Requirements

PHP 8.2+

### New features

- Added `RenderTrait` to use with `ControllerAbstract`.

### Backward Incompatible Changes

None

### Deprecated Features

None

### Other Changes

None
