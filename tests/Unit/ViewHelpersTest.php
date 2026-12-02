<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ViewHelpersTest extends TestCase
{
    public function testEscapesHtmlAndQuotes(): void
    {
        $this->assertSame('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', e('<script>alert("x")</script>'));
        $this->assertSame('O&#039;Neil &amp; Sons', e("O'Neil & Sons"));
    }

    public function testEscapesNonStringsAndInvalidUtf8(): void
    {
        $this->assertSame('42', e(42));
        $this->assertSame('', e(null));
        $this->assertSame("bad \u{FFFD} byte", e("bad \xC3 byte"));
    }

    #[DataProvider('prices')]
    public function testFormatsPrices(mixed $input, string $expected): void
    {
        $this->assertSame($expected, format_price($input));
    }

    public static function prices(): array
    {
        return [
            'integer'          => [1250000, '1,250,000'],
            'formatted string' => ['98,000', '98,000'],
            'zero'             => [0, 'Price on request'],
            'empty'            => ['', 'Price on request'],
            'negative'         => [-5, 'Price on request'],
        ];
    }

    public function testUploadUrlPointsIntoTheUploadsFolder(): void
    {
        $this->assertSame('/z_databse_assets/h1.webp', upload_url('h1.webp'));
        $this->assertSame('/z_databse_assets/my%20house.jpg', upload_url('my house.jpg'));
    }

    public function testUploadUrlFallsBackForMissingOrPathLikeNames(): void
    {
        $this->assertSame('/z_databse_assets/no_image.jpg', upload_url(''));
        $this->assertSame('/z_databse_assets/no_image.jpg', upload_url(null));
        $this->assertSame('/z_databse_assets/user_profile_icon.png', upload_url('../../php/config.php', 'user_profile_icon.png'));
        $this->assertSame('/z_databse_assets/no_image.jpg', upload_url('..\\secret.txt'));
    }

    public function testVersionedUrlAddsTheFileModificationTime(): void
    {
        $expected = '/css/theme.css?v=' . filemtime(dirname(__DIR__, 2) . '/css/theme.css');
        $this->assertSame($expected, versioned_url('css/theme.css'));
        $this->assertSame('/css/missing.css?v=0', versioned_url('css/missing.css'));
    }

    public function testAppUrlIsRootRelative(): void
    {
        $this->assertSame('/html/index.php', app_url('html/index.php'));
        $this->assertSame('/html/index.php', app_url('/html/index.php'));
    }

    public function testAlertsFromQueryShowsOnlyTheFirstMatch(): void
    {
        $_GET = ['b' => '', 'a' => ''];
        ob_start();
        alerts_from_query(['a' => ['error', 'First <b>'], 'b' => ['success', 'Second']]);
        $html = ob_get_clean();
        $_GET = [];

        $this->assertStringContainsString('alert--error', $html);
        $this->assertStringContainsString('First &lt;b&gt;', $html);
        $this->assertStringNotContainsString('Second', $html);
    }
}
