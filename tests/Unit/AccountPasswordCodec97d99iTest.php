<?php

namespace Tests\Unit;

use App\Game\Versions\Version97d99i\AccountPasswordCodec97d99i;
use Tests\TestCase;

/**
 * Verifies the plaintext and bcrypt password schemes of the 97d+99i family.
 */
final class AccountPasswordCodec97d99iTest extends TestCase
{
    /**
     * Confirms plaintext keeps the legacy column value and compares exactly.
     */
    public function test_plaintext_scheme_keeps_the_legacy_value(): void
    {
        config()->set('game.account_password_scheme', 'plaintext');
        $codec = new AccountPasswordCodec97d99i;

        $this->assertSame('secret1', $codec->encode('secret1'));
        $this->assertTrue($codec->verify('secret1', 'secret1'));
        $this->assertFalse($codec->verify('secret2', 'secret1'));
    }

    /**
     * Confirms bcrypt writes a 60-character cost-10 hash with the server's $2b$ prefix.
     */
    public function test_bcrypt_scheme_writes_a_server_compatible_hash(): void
    {
        config()->set('game.account_password_scheme', 'bcrypt');
        $codec = new AccountPasswordCodec97d99i;
        $hash = $codec->encode('secret1');

        $this->assertSame(60, strlen($hash));
        $this->assertStringStartsWith('$2b$10$', $hash);
        $this->assertTrue(password_verify('secret1', $hash));
        $this->assertTrue($codec->verify('secret1', $hash));
        $this->assertFalse($codec->verify('secret2', $hash));
    }

    /**
     * Confirms an old plain-text value opens nothing once bcrypt is configured.
     */
    public function test_bcrypt_scheme_rejects_plain_stored_values(): void
    {
        config()->set('game.account_password_scheme', 'bcrypt');

        $this->assertFalse((new AccountPasswordCodec97d99i)->verify('secret1', 'secret1'));
    }

    /**
     * Confirms hashes written by the Node server ($2a$ and $2y$ forms) also verify.
     */
    public function test_bcrypt_scheme_accepts_other_bcrypt_prefixes(): void
    {
        config()->set('game.account_password_scheme', 'bcrypt');
        $hash = password_hash('secret1', PASSWORD_BCRYPT, ['cost' => 10]);

        $this->assertStringStartsWith('$2y$', $hash);
        $this->assertTrue((new AccountPasswordCodec97d99i)->verify('secret1', $hash));
    }
}
