<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Services\BbcodeService;
use App\Support\Username;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * Stored XSS found in the engineering review (see SECURITY_REMEDIATION.md S21–S24).
 */
class XssRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_raw_html_in_posts_is_escaped(): void
    {
        $html = BbcodeService::parse('hello <script>alert(1)</script> <img src=x onerror=alert(1)>');

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_quote_content_is_not_decoded_back_to_html(): void
    {
        $html = BbcodeService::parse('[quote]<script>alert(1)</script>[/quote]');
        $this->assertStringNotContainsString('<script', $html);

        $html = BbcodeService::parse('[quote=x"><b onmouseover=alert(1)>y]z[/quote]');
        $this->assertStringNotContainsString('<b onmouseover', $html);
    }

    public function test_auto_embeds_contain_no_inline_javascript(): void
    {
        $html = BbcodeService::parse("look https://example.com/a.png?');alert(1);// and https://youtu.be/dQw4w9WgXcQ");

        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString("');alert(1)", $html);
        $this->assertStringContainsString('<img src="https://example.com/a.png"', $html);
    }

    public function test_links_inside_bbcode_are_not_rewritten_into_broken_markup(): void
    {
        $html = BbcodeService::parse('[url]https://example.com/a.png[/url] [img]https://example.com/b.png[/img]');

        $this->assertSame(1, substr_count($html, '<img'));
        $this->assertStringNotContainsString('href="<', $html);
        $this->assertStringNotContainsString('src="<', $html);
    }

    public function test_script_urls_are_rejected(): void
    {
        $html = BbcodeService::parse('[url=javascript:alert(1)]x[/url] [img]javascript:alert(1)[/img]');
        $this->assertStringNotContainsString('href="javascript', $html);
        $this->assertStringNotContainsString('src="javascript', $html);
    }

    public function test_formatting_still_works(): void
    {
        $html = BbcodeService::parse("[b]bold[/b] [color=#ff0000]red[/color] [size=20]big[/size]\n[code]<i>x</i>[/code] [list][*]one[*]two[/list]");

        $this->assertStringContainsString('<strong>bold</strong>', $html);
        $this->assertStringContainsString('color:#ff0000', $html);
        $this->assertStringContainsString('font-size:20px', $html);
        $this->assertStringContainsString('&lt;i&gt;x&lt;/i&gt;', $html);
        $this->assertStringContainsString('<li>one</li>', $html);
        $this->assertStringContainsString('<br', $html);
    }

    public function test_bbcode_component_renders_escaped_output(): void
    {
        $out = Blade::render('<x-bbcode.render :content="$c" />', ['c' => '<script>alert(1)</script>']);
        $this->assertStringNotContainsString('<script>alert', $out);
    }

    public function test_excerpt_is_plain_text(): void
    {
        $this->assertSame('bold and more', BbcodeService::excerpt('[b]bold[/b] and   more'));
    }

    public function test_registration_rejects_markup_in_usernames(): void
    {
        $this->post('/register', [
            'name' => '<img src=x onerror=alert(1)>',
            'email' => 'xss@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ])->assertSessionHasErrors('name');

        $this->assertDatabaseMissing('users', ['email' => 'xss@example.com']);
    }

    public function test_external_display_names_become_safe_unique_usernames(): void
    {
        $this->assertSame('scriptalert1script', Username::fromExternal('<script>alert(1)</script>'));
        $name = Username::fromExternal('<b>Zoë</b>™');
        $this->assertMatchesRegularExpression(Username::PATTERN, $name);
        $this->assertStringStartsWith('newcomer', Username::fromExternal('<<>>', 'newcomer'));

        User::where('email', 'member@example.com')->update(['name' => 'Taken']);
        $this->assertSame('Taken_2', Username::fromExternal('Taken'));
    }

    public function test_client_side_templates_do_not_inject_untrusted_values(): void
    {
        $views = resource_path('views');
        $chat = file_get_contents($views . '/components/chat-box.blade.php');
        $this->assertStringNotContainsString('onclick="window.open(', $chat);
        $this->assertStringNotContainsString('href="${url}"', $chat);

        $badges = file_get_contents($views . '/admin/badges/index.blade.php');
        $this->assertStringNotContainsString('${u.name}', $badges);

        $search = file_get_contents($views . '/search/index.blade.php');
        $this->assertDoesNotMatchRegularExpression('/\$\{item\.(title|content|name)\}/', $search);
    }
}
