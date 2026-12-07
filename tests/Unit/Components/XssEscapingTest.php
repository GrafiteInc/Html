<?php

namespace Tests\Unit\Components;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Tests\ComponentTestCase;

class XssEscapingTest extends ComponentTestCase
{
    const PAYLOAD = 'x" onmouseover="alert(1)"><img src=x onerror=alert(1)>';

    public function test_table_escapes_eloquent_values()
    {
        DB::table('users')->insert([
            'name' => '<img src=x onerror=alert(1)>',
            'email' => 'a@example.com',
            'password' => 'secret',
        ]);

        $users = (new ComponentXssUser)->newQuery()->get(['id', 'name']);

        $blade = (string) $this->blade('<x-html-table :collection="$users" />', ['users' => $users]);

        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $blade);
        $this->assertStringNotContainsString('<img src=x', $blade);
    }

    public function test_alert_escapes_bound_heading_and_text()
    {
        $blade = (string) $this->blade('<x-html-alert :heading="$value" :text="$value" />', ['value' => self::PAYLOAD]);

        $this->assertStringNotContainsString('<img src=x', $blade);
        $this->assertStringNotContainsString('" onmouseover="', $blade);
    }

    public function test_echoed_attributes_are_not_double_encoded()
    {
        $blade = (string) $this->blade('<x-html-alert text="{{ $value }}" />', ['value' => 'Tom & Jerry <3']);

        $this->assertStringContainsString('Tom &amp; Jerry &lt;3', $blade);
        $this->assertStringNotContainsString('&amp;amp;', $blade);
    }

    public function test_dropdown_item_escapes_url_and_text_props()
    {
        $blade = (string) $this->blade('<x-html-dropdown-item :url="$url" :text="$text" />', [
            'url' => 'javascript:alert(1)',
            'text' => self::PAYLOAD,
        ]);

        $this->assertStringContainsString('href="#"', $blade);
        $this->assertStringNotContainsString('javascript:', $blade);
        $this->assertStringNotContainsString('<img src=x', $blade);
    }

    public function test_slot_markup_is_trusted()
    {
        $blade = (string) $this->blade('<x-html-dropdown-item url="/a"><i class="fa fa-star"></i> {{ $name }}</x-html-dropdown-item>', [
            'name' => '<img src=x onerror=alert(1)>',
        ]);

        // Markup written in the template stays markup; echoed values inside
        // the slot are escaped by Blade itself.
        $this->assertStringContainsString('<i class="fa fa-star"></i> &lt;img src=x onerror=alert(1)&gt;', $blade);
    }

    public function test_breadcrumbs_escape_titles_and_links()
    {
        $blade = (string) $this->blade('<x-html-breadcrumbs :links="$links" />', [
            'links' => [self::PAYLOAD => 'javascript:alert(1)'],
        ]);

        $this->assertStringNotContainsString('<img src=x', $blade);
        $this->assertStringNotContainsString('javascript:', $blade);
    }

    public function test_list_group_item_escapes_href_and_content_prop()
    {
        $blade = (string) $this->blade('<x-html-list-group-item :href="$href" :content="$content" />', [
            'href' => 'javascript:alert(1)',
            'content' => self::PAYLOAD,
        ]);

        $this->assertStringContainsString('href="#"', $blade);
        $this->assertStringNotContainsString('<img src=x', $blade);
    }
}

class ComponentXssUser extends Model
{
    protected $table = 'users';

    protected $guarded = [];
}
