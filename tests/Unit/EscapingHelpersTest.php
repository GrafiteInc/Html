<?php

namespace Tests\Unit;

use Grafite\Html\Tags\HtmlComponent;
use Illuminate\Support\HtmlString;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EscapingHelpersTest extends TestCase
{
    public function test_escape_encodes_markup_and_quotes()
    {
        $this->assertSame(
            '&lt;img src=x onerror=alert(1)&gt; &quot;a&quot; &#039;b&#039;',
            HtmlComponent::escape('<img src=x onerror=alert(1)> "a" \'b\'')
        );
    }

    public function test_escape_passes_htmlable_through()
    {
        $this->assertSame('<b>Bold</b>', HtmlComponent::escape(new HtmlString('<b>Bold</b>')));
    }

    public function test_escape_does_not_double_encode()
    {
        $this->assertSame('Tom &amp; Jerry &lt;3', HtmlComponent::escape('Tom &amp; Jerry <3'));
    }

    public function test_escape_handles_null_numbers_and_arrays()
    {
        $this->assertSame('', HtmlComponent::escape(null));
        $this->assertSame('42', HtmlComponent::escape(42));
        $this->assertSame('[&quot;&lt;a&gt;&quot;]', HtmlComponent::escape(['<a>']));
    }

    public function test_escape_attribute_never_trusts_htmlable()
    {
        $this->assertSame(
            '&quot; onmouseover=&quot;alert(1)',
            HtmlComponent::escapeAttribute(new HtmlString('" onmouseover="alert(1)'))
        );
    }

    public function test_escape_handler_keeps_single_quotes_but_not_double_quotes()
    {
        $this->assertSame(
            "save('a') &quot;&gt;&lt;img&gt;",
            HtmlComponent::escapeHandler("save('a') \"><img>")
        );
    }

    public static function safeUrls(): array
    {
        return [
            'absolute' => ['https://example.com/a?b=1&c=2', 'https://example.com/a?b=1&amp;c=2'],
            'http' => ['http://example.com', 'http://example.com'],
            'relative path' => ['/users/1', '/users/1'],
            'relative file' => ['images/a.png', 'images/a.png'],
            'fragment' => ['#top', '#top'],
            'query' => ['?page=2', '?page=2'],
            'mailto' => ['mailto:a@example.com', 'mailto:a@example.com'],
            'tel' => ['tel:+15555555555', 'tel:+15555555555'],
            'protocol relative' => ['//cdn.example.com/a.js', '//cdn.example.com/a.js'],
            'colon after path' => ['/search?q=a:b', '/search?q=a:b'],
        ];
    }

    #[DataProvider('safeUrls')]
    public function test_safe_url_keeps_allowed_urls($url, $expected)
    {
        $this->assertSame($expected, HtmlComponent::safeUrl($url));
    }

    public static function unsafeUrls(): array
    {
        return [
            'javascript' => ['javascript:alert(1)'],
            'mixed case with leading tab' => ["\tJaVaScRiPt:alert(1)"],
            'tab inside scheme' => ["java\tscript:alert(1)"],
            'newline inside scheme' => ["java\nscript:alert(1)"],
            'entity encoded colon' => ['javascript&colon;alert(1)'],
            'numeric entity' => ['javascript&#58;alert(1)'],
            'vbscript' => ['vbscript:msgbox(1)'],
            'data html' => ['data:text/html,<script>alert(1)</script>'],
            'data image without flag' => ['data:image/png;base64,iVBORw0KGgo='],
            'data svg' => ['data:image/svg+xml,<svg onload=alert(1)>'],
        ];
    }

    #[DataProvider('unsafeUrls')]
    public function test_safe_url_rejects_dangerous_schemes($url)
    {
        $this->assertSame('#', HtmlComponent::safeUrl($url));
        $this->assertSame('', HtmlComponent::safeUrl($url, ''));
    }

    public function test_safe_url_allows_raster_data_images_when_asked()
    {
        $url = 'data:image/png;base64,iVBORw0KGgo=';

        $this->assertSame($url, HtmlComponent::safeUrl($url, '', true));
        $this->assertSame('', HtmlComponent::safeUrl('data:image/svg+xml,<svg onload=alert(1)>', '', true));
    }

    public function test_safe_url_encodes_attribute_breakouts()
    {
        $this->assertSame(
            'https://example.com/&quot;&gt;&lt;img src=x&gt;',
            HtmlComponent::safeUrl('https://example.com/"><img src=x>')
        );
    }

    public function test_safe_url_schemes_are_configurable()
    {
        $this->assertSame('#', HtmlComponent::safeUrl('ftp://example.com'));

        config(['html.allowed-url-schemes' => ['https', 'ftp']]);

        $this->assertSame('ftp://example.com', HtmlComponent::safeUrl('ftp://example.com'));
        $this->assertSame('#', HtmlComponent::safeUrl('http://example.com'));
    }

    public function test_css_url_cannot_leave_the_declaration()
    {
        $this->assertSame('url(&quot;https://example.com/a%29%3Bcolor:red&quot;)', HtmlComponent::cssUrl('https://example.com/a);color:red'));
        $this->assertSame('none', HtmlComponent::cssUrl('javascript:alert(1)'));
        $this->assertSame('url(&quot;/a%20b.png&quot;)', HtmlComponent::cssUrl('/a%20b.png'));
    }

    public function test_css_value_strips_declaration_breakouts()
    {
        $this->assertSame('redbackgroundurl(javascriptalert(1))', HtmlComponent::cssValue('red;background:url(javascript:alert(1))'));
        $this->assertSame('rgba(0, 0, 0, 0.1)', HtmlComponent::cssValue('rgba(0, 0, 0, 0.1)'));
        $this->assertSame('var(--bs-primary)', HtmlComponent::cssValue('var(--bs-primary)'));
        $this->assertSame('#3b82f6', HtmlComponent::cssValue('#3b82f6'));
        $this->assertSame('/styleimg srcx', HtmlComponent::cssValue('</style><img src=x>'));
    }

    public function test_js_string_cannot_break_out()
    {
        $encoded = HtmlComponent::jsString('\'"</script><script>alert(1)//&');

        $this->assertSame("'\\u0027\\u0022\\u003C\\/script\\u003E\\u003Cscript\\u003Ealert(1)\\/\\/\\u0026'", $encoded);
        $this->assertSame("'id'", HtmlComponent::jsString('id'));
        $this->assertSame("''", HtmlComponent::jsString(null));
    }

    public function test_js_identifier_and_function_name()
    {
        $this->assertSame('a_b__alert_1__', HtmlComponent::jsIdentifier('a-b";alert(1)/'));
        $this->assertSame('window.app.processFilters', HtmlComponent::jsFunctionName('window.app.processFilters'));
        $this->assertNull(HtmlComponent::jsFunctionName('alert(1);//'));
        $this->assertNull(HtmlComponent::jsFunctionName('a b'));
        $this->assertNull(HtmlComponent::jsFunctionName(null));
    }

    public function test_safe_id()
    {
        $this->assertSame('a__onmouseover__x_', HtmlComponent::safeId('a" onmouseover="x"'));
        $this->assertSame('html_1-2', HtmlComponent::safeId('html_1-2'));
        $this->assertNull(HtmlComponent::safeId(null));
        $this->assertNull(HtmlComponent::safeId(''));
    }

    public function test_attribute_names_are_validated()
    {
        $this->assertTrue(HtmlComponent::isValidAttributeName('data-id'));
        $this->assertTrue(HtmlComponent::isValidAttributeName('aria-label'));
        $this->assertTrue(HtmlComponent::isValidAttributeName('@click'));
        $this->assertTrue(HtmlComponent::isValidAttributeName('x-on:click.prevent'));
        $this->assertFalse(HtmlComponent::isValidAttributeName('a onmouseover=alert(1)'));
        $this->assertFalse(HtmlComponent::isValidAttributeName('"><img'));
        $this->assertFalse(HtmlComponent::isValidAttributeName(''));
        $this->assertFalse(HtmlComponent::isValidAttributeName(null));
    }

    public function test_attribute_element_encodes_by_context()
    {
        $this->assertSame('', HtmlComponent::attributeElement('x onmouseover=alert(1)', 'y'));
        $this->assertSame('', HtmlComponent::attributeElement(0, '"><img src=x>'));
        $this->assertSame('required', HtmlComponent::attributeElement(0, 'required'));
        $this->assertSame('class="a &quot;&gt;&lt;img&gt;"', HtmlComponent::attributeElement('class', ['a', '"><img>']));
        $this->assertSame('href="#"', HtmlComponent::attributeElement('href', 'javascript:alert(1)'));
        $this->assertSame('SRC="#"', HtmlComponent::attributeElement('SRC', 'javascript:alert(1)'));
        $this->assertSame('title="&quot; onmouseover=&quot;x"', HtmlComponent::attributeElement('title', '" onmouseover="x'));
    }

    public function test_url_attribute_list_survives_make()
    {
        // make() resets static properties; the URL attribute list must not be one.
        HtmlComponent::make();

        $this->assertSame('href="#"', HtmlComponent::attributeElement('href', 'javascript:alert(1)'));
    }
}
