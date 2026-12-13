<?php

declare(strict_types=1);

namespace LaCochera\Tests\Unit;

use LaCochera\Identity\Application\ChangePassword;
use LaCochera\Identity\Domain\Exception\PasswordConfirmationException;
use LaCochera\Identity\Domain\Exception\PasswordMismatchException;
use LaCochera\Identity\Domain\Exception\WeakPasswordException;
use LaCochera\Tests\Support\InMemoryIdentity;
use PHPUnit\Framework\TestCase;

final class ChangePasswordTest extends TestCase
{
    private InMemoryIdentity $identity;
    private ChangePassword $changePassword;

    protected function setUp(): void
    {
        $this->identity = new InMemoryIdentity();
        $this->identity->add('lc.alberto', 'initial-password-1');
        $this->changePassword = new ChangePassword($this->identity, $this->identity, $this->identity);
    }

    public function testStoresTheNewPasswordAndBumpsTheSessionVersion(): void
    {
        $version = $this->changePassword->execute(1, 'initial-password-1', 'a-brand-new-password', 'a-brand-new-password');

        self::assertSame(2, $version);
        self::assertTrue($this->identity->verify('a-brand-new-password', (string) $this->identity->get(1)->passwordHash));
    }

    public function testRejectsAWrongCurrentPassword(): void
    {
        $this->expectException(PasswordMismatchException::class);
        $this->changePassword->execute(1, 'wrong', 'a-brand-new-password', 'a-brand-new-password');
    }

    public function testRejectsAMismatchedConfirmation(): void
    {
        $this->expectException(PasswordConfirmationException::class);
        $this->changePassword->execute(1, 'initial-password-1', 'a-brand-new-password', 'something-else-entirely');
    }

    public function testRejectsAShortPassword(): void
    {
        $this->expectException(WeakPasswordException::class);
        $this->changePassword->execute(1, 'initial-password-1', 'short', 'short');
    }

    public function testAcceptsExactlyTheMinimumLength(): void
    {
        $password = str_repeat('a', 12);

        self::assertSame(2, $this->changePassword->execute(1, 'initial-password-1', $password, $password));
    }
}
