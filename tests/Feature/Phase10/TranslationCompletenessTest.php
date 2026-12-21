<?php

namespace Tests\Feature\Phase10;

use Tests\TestCase;

/**
 * Phase 10: every English key must exist in Urdu and Pashto, with a real
 * translation — never a silent copy of the English text.
 *
 * Intentional exceptions (whole values that legitimately equal the English
 * value, e.g. a pure number or proper name with no translation): NONE.
 * Latin-script tokens that have no Pashto/Urdu equivalent (CSV, CLI, file
 * extensions such as jpg/png/pdf) are kept inline inside a translated
 * sentence — they never make the whole value identical to English, so they
 * need no exception here. Add a key to this list only with a reason in the
 * Phase 10 report, never to silence a missing translation.
 */
class TranslationCompletenessTest extends TestCase
{
    /** @var array<int, string> */
    private const IDENTICAL_VALUE_EXCEPTIONS = [];

    /** @var array<string, array<string, string>> */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['en', 'ur', 'ps'] as $locale) {
            $path = lang_path("{$locale}.json");
            $this->files[$locale] = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        }
    }

    public function test_every_english_key_exists_in_urdu_and_pashto(): void
    {
        $missingUr = array_diff(array_keys($this->files['en']), array_keys($this->files['ur']));
        $missingPs = array_diff(array_keys($this->files['en']), array_keys($this->files['ps']));

        $this->assertSame([], $missingUr, 'Keys missing from ur.json');
        $this->assertSame([], $missingPs, 'Keys missing from ps.json');
        // Phase 10 shipped 523 keys. Phase 11 added 34 more for the
        // account-security page (security.* x33 + nav.security).
        $this->assertSame(557, count($this->files['en']));
        $this->assertSame(557, count($this->files['ur']));
        $this->assertSame(557, count($this->files['ps']));
    }

    public function test_no_urdu_value_is_a_silent_copy_of_english(): void
    {
        $identical = [];
        foreach ($this->files['en'] as $key => $english) {
            if (($this->files['ur'][$key] ?? null) === $english && ! in_array($key, self::IDENTICAL_VALUE_EXCEPTIONS, true)) {
                $identical[] = $key;
            }
        }

        $this->assertSame([], $identical, 'Urdu values identical to English (silent fallback)');
    }

    public function test_no_pashto_value_is_a_silent_copy_of_english(): void
    {
        $identical = [];
        foreach ($this->files['en'] as $key => $english) {
            if (($this->files['ps'][$key] ?? null) === $english && ! in_array($key, self::IDENTICAL_VALUE_EXCEPTIONS, true)) {
                $identical[] = $key;
            }
        }

        $this->assertSame([], $identical, 'Pashto values identical to English (silent fallback)');
    }

    public function test_placeholders_match_english_in_urdu_and_pashto(): void
    {
        $mismatches = [];
        foreach ($this->files['en'] as $key => $english) {
            preg_match_all('/\{[^}]+\}/', $english, $enMatches);
            foreach (['ur', 'ps'] as $locale) {
                preg_match_all('/\{[^}]+\}/', $this->files[$locale][$key] ?? '', $matches);
                if ($matches[0] !== $enMatches[0]) {
                    $mismatches[] = "{$key} ({$locale})";
                }
            }
        }

        $this->assertSame([], $mismatches, 'Placeholder mismatches vs English');
    }

    public function test_previously_missing_pashto_keys_are_now_translated(): void
    {
        // The 23 long Phase 4 strings that were absent from ps.json entirely.
        $keys = [
            'public.categories.subtitle',
            'public.home.categories_subtitle',
            'public.home.cta_subtitle',
            'public.home.featured_subtitle',
            'public.home.how_step1_desc',
            'public.home.how_step2_desc',
            'public.home.how_step3_desc',
            'public.home.locations_subtitle',
            'public.home.occupations_subtitle',
            'public.home.why1_desc',
            'public.home.why2_desc',
            'public.home.why3_desc',
            'public.static.about_body1',
            'public.static.about_body2',
            'public.static.contact_body',
            'public.static.privacy_body1',
            'public.static.privacy_body2',
            'public.static.privacy_body3',
            'public.static.terms_body1',
            'public.static.terms_body2',
            'public.static.terms_body3',
            'public.worker.contact_note',
            'public.workers.subtitle',
        ];

        foreach ($keys as $key) {
            $this->assertArrayHasKey($key, $this->files['ps'], "Missing Pashto key: {$key}");
            $this->assertNotSame($this->files['en'][$key], $this->files['ps'][$key], "Pashto key still English: {$key}");
            $this->assertNotSame('', trim($this->files['ps'][$key]), "Pashto key empty: {$key}");
        }
    }
}
