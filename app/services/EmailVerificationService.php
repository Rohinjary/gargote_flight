<?php
declare(strict_types=1);

class EmailVerificationService
{
    public function __construct(private EmailVerificationRepository $repository)
    {
    }

    public function send(int $userId, string $currentEmail, string $targetEmail): bool
    {
        if (getenv('GARGOTE_EMAIL_DEMO') !== '1') {
            return false;
        }

        $token = bin2hex(random_bytes(32));

        if (!$this->repository->save(
            $userId,
            $currentEmail,
            $targetEmail,
            hash('sha256', $token),
            time()
        )) {
            return false;
        }

        $link = 'http://localhost:8080/verification-email?'
            . http_build_query(['token' => $token]);
        $path = dirname(DB_PATH) . '/email-verification-demo.log';
        $previousMask = umask(0077);

        try {
            return file_put_contents(
                $path,
                gmdate('c') . ' ' . $targetEmail . ' ' . $link . PHP_EOL,
                FILE_APPEND | LOCK_EX
            ) !== false;
        } catch (Throwable $error) {
            error_log('Gargote : écriture du lien de vérification impossible.');
            return false;
        } finally {
            umask($previousMask);
        }
    }
}