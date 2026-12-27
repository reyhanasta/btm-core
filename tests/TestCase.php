<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;
use Inertia\Support\SessionKey;
use Laravel\Fortify\Features;
use PHPUnit\Framework\Assert;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        TestResponse::macro('assertToast', function (string $type, string $message) {
            $flash = $this->session()->get(SessionKey::FLASH_DATA);

            Assert::assertIsArray($flash);
            Assert::assertSame($type, $flash['toast']['type'] ?? null);
            Assert::assertSame($message, $flash['toast']['message'] ?? null);

            return $this;
        });

        TestResponse::macro('assertReceipt', function (int $id, string $modul = 'tab', ?bool $confirm = null, ?string $confirmMessage = null) {
            $flash = $this->session()->get(SessionKey::FLASH_DATA);

            Assert::assertIsArray($flash);
            Assert::assertSame($modul, $flash['receipt']['modul'] ?? null);
            Assert::assertEquals($id, $flash['receipt']['id'] ?? null);

            if ($confirm !== null) {
                Assert::assertSame($confirm, $flash['receipt']['confirm'] ?? null);
            }
            if ($confirmMessage !== null) {
                Assert::assertSame($confirmMessage, $flash['receipt']['confirmMessage'] ?? null);
            }

            return $this;
        });
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
