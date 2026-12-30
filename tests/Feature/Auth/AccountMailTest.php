<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Notifications\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class AccountMailTest extends TestCase
{
    /**
     * @return array<string, array{Notification}>
     */
    public static function notifications(): array
    {
        return [
            'password reset' => [new ResetPassword('token')],
            'e-mail verification' => [new VerifyEmail],
        ];
    }

    /** Mail apps often block images from the web, so the logo travels inside the e-mail. */
    #[DataProvider('notifications')]
    public function test_logo_is_embedded(Notification $notification): void
    {
        config(['mail.default' => 'array']);

        (new User)->forceFill(['id' => 1, 'email' => 'test@example.com'])->notifyNow($notification);

        $transport = $this->app['mailer']->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $email = $transport->messages()->sole()->getOriginalMessage();
        $this->assertInstanceOf(Email::class, $email);

        $this->assertStringContainsString('src="cid:', (string) $email->getHtmlBody());
        $this->assertStringEqualsFile(public_path('images/mail-logo.png'), $email->getAttachments()[0]->getBody());
    }
}
