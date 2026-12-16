<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesKosFixtures;
use Tests\TestCase;

class CompressionTest extends TestCase
{
    use RefreshDatabase, CreatesKosFixtures;

    public function test_html_is_gzipped_when_the_browser_accepts_gzip(): void
    {
        $pengelola = $this->makeUser('pengelola');

        $plain = $this->actingAs($pengelola)->get(route('pengelola.dashboard'));
        $gzip = $this->actingAs($pengelola)->get(route('pengelola.dashboard'), ['Accept-Encoding' => 'gzip, deflate, br']);

        $plain->assertOk();
        $this->assertNull($plain->headers->get('Content-Encoding'), 'Tanpa Accept-Encoding, respons tidak dikompres.');

        $gzip->assertOk();
        $this->assertSame('gzip', $gzip->headers->get('Content-Encoding'));
        $this->assertContains('Accept-Encoding', $gzip->baseResponse->getVary());
        $html = gzdecode($gzip->getContent());
        $this->assertNotFalse($html, 'Isi harus bisa dibuka kembali oleh peramban.');
        $this->assertStringContainsString('</html>', $html);
        $this->assertStringContainsString('Perlu ditindak', $html);
        $this->assertLessThan(strlen($html) * 0.4, strlen($gzip->getContent()), 'Kompresi harus menghemat lebih dari 60%.');
    }

    public function test_small_json_and_disabled_setting_are_not_compressed(): void
    {
        $petugas = $this->makeUser('petugas');

        $signal = $this->actingAs($petugas)->getJson(route('petugas.antrean.signal'), ['Accept-Encoding' => 'gzip']);
        $signal->assertOk();
        $this->assertNull($signal->headers->get('Content-Encoding'), 'Sinyal polling hanya beberapa byte, tidak perlu dikompres.');

        config(['kos.compress_responses' => false]);
        $page = $this->actingAs($petugas)->get(route('petugas.antrean'), ['Accept-Encoding' => 'gzip']);
        $page->assertOk();
        $this->assertNull($page->headers->get('Content-Encoding'));
    }
}
