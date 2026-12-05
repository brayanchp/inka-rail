<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Modules\Access\Domain\Contracts\UserRepositoryInterface;
use App\Modules\Access\Infrastructure\Models\User;
use App\Modules\Auth\Application\UseCases\LoginUseCase;
use App\Modules\Auth\Domain\Contracts\TokenIssuerInterface;
use App\Modules\Auth\Domain\DTOs\IssuedToken;
use App\Modules\Auth\Domain\DTOs\LoginCredentials;
use App\Modules\Auth\Domain\Exceptions\InactiveAccountException;
use App\Modules\Auth\Domain\Exceptions\InvalidCredentialsException;
use Illuminate\Contracts\Hashing\Hasher;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class LoginUseCaseTest extends TestCase
{
    private UserRepositoryInterface&MockObject $users;

    private Hasher&MockObject $hasher;

    private TokenIssuerInterface&MockObject $tokens;

    private LoginUseCase $login;

    protected function setUp(): void
    {
        $this->users = $this->createMock(UserRepositoryInterface::class);
        $this->hasher = $this->createMock(Hasher::class);
        $this->tokens = $this->createMock(TokenIssuerInterface::class);
        $this->login = new LoginUseCase($this->users, $this->hasher, $this->tokens);
    }

    #[Test]
    public function it_issues_a_token_for_valid_credentials(): void
    {
        $user = $this->user(active: true);
        $token = new IssuedToken('token-value', null);

        $this->users->method('findByEmail')->with('ana@test.com')->willReturn($user);
        $this->hasher->method('check')->with('secret', 'hashed')->willReturn(true);
        $this->tokens->expects($this->once())->method('issueFor')->with($user)->willReturn($token);

        $session = $this->login->execute(new LoginCredentials('ana@test.com', 'secret'));

        $this->assertSame($user, $session->user);
        $this->assertSame($token, $session->token);
    }

    #[Test]
    public function it_rejects_an_unknown_email(): void
    {
        $this->users->method('findByEmail')->willReturn(null);
        $this->tokens->expects($this->never())->method('issueFor');

        $this->expectException(InvalidCredentialsException::class);

        $this->login->execute(new LoginCredentials('nobody@test.com', 'secret'));
    }

    #[Test]
    public function it_rejects_a_wrong_password(): void
    {
        $this->users->method('findByEmail')->willReturn($this->user(active: true));
        $this->hasher->method('check')->willReturn(false);
        $this->tokens->expects($this->never())->method('issueFor');

        $this->expectException(InvalidCredentialsException::class);

        $this->login->execute(new LoginCredentials('ana@test.com', 'wrong'));
    }

    #[Test]
    public function it_rejects_a_deactivated_account_even_with_the_right_password(): void
    {
        $this->users->method('findByEmail')->willReturn($this->user(active: false));
        $this->hasher->method('check')->willReturn(true);
        $this->tokens->expects($this->never())->method('issueFor');

        $this->expectException(InactiveAccountException::class);

        $this->login->execute(new LoginCredentials('ana@test.com', 'secret'));
    }

    private function user(bool $active): User
    {
        $user = new User;
        $user->setRawAttributes(['password' => 'hashed', 'is_active' => $active]);

        return $user;
    }
}
