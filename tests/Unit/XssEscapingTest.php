<?php

namespace Tests\Unit;

use Carbon\Carbon;
use Grafite\Html\Tags\Accordion;
use Grafite\Html\Tags\Alert;
use Grafite\Html\Tags\Announcement;
use Grafite\Html\Tags\Avatar;
use Grafite\Html\Tags\Badge;
use Grafite\Html\Tags\Breadcrumbs;
use Grafite\Html\Tags\Calendar;
use Grafite\Html\Tags\Card;
use Grafite\Html\Tags\Carousel;
use Grafite\Html\Tags\Confetti;
use Grafite\Html\Tags\Countdown;
use Grafite\Html\Tags\Divider;
use Grafite\Html\Tags\Dock;
use Grafite\Html\Tags\DropdownButton;
use Grafite\Html\Tags\DropdownButtonAction;
use Grafite\Html\Tags\DropdownButtonGroup;
use Grafite\Html\Tags\DropdownItem;
use Grafite\Html\Tags\DropdownItemButton;
use Grafite\Html\Tags\Feed;
use Grafite\Html\Tags\FeedItem;
use Grafite\Html\Tags\Gauge;
use Grafite\Html\Tags\GithubGraph;
use Grafite\Html\Tags\GradientBackground;
use Grafite\Html\Tags\GridPattern;
use Grafite\Html\Tags\Hero;
use Grafite\Html\Tags\Image;
use Grafite\Html\Tags\ImageCompare;
use Grafite\Html\Tags\Kbd;
use Grafite\Html\Tags\LightBar;
use Grafite\Html\Tags\Lightbox;
use Grafite\Html\Tags\ListGroup;
use Grafite\Html\Tags\MagneticButton;
use Grafite\Html\Tags\Map;
use Grafite\Html\Tags\Marquee;
use Grafite\Html\Tags\Modal;
use Grafite\Html\Tags\Nav;
use Grafite\Html\Tags\NavBar;
use Grafite\Html\Tags\NavButton;
use Grafite\Html\Tags\NavDropdown;
use Grafite\Html\Tags\NavLink;
use Grafite\Html\Tags\OffCanvas;
use Grafite\Html\Tags\Parallax;
use Grafite\Html\Tags\Popover;
use Grafite\Html\Tags\Progress;
use Grafite\Html\Tags\Skeleton;
use Grafite\Html\Tags\SortTextWithIcon;
use Grafite\Html\Tags\Sparkline;
use Grafite\Html\Tags\Spinner;
use Grafite\Html\Tags\Status;
use Grafite\Html\Tags\Swap;
use Grafite\Html\Tags\Table;
use Grafite\Html\Tags\Text;
use Grafite\Html\Tags\Tilt;
use Grafite\Html\Tags\Video;
use Grafite\Html\Tags\WordSwitcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Regression tests for CWE-79: every value a tag prints is encoded for the
 * context it lands in. Markup slots (body, content, items...) are trusted
 * by design and are not covered here.
 */
class XssEscapingTest extends TestCase
{
    /** Breaks out of a double-quoted attribute and injects an element. */
    const PAYLOAD = 'x" onmouseover="alert(1)"><img src=x onerror=alert(1)>';

    /** Breaks out of a single-quoted attribute. */
    const SINGLE = "x' onmouseover='alert(1)'><img src=x onerror=alert(1)>";

    /** Breaks out of a JavaScript string and the script block. */
    const SCRIPT = "x';alert(1);//\"</script><script>alert(1)</script>";

    const URL = 'javascript:alert(1)';

    const CSS = 'red;background:url(javascript:alert(1))}</style><img src=x onerror=alert(1)>';

    protected function assertNoHtmlInjection(string $output): void
    {
        // Encoded payloads still contain the words; only a live element or a
        // live attribute is a problem.
        $this->assertStringNotContainsString('<img src=x', $output);
        $this->assertDoesNotMatchRegularExpression('/\sonmouseover=["\']alert/', $output);
    }

    protected function assertNoScriptInjection(string $output): void
    {
        $this->assertStringNotContainsString('</script><script>', $output);
        $this->assertStringNotContainsString("';alert(1)", $output);
        $this->assertStringNotContainsString('";alert(1)', $output);
    }

    protected function assertNoUrlInjection(string $output): void
    {
        $this->assertStringNotContainsStringIgnoringCase('javascript:', $output);
    }

    protected function assertNoCssInjection(string $output): void
    {
        $this->assertStringNotContainsString(';background', $output);
        $this->assertStringNotContainsString('url(javascript:', $output);
        $this->assertStringNotContainsString('</style>', $output);
        $this->assertNoHtmlInjection($output);
    }

    public static function valueFields(): array
    {
        $p = self::PAYLOAD;

        return [
            'table object cells' => [fn () => Table::make()->collection(collect([(object) ['name' => $p]]))->render()],
            'table scalar rows' => [fn () => Table::make()->keys([$p])->collection(collect([$p]))->render()],
            'table headers' => [fn () => Table::make()->headers([$p => 'name'])->collection(collect([(object) ['name' => 'a']]))->render()],
            'table sortable headers' => [fn () => Table::make()->sortable('app.sort')->headers([$p => $p])->collection(collect([(object) ['name' => 'a']]))->render()],
            'table css' => [fn () => Table::make()->css($p)->collection(collect([]))->render()],
            'alert text' => [fn () => Alert::make()->text($p)->render()],
            'alert heading' => [fn () => Alert::make()->text('a')->heading($p)->render()],
            'alert background' => [fn () => Alert::make()->text('a')->background($p)->render()],
            'announcement' => [fn () => Announcement::make()->text($p)->heading($p)->background($p)->render()],
            'card title, alt, shadow' => [fn () => Card::make()->title($p)->image('/a.png', $p)->shadow($p)->render()],
            'modal title, text, css, id' => [fn () => Modal::make()->id($p)->title($p)->text($p)->css($p)->render()],
            'popover title, css, trigger' => [fn () => Popover::make()->title($p)->css($p)->trigger($p)->render()],
            'breadcrumbs' => [fn () => Breadcrumbs::make()->items([$p => '/a'])->render()],
            'list group' => [fn () => ListGroup::make()->items([$p => '/a'])->render()],
            'image alt, class' => [fn () => Image::make()->source('/a.png')->alt($p)->css($p)->render()],
            'image src' => [fn () => Image::make()->source($p)->render()],
            'dropdown item' => [fn () => DropdownItem::make()->url('/a')->text($p)->attributes(['target' => $p])->render()],
            'dropdown item button' => [fn () => DropdownItemButton::make()->text($p)->render()],
            'dropdown button' => [fn () => DropdownButton::make()->text($p)->css($p)->menuCss($p)->attributes(['id' => $p])->render()],
            'dropdown button action' => [fn () => DropdownButtonAction::make()->text($p)->css($p)->menuCss($p)->render()],
            'dropdown button group' => [fn () => DropdownButtonGroup::make()->text($p)->css($p)->menuCss($p)->render()],
            'nav link' => [fn () => NavLink::make()->text($p)->url('/a')->render()],
            'nav button' => [fn () => NavButton::make()->text($p)->css($p)->render()],
            'nav dropdown' => [fn () => NavDropdown::make()->text($p)->render()],
            'nav bar brand, id' => [fn () => NavBar::make()->brand($p)->id($p)->render()],
            'nav attributes' => [fn () => Nav::make()->attributes([$p => 'a', 'data-x' => $p, 0 => $p, 'class' => [$p]])->render()],
            'kbd' => [fn () => Kbd::make()->text($p)->size($p)->css($p)->attributes(['id' => $p])->render()],
            'status' => [fn () => Status::make()->color($p)->thickness($p)->style($p)->offset($p)->state($p)->render()],
            'gauge' => [fn () => Gauge::make()->value('5'.$p)->min($p)->max($p)->label($p)->unit($p)->color($p)->css($p)->render()],
            'divider' => [fn () => Divider::make()->text($p)->attributes(['id' => $p])->render()],
            'dock items' => [fn () => Dock::make()->items([['label' => $p, 'href' => '/a']])->position($p)->size($p)->css($p)->render()],
            'sparkline' => [fn () => Sparkline::make()->data([1, 2, 3])->label($p)->color($p)->css($p)->width($p)->render()],
            'progress' => [fn () => Progress::make()->now($p)->min($p)->max($p)->css($p)->render()],
            'skeleton' => [fn () => Skeleton::make()->rounded($p)->animation($p)->css($p)->render()],
            'spinner' => [fn () => Spinner::make()->css($p)->render()],
            'avatar' => [fn () => Avatar::make()->image('/a.png'.$p)->size($p)->css($p)->render()],
            'lightbox' => [fn () => Lightbox::make()->items(['/a.png'.self::SINGLE])->gallery(self::SINGLE)->thumbnailCss(self::SINGLE)->render()],
            'image compare' => [fn () => ImageCompare::make()->imageA($p)->imageB($p)->width($p)->height($p)->render()],
            'carousel' => [fn () => Carousel::make()->items(collect(['/a.png'.$p]))->id($p)->render()],
            'accordion titles and lists' => [fn () => Accordion::make()->id($p)->items([$p => [$p]])->render()],
            'text' => [fn () => Text::make()->effect('fade')->text($p)->attributes(['id' => $p])->render()],
            'word switcher' => [fn () => WordSwitcher::make()->text($p)->css($p)->items(['a'])->render()],
            'offcanvas' => [fn () => OffCanvas::make()->text($p)->position($p)->backdrop($p)->css($p)->id($p)->render()],
            'feed item date' => [fn () => FeedItem::make()->date($p)->content('a')->render()],
            'badge svg' => [fn () => Badge::make()->name($p)->status($p)->color('green')->theme('flat')->render()],
            'video poster' => [fn () => Video::make()->type('video')->source('/a.mp4'.$p)->poster($p)->render()],
            'magnetic button' => [fn () => MagneticButton::make()->text($p)->url('/a'.$p)->css($p)->render()],
            'swap css' => [fn () => Swap::make()->css($p)->render()],
            'hero css' => [fn () => Hero::make()->css($p)->render()],
            'marquee css' => [fn () => Marquee::make()->content('a')->css($p)->render()],
            'confetti css' => [fn () => Confetti::make()->css($p)->render()],
            'tilt id' => [fn () => Tilt::make()->content('a')->attributes(['id' => $p])->render()],
            'parallax' => [fn () => Parallax::make()->image('/a.png'.$p)->css($p)->render()],
            'github graph css' => [fn () => GithubGraph::make()->css($p)->render()],
        ];
    }

    #[DataProvider('valueFields')]
    public function test_value_fields_are_escaped($render)
    {
        $this->assertNoHtmlInjection((string) $render());
    }

    public static function urlFields(): array
    {
        $u = self::URL;

        return [
            'breadcrumbs' => [fn () => Breadcrumbs::make()->items(['Home' => $u])->render()],
            'list group' => [fn () => ListGroup::make()->items(['Home' => $u])->render()],
            'image' => [fn () => Image::make()->source($u)->render()],
            'card image' => [fn () => Card::make()->image($u)->render()],
            'dropdown item' => [fn () => DropdownItem::make()->url($u)->text('a')->render()],
            'nav link' => [fn () => NavLink::make()->url($u)->text('a')->render()],
            'dock' => [fn () => Dock::make()->items([['label' => 'a', 'href' => $u]])->render()],
            'carousel' => [fn () => Carousel::make()->items(collect([$u]))->render()],
            'lightbox' => [fn () => Lightbox::make()->items([$u])->render()],
            'image compare' => [fn () => ImageCompare::make()->imageA($u)->imageB(" \tJaVaScRiPt:alert(1)")->render()],
            'video source' => [fn () => Video::make()->type('youtube')->source($u)->render()],
            'video poster' => [fn () => Video::make()->type('video')->source('/a.mp4')->poster($u)->render()],
            'avatar' => [fn () => Avatar::make()->image($u)->render()],
            'parallax' => [fn () => Parallax::make()->image($u)->render()],
            'magnetic button' => [fn () => MagneticButton::make()->url($u)->text('a')->render()],
            'attributes' => [fn () => Nav::make()->attributes(['href' => $u, 'formaction' => $u])->render()],
        ];
    }

    #[DataProvider('urlFields')]
    public function test_url_fields_reject_dangerous_schemes($render)
    {
        $this->assertNoUrlInjection((string) $render());
    }

    public static function scriptFields(): array
    {
        $s = self::SCRIPT;

        return [
            'popover content' => [fn () => self::withJs(Popover::class, fn () => Popover::make()->title('a')->content($s)->render())],
            'calendar id and view' => [fn () => self::withJs(Calendar::class, fn () => Calendar::make()->initialView($s)->attributes(['id' => $s])->render())],
            'calendar events' => [fn () => self::withJs(Calendar::class, fn () => Calendar::make()->items([['title' => $s]])->render())],
            'countdown id' => [fn () => self::withJs(Countdown::class, fn () => Countdown::make()->time(Carbon::now())->attributes(['id' => $s])->render())],
            'github graph id and options' => [fn () => self::withJs(GithubGraph::class, fn () => GithubGraph::make()->title($s)->linkTitle($s)->attributes(['id' => $s])->render())],
            'confetti id' => [fn () => self::withJs(Confetti::class, fn () => Confetti::make()->attributes(['id' => $s])->render())],
            'map tooltip, skin, bubbles' => [fn () => self::withJs(Map::class, fn () => Map::make()->skin($s)->marker(1, 2, $s)->bubbles([['x' => 1, 'y' => 2, 'color' => $s, 'fill' => $s, 'tooltip' => $s, 'opacity' => $s, 'radius' => $s]])->render())],
            'word switcher items' => [fn () => self::withJs(WordSwitcher::class, fn () => WordSwitcher::make()->items([$s])->delay($s)->duration($s)->render())],
            'tilt options' => [fn () => self::withJs(Tilt::class, fn () => Tilt::make()->content('a')->glare($s)->startX($s)->startY($s)->render())],
            'magnetic button options' => [fn () => self::withJs(MagneticButton::class, fn () => MagneticButton::make()->text('a')->strength($s)->radius($s)->render())],
            'announcement timeout' => [fn () => self::withJs(Announcement::class, fn () => Announcement::make()->text('a')->timeout($s)->render())],
            'hero colors and options' => [fn () => self::withJs(Hero::class, fn () => Hero::make()->color($s)->backgroundColor($s)->options(['x' => $s])->render())],
            'parallax orientation' => [fn () => self::withJs(Parallax::class, fn () => Parallax::make()->image('/a.png')->orientation($s)->render())],
            'swap id' => [fn () => self::withJs(Swap::class, fn () => Swap::make()->attributes(['id' => $s])->render())],
            'dock id' => [fn () => self::withJs(Dock::class, fn () => Dock::make()->attributes(['id' => $s])->render())],
            'text id' => [fn () => self::withJs(Text::class, fn () => Text::make()->effect('fade')->text('a')->attributes(['id' => $s])->render())],
            'sort handler' => [fn () => SortTextWithIcon::make()->text('a')->field($s)->onClick('alert(1);//')->render()],
        ];
    }

    /**
     * Render a tag and append its generated JavaScript.
     */
    protected static function withJs(string $class, callable $render): string
    {
        $html = (string) $render();

        return $html."\n".$class::js();
    }

    #[DataProvider('scriptFields')]
    public function test_values_in_javascript_cannot_break_out($render)
    {
        $output = (string) $render();

        $this->assertNoScriptInjection($output);
        $this->assertNoHtmlInjection($output);
    }

    public function test_sort_handler_only_accepts_a_function_name()
    {
        $html = SortTextWithIcon::make()->text('Name')->field('name')->onClick('alert(1);//')->render();

        $this->assertStringNotContainsString('onclick', $html);

        $html = SortTextWithIcon::make()->text('Name')->field("name');alert(1);//")->onClick('app.sort')->render();

        $this->assertStringContainsString('onclick="app.sort(\'name'.'\\'.'u0027);alert(1);\\/\\/\', \'asc\')"', $html);
    }

    public function test_hero_options_cannot_smuggle_raw_javascript()
    {
        Hero::make()->color('0xff0000')->options(['x' => '__RAW__alert(1)__RAW__', 'y' => '__EL__#a__EL__'])->render();

        $js = Hero::js();

        $this->assertStringContainsString('"color":0xff0000', $js);
        $this->assertStringContainsString('"x":"__RAW__alert(1)__RAW__"', $js);
        $this->assertStringContainsString('"y":"__EL__#a__EL__"', $js);
        $this->assertStringNotContainsString(':alert(1)', $js);
    }

    public function test_client_side_sinks_use_text_content()
    {
        Calendar::make()->render();
        $this->assertStringNotContainsString('titleEl.innerHTML', Calendar::js());

        WordSwitcher::make()->items(['a'])->render();
        $this->assertStringNotContainsString('span.innerHTML = words', WordSwitcher::js());

        GithubGraph::make()->render();
        $js = GithubGraph::js();
        $this->assertStringNotContainsString('h2.innerHTML = title', $js);
        $this->assertStringNotContainsString('a.innerHTML = link.title', $js);
        $this->assertStringNotContainsString('span.innerHTML = events', $js);
    }

    public static function cssFields(): array
    {
        $c = self::CSS;

        return [
            'grid pattern' => [fn () => GridPattern::make()->color($c)->size($c)->strokeWidth($c)->render()],
            'gradient background' => [fn () => GradientBackground::make()->colors([$c])->direction($c)->duration($c)->render()],
            'light bar' => [fn () => LightBar::make()->color($c)->height($c)->blur($c)->render()],
            'skeleton' => [fn () => Skeleton::make()->width($c)->height($c)->render()],
            'offcanvas width' => [fn () => OffCanvas::make()->width($c)->render()],
            'feed border' => [fn () => Feed::make()->borderColor($c)->items(['a'])->render()."\n".Feed::styles()],
            'feed item icon background' => [fn () => FeedItem::make()->icon('<i></i>', $c)->content('a')->render()],
            'marquee duration' => [fn () => Marquee::make()->content('a')->duration($c)->render()],
            'hero sizes' => [fn () => self::withStyles(Hero::class, fn () => Hero::make()->minHeight($c)->minWidth($c)->render())],
            'image compare color' => [fn () => self::withStyles(ImageCompare::class, fn () => ImageCompare::make()->color($c)->width($c)->height($c)->render())],
            'announcement position' => [fn () => self::withStyles(Announcement::class, fn () => Announcement::make()->text('a')->position($c)->render())],
            'avatar image' => [fn () => Avatar::make()->image('/a.png);background:url(javascript:alert(1))')->render()],
        ];
    }

    protected static function withStyles(string $class, callable $render): string
    {
        $html = (string) $render();

        return $html."\n".$class::styles();
    }

    #[DataProvider('cssFields')]
    public function test_css_values_cannot_break_out($render)
    {
        $this->assertNoCssInjection((string) $render());
    }

    public function test_eloquent_values_are_escaped_in_tables()
    {
        DB::table('users')->insert([
            'name' => '<img src=x onerror=alert(1)>',
            'email' => '"><script>alert(1)</script>@example.com',
            'password' => 'secret',
        ]);

        $users = (new XssTestUser)->newQuery()->get(['id', 'name', 'email']);

        $html = Table::make()->collection($users)->render();

        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
        $this->assertStringContainsString('&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;@example.com', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_eloquent_html_table_headers_are_escaped()
    {
        DB::table('users')->insert(['name' => 'a', 'email' => 'a@example.com', 'password' => 'secret']);

        $user = (new XssTestUser)->newQuery()->first();
        $user->htmlTableHeaders = ['name', '"><img src=x onerror=alert(1)>'];

        $html = Table::make()->collection(collect([$user]))->render();

        $this->assertNoHtmlInjection($html);
    }

    public function test_htmlable_values_stay_markup()
    {
        $markup = new HtmlString('<button class="btn">Edit</button>');

        $this->assertStringContainsString(
            '<td class="text-right"><button class="btn">Edit</button></td>',
            Table::make()->collection(collect([(object) ['name' => 'a', 'actions' => $markup]]))->render()
        );

        $this->assertStringContainsString('<b>Saved</b>', Alert::make()->text(new HtmlString('<b>Saved</b>'))->render());
        $this->assertStringContainsString('<i class="fa fa-star"></i> Star', DropdownItem::make()->url('/a')->text(new HtmlString('<i class="fa fa-star"></i> Star'))->render());
        $this->assertStringContainsString('<em>Brand</em>', NavBar::make()->brand(new HtmlString('<em>Brand</em>'))->render());
    }

    public function test_htmlable_does_not_bypass_attribute_encoding()
    {
        $html = Image::make()->source('/a.png')->alt(new HtmlString('" onerror="alert(1)'))->render();

        $this->assertStringContainsString('alt="&quot; onerror=&quot;alert(1)"', $html);
    }

    public function test_markup_slots_stay_raw()
    {
        $this->assertStringContainsString('<p>Body</p>', Card::make()->body('<p>Body</p>')->render());
        $this->assertStringContainsString('<p>Content</p>', Modal::make()->content('<p>Content</p>')->render());
        $this->assertStringContainsString('<li>Item</li>', Nav::make()->items(['<li>Item</li>'])->render());
    }

    public function test_entities_are_not_double_encoded()
    {
        $html = Alert::make()->text('Tom &amp; Jerry')->render();

        $this->assertStringContainsString('Tom &amp; Jerry', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
    }
}

class XssTestUser extends Model
{
    protected $table = 'users';

    protected $guarded = [];
}
