<?php

namespace Tests\Feature\Phase11;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

/**
 * Phase 11 (F10): the spec's localization scope explicitly includes
 * validation messages, auth messages and password-reset messages, but
 * lang/ only shipped English for those files — Urdu and Pashto users
 * got English server-side errors. The ur/ps validation.php, auth.php
 * and passwords.php files must be complete, translated, and keep
 * every :placeholder intact.
 */
class ValidationLocalizationTest extends TestCase
{
    public function test_urdu_validation_messages_are_translated_with_friendly_attributes(): void
    {
        App::setLocale('ur');

        $message = __('validation.required', ['attribute' => __('validation.attributes.email')]);
        $this->assertStringContainsString('ضروری', $message);
        $this->assertStringNotContainsString('required', $message);
        // Friendly attribute name, not the raw field key.
        $this->assertStringContainsString('ای میل', $message);
        $this->assertStringNotContainsString('email', $message);
    }

    public function test_pashto_validation_messages_are_translated_with_friendly_attributes(): void
    {
        App::setLocale('ps');

        $message = __('validation.required', ['attribute' => __('validation.attributes.email')]);
        $this->assertStringContainsString('اړین', $message);
        $this->assertStringNotContainsString('required', $message);
        $this->assertStringContainsString('برېښنالیک', $message);
        $this->assertStringNotContainsString('email', $message);
    }

    public function test_every_validation_key_exists_in_urdu_and_pashto(): void
    {
        $en = Lang::get('validation', [], 'en');
        $ur = Lang::get('validation', [], 'ur');
        $ps = Lang::get('validation', [], 'ps');

        $this->assertSame([], array_diff(array_keys($en), array_keys($ur)), 'Validation keys missing from ur');
        $this->assertSame([], array_diff(array_keys($en), array_keys($ps)), 'Validation keys missing from ps');
    }

    public function test_validation_placeholders_survive_translation(): void
    {
        $en = Lang::get('validation', [], 'en');

        foreach (['ur', 'ps'] as $locale) {
            $translated = Lang::get('validation', [], $locale);
            foreach ($en as $key => $english) {
                if (! is_string($english)) {
                    continue;
                }
                preg_match_all('/:\w+/', $english, $enMatches);
                preg_match_all('/:\w+/', (string) ($translated[$key] ?? ''), $matches);
                $this->assertSame(
                    $enMatches[0],
                    $matches[0],
                    "validation.{$key} lost a placeholder in {$locale}"
                );
            }
        }
    }

    public function test_auth_and_password_messages_are_localized(): void
    {
        $this->assertNotSame('These credentials do not match our records.', __('auth.failed', [], 'ur'));
        $this->assertNotSame('These credentials do not match our records.', __('auth.failed', [], 'ps'));
        $this->assertNotSame('Your password has been reset.', __('passwords.reset', [], 'ur'));
        $this->assertNotSame('Your password has been reset.', __('passwords.reset', [], 'ps'));
    }
}
