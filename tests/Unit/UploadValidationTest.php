<?php

use PHPUnit\Framework\TestCase;

final class UploadValidationTest extends TestCase
{
    /** Smallest valid PNG: a 1x1 transparent pixel. */
    private const PNG = "\x89PNG\r\n\x1a\n\0\0\0\rIHDR\0\0\0\x01\0\0\0\x01\x08\x06\0\0\0\x1f\x15\xc4\x89\0\0\0\rIDATx\x9cc\xf8\x0f\0\0\x01\x01\0\x05\x18\xd8N\0\0\0\0IEND\xaeB`\x82";

    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
    }

    private function upload(string $contents, string $name, int $error = UPLOAD_ERR_OK, ?int $size = null): array
    {
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, $contents);
        $this->files[] = $path;
        return ['name' => $name, 'tmp_name' => $path, 'error' => $error, 'size' => $size ?? strlen($contents)];
    }

    public function testAcceptsARealImageAndReturnsItsExtension(): void
    {
        $this->assertSame('png', validate_upload($this->upload(self::PNG, 'photo.png'), 'image'));
    }

    public function testTheTypeComesFromTheContentNotTheName(): void
    {
        // A PNG named .gif is stored as .png ...
        $this->assertSame('png', validate_upload($this->upload(self::PNG, 'photo.gif'), 'image'));
        // ... and a PHP script named .png is rejected.
        $this->assertNull(validate_upload($this->upload('<?php system($_GET["c"]);', 'shell.png'), 'image'));
    }

    public function testRejectsImagesAsVideosAndUnknownKinds(): void
    {
        $this->assertNull(validate_upload($this->upload(self::PNG, 'tour.mp4'), 'video'));
        $this->assertNull(validate_upload($this->upload(self::PNG, 'photo.png'), 'document'));
    }

    public function testRejectsMissingEmptyAndOversizedFiles(): void
    {
        $this->assertNull(validate_upload(null, 'image'));
        $this->assertNull(validate_upload($this->upload(self::PNG, 'photo.png', UPLOAD_ERR_NO_FILE), 'image'));
        $this->assertNull(validate_upload($this->upload('', 'empty.png'), 'image'));
        $this->assertNull(validate_upload($this->upload(self::PNG, 'huge.png', UPLOAD_ERR_OK, 6 * 1024 * 1024), 'image'));
    }

    public function testUploadWasSentDistinguishesNoFileFromABadFile(): void
    {
        $this->assertFalse(upload_was_sent(null));
        $this->assertFalse(upload_was_sent(['error' => UPLOAD_ERR_NO_FILE]));
        $this->assertTrue(upload_was_sent(['error' => UPLOAD_ERR_INI_SIZE]));
    }
}
