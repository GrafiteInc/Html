<?php

namespace Tests\Unit;

use Grafite\Html\Tags\DropdownButton;
use Grafite\Html\Tags\DropdownButtonAction;
use Grafite\Html\Tags\DropdownButtonGroup;
use Grafite\Html\Tags\Feed;
use Grafite\Html\Tags\Nav;
use Grafite\Html\Tags\NavBar;
use Grafite\Html\Tags\NavDropdown;
use Illuminate\Support\HtmlString;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Collection::implode() plucks instead of joining when the first item is an
 * object other than an Illuminate Stringable, so an HtmlString leading the
 * items (a rendered form or component) used to empty the output.
 */
class ImplodeItemsTest extends TestCase
{
    public static function tags(): array
    {
        return [
            'DropdownButton' => [DropdownButton::class],
            'DropdownButtonAction' => [DropdownButtonAction::class],
            'DropdownButtonGroup' => [DropdownButtonGroup::class],
            'Feed' => [Feed::class],
            'Nav' => [Nav::class],
            'NavBar' => [NavBar::class],
            'NavDropdown' => [NavDropdown::class],
        ];
    }

    #[DataProvider('tags')]
    public function test_items_render_when_the_first_is_an_html_string(string $tag)
    {
        $html = $tag::make()->items([
            new HtmlString('<button class="item">First</button>'),
            '<a class="item" href="#">Second</a>',
            new HtmlString('<button class="item">Third</button>'),
        ])->render();

        $this->assertStringContainsString('<button class="item">First</button>', $html);
        $this->assertStringContainsString('<a class="item" href="#">Second</a>', $html);
        $this->assertStringContainsString('<button class="item">Third</button>', $html);
    }

    public function test_implode_items_joins_with_the_given_glue()
    {
        DropdownButton::make()->items([new HtmlString('<b>a</b>'), '<b>b</b>', null]);

        $this->assertSame('<b>a</b>|<b>b</b>|', DropdownButton::implodeItems('|'));
    }
}
