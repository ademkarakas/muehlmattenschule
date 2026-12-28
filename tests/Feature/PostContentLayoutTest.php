<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PublishStatus;
use App\Models\Post;
use App\Support\PostContentLayout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PostContentLayoutTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Prüft das Verabschiedungs-Muster (2 verlinkte Bilder mitten in Textabsätzen):
     * split_editorial-Modus, 2 Lightbox-Fotos, keine leeren Absätze, gesamter Text erhalten.
     */
    public function test_verabschiedung_inline_images_produce_split_editorial_with_full_text(): void
    {
        $html = '<p>Am 24.2.2014 war der letzte Arbeitstag unserer langjährigen Sekretärin Frau Reich. Für sie beginnt am 1. März der passive Teil ihrer Altersteilzeit.</p>'
            .'<p>Bereits am Mittwoch vorher wurde sie von allen Kindern mit dem Lied „Probier’s mal mit Gemütlichkeit“ verabschiedet.</p>'
            .'<p><a href="/images/school/verabschiedung-reich-01.jpg"><img src="/images/school/verabschiedung-reich-01.jpg" alt="Verabschiedung Frau Reich" width="270" height="180"></a>Am Mittwochnachmittag hatte dann das Kollegium der Mühlmattenschule zu einer Verabschiedungsfeier in die Aula eingeladen.</p>'
            .'<p>Frau Reich begann ihre Arbeit im November 1992.</p>'
            .'<p><a href="/images/school/verabschiedung-reich-02.jpg"><img src="/images/school/verabschiedung-reich-02.jpg" alt="Verabschiedung Frau Reich" width="300" height="199"></a>Sie hat viele Schüler und Schülerinnen erlebt.</p>';

        $layout = PostContentLayout::build($html, null, null, 'Verabschiedung von Frau Anita Reich');

        $this->assertSame('split_editorial', $layout['mode']);
        $this->assertCount(2, $layout['photos']);
        $this->assertSame('none', $layout['photos'][0]['linkType']);
        $this->assertSame('none', $layout['photos'][1]['linkType']);
        $this->assertNull($layout['photos'][0]['linkUrl']);
        $this->assertNull($layout['photos'][1]['linkUrl']);
        $this->assertSame('landscape', $layout['photos'][0]['orientation']);
        $this->assertFalse($layout['photos'][0]['isSmall']);
        $this->assertStringNotContainsString('<img', $layout['bodyHtml']);
        $this->assertStringNotContainsString('<p></p>', $layout['bodyHtml']);
        $this->assertStringContainsString('Am Mittwochnachmittag hatte dann das Kollegium', $layout['bodyHtml']);
        $this->assertStringContainsString('Sie hat viele Schüler und Schülerinnen erlebt.', $layout['bodyHtml']);
        $this->assertStringContainsString('Frau Reich begann ihre Arbeit im November 1992.', $layout['bodyHtml']);
    }

    /**
     * Prüft, dass Bildunterschriften (v.l.n.r: ...) korrekt zugeordnet werden,
     * normaler Fließtext nach <br> (Edith-Jakob-Muster) jedoch vollständig erhalten bleibt.
     */
    public function test_caption_extraction_attaches_caption_without_swallowing_body_text(): void
    {
        $foerdervereinHtml = '<p>Am 16. November 2023 wurden unsere beiden Vorstände feierlich verabschiedet. Dabei wurden ein neuer Vorstand sowie ein neuer Beirat gewählt.</p>'
            .'<p><img src="/images/school/foerderverein-vorstand.jpg" alt="" width="956" height="447"><br>'
            .'v.l.n.r: Jan Gläser, Stephanie Nowak, Giuseppe Pastore, Verena Prestel, Florian Gutgsell, Ali Nemer</p>'
            .'<p>Gemeinsam mit den Eltern werden wir die Schüler und Schülerinnen aktiv unterstützen.</p>';

        $foerderLayout = PostContentLayout::build($foerdervereinHtml, null, null, 'Der Vorstand des Fördervereins');

        $this->assertSame('split_editorial', $foerderLayout['mode']);
        $this->assertCount(1, $foerderLayout['photos']);
        $this->assertSame(
            'v.l.n.r: Jan Gläser, Stephanie Nowak, Giuseppe Pastore, Verena Prestel, Florian Gutgsell, Ali Nemer',
            $foerderLayout['photos'][0]['caption'],
        );
        $this->assertStringNotContainsString('v.l.n.r', $foerderLayout['bodyHtml']);
        $this->assertStringContainsString('Gemeinsam mit den Eltern', $foerderLayout['bodyHtml']);

        $edithHtml = '<p><img src="/images/school/2018-03-IMG_2753.jpg" alt="" width="400" height="300"><br>'
            .'Am Freitag, 16.3.18 feierte Frau Edith Jakob ihr 40-jähriges Dienstjubiläum als Lehrerin. '
            .'Die Urkunde wurde Frau Jakob feierlich im Lehrerzimmer übergeben. Wir sind sehr froh, dass Frau Jakob an unserer Schule arbeitet.</p>';

        $edithLayout = PostContentLayout::build($edithHtml, null, null, '40-jähriges Dienstjubiläum von Edith Jakob');

        $this->assertSame('split_editorial', $edithLayout['mode']);
        $this->assertCount(1, $edithLayout['photos']);
        $this->assertNull($edithLayout['photos'][0]['caption']);
        $this->assertStringContainsString('Am Freitag, 16.3.18 feierte Frau Edith Jakob', $edithLayout['bodyHtml']);
        $this->assertStringNotContainsString('<p><br>', $edithLayout['bodyHtml']);
    }

    /**
     * Prüft, dass sehr kleine Hochformat-Bilder als klein erkannt werden,
     * damit sie im Frontend sauber gerahmt und nicht unscharf vergrößert werden.
     */
    public function test_small_portrait_image_sets_is_small_and_preserves_dimensions(): void
    {
        $html = '<p><img src="/images/school/40jaehriges-dienstjubilaeum-frau-weis.jpg" alt="" width="210" height="237">'
            .'Frau Weis konnte in der letzten Konferenz ihr 40jähriges Dienstjubiläum feiern. Ihr wurde als Dank und Anerkennung für ihr langjähriges Engagement eine Urkunde überreicht.</p>';

        $layout = PostContentLayout::build($html, null, null, '40jähriges Dienstjubiläum Frau Weis');

        $this->assertSame('split_editorial', $layout['mode']);
        $this->assertCount(1, $layout['photos']);
        $this->assertTrue($layout['photos'][0]['isSmall']);
        $this->assertSame(210, $layout['photos'][0]['width']);
        $this->assertSame(237, $layout['photos'][0]['height']);
        $this->assertSame('portrait', $layout['photos'][0]['orientation']);
        $this->assertStringContainsString('Frau Weis konnte in der letzten Konferenz', $layout['bodyHtml']);
    }

    /**
     * Prüft, dass ein kurzer Einleitungstext mit 3 bis 5 Bildern im stack_gallery-Modus landet.
     */
    public function test_short_intro_with_multiple_photos_uses_stack_gallery_mode(): void
    {
        $html = '<p>Der Elternbeirat verkaufte auch dieses Jahr wieder selbstgebackene Weihnachtsplätzchen auf dem Hochdorfer Markt.</p>'
            .'<p><img src="/images/school/plaetzchen-full-01.jpg" width="1024" height="768"></p>'
            .'<p><img src="/images/school/plaetzchen-full-02.jpg" width="600" height="450"></p>'
            .'<p><img src="/images/school/plaetzchen-full-03.jpg" width="600" height="450"></p>';

        $layout = PostContentLayout::build($html, null, null, 'Weihnachtsplätzchenverkauf');

        $this->assertSame('stack_gallery', $layout['mode']);
        $this->assertCount(3, $layout['photos']);
    }

    /**
     * Prüft, dass gescannte Dokumente / Ferienpläne mit wenig Begleittext im document_showcase-Modus erscheinen.
     */
    public function test_ferienplan_document_uses_document_showcase_mode(): void
    {
        $html = '<p><img src="/images/school/ferienplan-schuljahr-24-25.png" alt="" width="600" height="1367"></p>'
            .'<p>Ferienkalender zum Herunterladen: <a href="/files/school/Ferienplan-2024-25.pdf">Ferienkalender Schuljahr 24/25</a></p>';

        $layout = PostContentLayout::build($html, null, null, 'Ferienplan Schuljahr 24/25');

        $this->assertSame('document_showcase', $layout['mode']);
        $this->assertCount(1, $layout['photos']);
        $this->assertStringContainsString('Ferienplan-2024-25.pdf', $layout['bodyHtml']);
    }

    /**
     * Prüft, dass YouTube- und PDF-verlinkte Bilder ihren Linktyp und ihre Ziel-URL behalten.
     */
    public function test_video_and_pdf_linked_images_preserve_link_metadata(): void
    {
        $videoHtml = '<p>Herr Stang hat tolle Erklärvideos gedreht und dafür einen Sonderpreis für digitale Innovation im Unterricht erhalten.</p>'
            .'<p><a href="https://youtu.be/vCGUnrDWVkQ"><img src="/images/school/2020-11-Sockenpuppe-Herr-Stang.jpg" alt="" width="600" height="340"></a><br>'
            .'(Foto Klicken, um zum Video zu gelangen!)</p>';

        $videoLayout = PostContentLayout::build($videoHtml, null, null, 'Sonderpreis');
        $this->assertCount(1, $videoLayout['photos']);
        $this->assertSame('video', $videoLayout['photos'][0]['linkType']);
        $this->assertSame('https://youtu.be/vCGUnrDWVkQ', $videoLayout['photos'][0]['linkUrl']);
        $this->assertSame('(Foto Klicken, um zum Video zu gelangen!)', $videoLayout['photos'][0]['caption']);

        $pdfHtml = '<p>Schulwegeplan herunterladen:</p>'
            .'<p><a href="/files/school/plan.pdf"><img src="/images/school/2018-10-Schulwegeplan-Hochdorf-Benzhausen.jpg" alt="" width="711" height="503"></a></p>';

        $pdfLayout = PostContentLayout::build($pdfHtml, null, null, 'Schulwegeplan');
        $this->assertCount(1, $pdfLayout['photos']);
        $this->assertSame('pdf', $pdfLayout['photos'][0]['linkType']);
        $this->assertSame('/files/school/plan.pdf', $pdfLayout['photos'][0]['linkUrl']);
    }

    /**
     * Prüft, dass schmale Trenner-Banner (Höhe < 120px) im Text verbleiben und nicht extrahiert werden.
     */
    public function test_narrow_banner_strip_remains_inline(): void
    {
        $html = '<p>Ein längerer Informationstext zur Schulkindbetreuung.</p>'
            .'<p><img src="/images/school/2016-12-schulkindbetreuungsinfo.jpg" alt="" width="563" height="84"></p>';

        $layout = PostContentLayout::build($html, null, null, 'Elterninfo');

        $this->assertSame('text_only', $layout['mode']);
        $this->assertCount(0, $layout['photos']);
        $this->assertStringContainsString('2016-12-schulkindbetreuungsinfo.jpg', $layout['bodyHtml']);
    }

    /**
     * Prüft die Deduplizierung zwischen Titelbild (Cover) und Inline-Bildern.
     */
    public function test_cover_image_deduplication_and_fallback(): void
    {
        $inlineHtml = '<p>Ein ausführlicher Bericht über den neuen Vorstand des Fördervereins mit vielen wichtigen Details für Eltern.</p>'
            .'<p><img src="/images/school/foerderverein-vorstand.jpg" width="956" height="447"></p>';

        $deduped = PostContentLayout::build(
            $inlineHtml,
            '/storage/166/conversions/foerderverein-vorstand-hero.webp',
            'foerderverein-vorstand',
            'Vorstand',
        );

        $this->assertCount(1, $deduped['photos']);
        $this->assertSame('/images/school/foerderverein-vorstand.jpg', $deduped['photos'][0]['url']);

        $coverOnly = PostContentLayout::build(
            '<p>Ein ausführlicher Bericht ohne eingebettetes Bild, aber mit einem eigenen Titelbild aus dem Admin-Bereich.</p>',
            '/storage/99/conversions/ausflug-hero.webp',
            'ausflug',
            'Ausflug',
        );

        $this->assertSame('split_editorial', $coverOnly['mode']);
        $this->assertCount(1, $coverOnly['photos']);
        $this->assertSame('/storage/99/conversions/ausflug-hero.webp', $coverOnly['photos'][0]['url']);
    }

    /**
     * Prüft, dass GET /aktuelles/{slug} das neue layout-Prop sowie den SEO-OG-Image-Fallback liefert.
     */
    public function test_post_show_endpoint_returns_layout_prop_and_og_image_fallback(): void
    {
        $post = Post::factory()->create([
            'title' => 'Verabschiedung von Frau Anita Reich',
            'slug' => 'verabschiedung-von-frau-anita-reich',
            'body' => '<p>Am 24.2.2014 war der letzte Arbeitstag unserer langjährigen Sekretärin Frau Reich. Für sie beginnt am 1. März der passive Teil ihrer Altersteilzeit.</p>'
                .'<p>Bereits am Mittwoch vorher wurde sie von allen Kindern mit dem Lied „Probier’s mal mit Gemütlichkeit“ und dem Zauberwortlied der Klasse 3b verabschiedet. Jede Klasse überreichte Frau Reich zwei Rosen mit vielen guten Wünschen.</p>'
                .'<p><a href="/images/school/verabschiedung-reich-01.jpg"><img src="/images/school/verabschiedung-reich-01.jpg" alt="Verabschiedung Frau Reich" width="270" height="180"></a>Am Mittwochnachmittag hatte dann das Kollegium der Mühlmattenschule zu einer Verabschiedungsfeier in die Aula eingeladen.</p>'
                .'<p><a href="/images/school/verabschiedung-reich-02.jpg"><img src="/images/school/verabschiedung-reich-02.jpg" alt="Verabschiedung Frau Reich" width="300" height="199"></a>Sie hat viele Schüler und Schülerinnen erlebt und war über 20 Jahre lang eine tragende Säule unseres Schulsekretariats.</p>',
            'status' => PublishStatus::Published,
            'published_at' => '2014-02-24 12:52:43',
        ]);

        $this->get("/aktuelles/{$post->slug}")
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('posts/show')
                ->where('post.layout.mode', 'split_editorial')
                ->has('post.layout.photos', 2)
                ->where('post.layout.photos.0.url', '/images/school/verabschiedung-reich-01.jpg')
                ->where('post.layout.photos.1.url', '/images/school/verabschiedung-reich-02.jpg')
                ->where('seo.ogImage', url('/images/school/verabschiedung-reich-01.jpg'))
            );
    }
}
