<?php

namespace Test\ICanBoogie\View;

use ICanBoogie\View\SectionClosureReturnedValue;
use ICanBoogie\View\View;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function ob_get_level;

final class ViewSectionsTest extends TestCase
{
    public function test_section_never_written(): void
    {
        $view = $this->makeSUT();

        $actual = $view->section_get('sidebar');

        $this->assertNull($actual);
        $this->assertFalse($view->section_has('sidebar'));
    }

    public function test_section_written_with_empty_string(): void
    {
        $view = $this->makeSUT();
        $view->section_set('sidebar', '');

        $actual = $view->section_has('sidebar');

        $this->assertTrue($actual);
        $this->assertSame('', $view->section_get('sidebar'));
    }

    public function test_section_set_replaces(): void
    {
        $view = $this->makeSUT();
        $view->section_set('sidebar', 'one');
        $view->section_append('sidebar', 'two');
        $view->section_set('sidebar', '<three>');

        $actual = $view->section_get('sidebar');

        $this->assertSame('<three>', $actual);
    }

    public function test_section_append(): void
    {
        $view = $this->makeSUT();
        $view->section_append('actions', 'one,');
        $view->section_append('actions', function (): void {
            echo 'two';
        });

        $actual = $view->section_get('actions');

        $this->assertSame('one,two', $actual);
    }

    public function test_section_set_captures_the_output_of_a_closure(): void
    {
        $view = $this->makeSUT();
        $view->section_set('sidebar', function (): void {
            echo 'captured';
        });

        $actual = $view->section_get('sidebar');

        $this->assertSame('captured', $actual);
    }

    public function test_section_append_within_the_same_section(): void
    {
        $view = $this->makeSUT();
        $view->section_append('actions', function () use ($view): void {
            $view->section_append('actions', 'inner,');
            echo 'outer';
        });

        $actual = $view->section_get('actions');

        $this->assertSame('inner,outer', $actual);
    }

    public function test_closure_must_not_return_a_value(): void
    {
        $view = $this->makeSUT();
        $view->section_set('sidebar', 'original');
        $level = ob_get_level();

        try {
            $view->section_set('sidebar', fn() => 'returned');
            $this->fail("Expected " . SectionClosureReturnedValue::class);
        } catch (SectionClosureReturnedValue $e) {
            $this->assertStringContainsString('`sidebar`', $e->getMessage());
        }

        $this->assertSame('original', $view->section_get('sidebar'));
        $this->assertSame($level, ob_get_level());
    }

    public function test_failing_closure_leaves_the_section_untouched(): void
    {
        $view = $this->makeSUT();
        $view->section_set('sidebar', 'original');
        $level = ob_get_level();
        $failure = new RuntimeException();

        try {
            $view->section_append('sidebar', function () use ($failure): void {
                echo 'partial output';
                ob_start();

                throw $failure;
            });
            $this->fail("Expected " . RuntimeException::class);
        } catch (RuntimeException $e) {
            $this->assertSame($failure, $e);
        }

        $this->assertSame('original', $view->section_get('sidebar'));
        $this->assertSame($level, ob_get_level());
    }

    public function test_layout_and_decorators_read_the_sections_of_the_template_and_partials(): void
    {
        $view = $this->makeSUT();
        $view->template = 'sections/page';
        $view->layout = 'sections';
        $view->decorate_with('sections-decorator');
        $view['name'] = 'Madonna';

        $expected = <<<EOT
        decorator name: Madonna
        decorator actions: edit,delete
        layout sidebar: Madonna
        layout actions: edit,delete
        body

        EOT;

        $actual = $view->render();

        $this->assertSame($expected, $actual);
    }

    public function test_sections_written_during_a_render_are_discarded(): void
    {
        $view = $this->makeSUT();
        $view->template = 'sections/page';
        $view->layout = 'sections';
        $view['name'] = 'Madonna';
        $view->section_set('actions', 'archive,');

        $first = $view->render();
        $actual = $view->render();

        $this->assertStringContainsString('layout actions: archive,edit,delete', $first);
        $this->assertSame($first, $actual);
        $this->assertSame('archive,', $view->section_get('actions'));
        $this->assertFalse($view->section_has('sidebar'));
    }

    public function test_sections_are_restored_when_a_render_fails(): void
    {
        $view = $this->makeSUT();
        $view->template = 'sections/failure';
        $view->section_set('actions', 'archive');

        try {
            $view->render();
            $this->fail("Expected " . RuntimeException::class);
        } catch (RuntimeException) {
        }

        $this->assertSame('archive', $view->section_get('actions'));
    }

    private function makeSUT(): View
    {
        return new View(get_renderer());
    }
}
