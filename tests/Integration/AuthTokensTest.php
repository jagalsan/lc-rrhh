<?php

declare(strict_types=1);

namespace LaCochera\Tests\Integration;

use DateTimeImmutable;
use LaCochera\Identity\Application\RequestPasswordReset;
use LaCochera\Identity\Application\SendAccessLink;
use LaCochera\Identity\Application\SetPasswordFromToken;
use LaCochera\Identity\Domain\AccessLinkNotifier;
use LaCochera\Identity\Domain\AuthTokenPolicy;
use LaCochera\Identity\Domain\AuthTokenType;
use LaCochera\Identity\Domain\Exception\InvalidTokenException;
use LaCochera\Identity\Domain\Exception\WeakPasswordException;
use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Infrastructure\NativePasswordHasher;
use LaCochera\Identity\Infrastructure\PdoAuthTokens;
use LaCochera\Identity\Infrastructure\PdoLoginAttemptLog;
use LaCochera\Identity\Infrastructure\RandomTokenGenerator;
use LaCochera\Tests\Support\DatabaseTestCase;
use LaCochera\Tests\Support\FixedClock;

final class AuthTokensTest extends DatabaseTestCase
{
    private FixedClock $clock;
    /** @var list<array{string, AuthTokenType, string}> */
    private array $sent = [];
    private AccessLinkNotifier $notifier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clock = new FixedClock(new DateTimeImmutable('2027-02-01 10:00:00'));
        $this->sent = [];
        $sent = &$this->sent;
        $this->notifier = new class ($sent) implements AccessLinkNotifier {
            /** @param list<array{string, AuthTokenType, string}> $sent */
            public function __construct(private array &$sent)
            {
            }

            public function send(User $person, AuthTokenType $type, string $plainToken, DateTimeImmutable $expiresAt): void
            {
                $this->sent[] = [$person->username, $type, $plainToken];
            }
        };
        $this->pdo->exec("INSERT INTO users (name, username, email, role, created_at) VALUES ('Admin', 'lc.admin', 'admin@example.test', 'admin', '2027-01-01 00:00:00'), ('Chenoa', 'lc.chenoa', 'chenoa@example.test', 'employee', '2027-01-01 00:00:00')");
    }

    private function sendLink(): SendAccessLink
    {
        $users = $this->userRepository();

        return new SendAccessLink($users, new PdoAuthTokens($this->pdo), new RandomTokenGenerator(), $this->notifier, $users, $this->clock);
    }

    private function setPassword(): SetPasswordFromToken
    {
        return new SetPasswordFromToken(new PdoAuthTokens($this->pdo), $this->userRepository(), new NativePasswordHasher(), $this->clock);
    }

    public function testFirstAccessLinkWorksOnceAndStoresOnlyAHash(): void
    {
        $users = $this->userRepository();
        $this->sendLink()->sendFirstAccessLink($users->findByUsername('lc.admin'), $users->findByUsername('lc.chenoa')->id);
        [, , $token] = $this->sent[0];

        self::assertSame(64, strlen($token));
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM auth_tokens WHERE token_hash = ' . $this->pdo->quote($token)));
        self::assertSame(1, (int) $this->scalar('SELECT COUNT(*) FROM auth_tokens WHERE token_hash = ' . $this->pdo->quote(AuthTokenPolicy::hash($token))));
        $this->setPassword()->execute($token, AuthTokenType::Invite, 'a-very-long-password', 'a-very-long-password');
        self::assertTrue($users->findByUsername('lc.chenoa')->canLogIn());

        $this->expectException(InvalidTokenException::class);
        $this->setPassword()->execute($token, AuthTokenType::Invite, 'another-long-password', 'another-long-password');
    }

    public function testFirstAccessLinkExpiresAfterSevenDays(): void
    {
        $users = $this->userRepository();
        $this->sendLink()->sendFirstAccessLink($users->findByUsername('lc.admin'), $users->findByUsername('lc.chenoa')->id);
        [, , $token] = $this->sent[0];

        $this->clock->advanceMinutes(7 * 24 * 60 - 1);
        $this->setPassword()->assertUsable($token, AuthTokenType::Invite);
        $this->clock->advanceMinutes(2);
        $this->expectException(InvalidTokenException::class);
        $this->setPassword()->assertUsable($token, AuthTokenType::Invite);
    }

    public function testResendingInvalidatesThePreviousLinkAndRecordsWhoSentIt(): void
    {
        $users = $this->userRepository();
        $admin = $users->findByUsername('lc.admin');
        $chenoa = $users->findByUsername('lc.chenoa');
        $this->sendLink()->sendFirstAccessLink($admin, $chenoa->id);
        $this->sendLink()->sendFirstAccessLink($admin, $chenoa->id);

        $this->setPassword()->assertUsable($this->sent[1][2], AuthTokenType::Invite);
        self::assertSame($admin->id, (int) $this->scalar('SELECT created_by FROM auth_tokens ORDER BY id DESC LIMIT 1'));
        $this->expectException(InvalidTokenException::class);
        $this->setPassword()->assertUsable($this->sent[0][2], AuthTokenType::Invite);
    }

    public function testResetLinksExpireAfterOneHourAndCannotBeUsedAsInvites(): void
    {
        $users = $this->userRepository();
        $reset = new RequestPasswordReset($users, new PdoAuthTokens($this->pdo), new RandomTokenGenerator(), $this->notifier, new PdoLoginAttemptLog($this->pdo), $this->clock);
        $reset->execute('chenoa@example.test', '1.1.1.1');
        [$username, $type, $token] = $this->sent[0];

        self::assertSame('lc.chenoa', $username);
        self::assertSame(AuthTokenType::Reset, $type);
        try {
            $this->setPassword()->assertUsable($token, AuthTokenType::Invite);
            self::fail('A reset token must not work as an invite');
        } catch (InvalidTokenException) {
        }
        $this->clock->advanceMinutes(AuthTokenPolicy::RESET_VALID_MINUTES + 1);
        $this->expectException(InvalidTokenException::class);
        $this->setPassword()->assertUsable($token, AuthTokenType::Reset);
    }

    public function testResetRequestsForUnknownAccountsSendNothingAndAreThrottled(): void
    {
        $users = $this->userRepository();
        $reset = new RequestPasswordReset($users, new PdoAuthTokens($this->pdo), new RandomTokenGenerator(), $this->notifier, new PdoLoginAttemptLog($this->pdo), $this->clock);
        $reset->execute('nobody@example.test', '1.1.1.1');
        self::assertSame([], $this->sent);

        for ($i = 0; $i < 6; ++$i) {
            $reset->execute('lc.chenoa', '1.1.1.1');
        }
        self::assertCount(AuthTokenPolicy::RESET_REQUESTS_PER_WINDOW, $this->sent);
    }

    public function testWeakPasswordsDoNotConsumeTheLink(): void
    {
        $users = $this->userRepository();
        $this->sendLink()->sendFirstAccessLink($users->findByUsername('lc.admin'), $users->findByUsername('lc.chenoa')->id);
        [, , $token] = $this->sent[0];
        try {
            $this->setPassword()->execute($token, AuthTokenType::Invite, 'short', 'short');
            self::fail('Expected WeakPasswordException');
        } catch (WeakPasswordException) {
        }

        $this->setPassword()->assertUsable($token, AuthTokenType::Invite);
        $this->addToAssertionCount(1);
    }

    public function testAdminResetClosesTheSessionsOfThePerson(): void
    {
        $users = $this->userRepository();
        $before = $users->findByUsername('lc.chenoa')->sessionVersion;
        $this->sendLink()->resetPasswordForUser($users->findByUsername('lc.admin'), $users->findByUsername('lc.chenoa')->id);

        self::assertSame($before + 1, $users->findByUsername('lc.chenoa')->sessionVersion);
    }
}
