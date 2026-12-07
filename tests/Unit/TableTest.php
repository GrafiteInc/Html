<?php

namespace Tests\Unit;

use Illuminate\Support\HtmlString;
use Tests\TestCase;

class TableTest extends TestCase
{
    public function test_html_rendering()
    {
        $html = \Grafite\Html\Tags\Table::make()->sortable('window.app.processFilters')->headers(['employee number' => 'id', 'title' => 'job', 'Name' => 'name', 'Actions' => null])->collection(collect([
            (object) ['id' => 1, 'job' => 'bar', 'name' => 'baz', 'actions' => new HtmlString('<button class="btn btn-sm btn-info">Now</button>')],
            (object) ['id' => 2, 'job' => 'janitor', 'name' => 'jim', 'actions' => new HtmlString('<a>What</a>')],
        ]))->render();

        $this->assertStringContainsString('<span class="html-component-pointer" onclick="window.app.processFilters(\'id\', \'asc\')">Employee Number', $html);
    }
}
