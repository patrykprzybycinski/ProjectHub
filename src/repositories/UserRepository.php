<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/User.php';

final class UserRepository
{
    public function __construct(private PDO $database)
    {
    }

    public function findByEmail(string $email): ?User
    {
        $statement = $this->database->prepare(
            'SELECT id, email, password_hash, created_at FROM users WHERE email = :email',
        );
        $statement->execute(['email' => strtolower(trim($email))]);
        $row = $statement->fetch();
        return $row === false ? null : new User(
            (int) $row['id'],
            $row['email'],
            $row['password_hash'],
            new DateTimeImmutable($row['created_at']),
        );
    }

    // false oznacza konflikt adresu, także przy równoczesnej rejestracji.
    public function save(User $user): bool
    {
        if ($user->getId() !== null) {
            throw new InvalidArgumentException('Użytkownik jest już zapisany.');
        }
        $statement = $this->database->prepare(
            'INSERT INTO users (email, password_hash) VALUES (:email, :password_hash)
             ON CONFLICT ON CONSTRAINT users_email_unique DO NOTHING
             RETURNING id, created_at',
        );
        $statement->execute([
            'email' => $user->getEmail(),
            'password_hash' => $user->getPasswordHash(),
        ]);
        $row = $statement->fetch();
        if ($row === false) {
            return false;
        }
        $user->setPersistenceData((int) $row['id'], new DateTimeImmutable($row['created_at']));
        return true;
    }

    public function matchesSession(int $id, string $stamp): bool
    {
        $passwordHash = $this->passwordHash($id);
        return $passwordHash !== null && hash_equals(hash('sha256', $passwordHash), $stamp);
    }

    public function passwordHash(int $id): ?string
    {
        $statement = $this->database->prepare('SELECT password_hash FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);
        $passwordHash = $statement->fetchColumn();
        return is_string($passwordHash) ? $passwordHash : null;
    }

    public function changePassword(
        int $id,
        #[SensitiveParameter] string $oldHash,
        #[SensitiveParameter] string $newHash,
    ): bool {
        $this->database->beginTransaction();
        try {
            // Use the same lock order as password reset: token first, then user.
            $tokens = $this->database->prepare('DELETE FROM password_reset_tokens WHERE user_id = :id');
            $tokens->execute(['id' => $id]);

            $update = $this->database->prepare(
                'UPDATE users SET password_hash = :new_hash WHERE id = :id AND password_hash = :old_hash',
            );
            $update->execute(['id' => $id, 'old_hash' => $oldHash, 'new_hash' => $newHash]);
            if ($update->rowCount() !== 1) {
                $this->database->rollBack();
                return false;
            }

            $this->database->commit();
            return true;
        } catch (Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }
    }

    public function requestPasswordReset(string $email, string $tokenHash): bool
    {
        $statement = $this->database->prepare(
            "INSERT INTO password_reset_tokens (user_id, token_hash, requested_at, expires_at)
             SELECT id, :token, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP + INTERVAL '30 minutes'
             FROM users WHERE email = :email
             ON CONFLICT (user_id) DO UPDATE
             SET token_hash = EXCLUDED.token_hash,
                 requested_at = EXCLUDED.requested_at,
                 expires_at = EXCLUDED.expires_at
             WHERE password_reset_tokens.requested_at <= CURRENT_TIMESTAMP - INTERVAL '60 seconds'",
        );
        $statement->execute(['email' => $email, 'token' => $tokenHash]);
        return $statement->rowCount() === 1;
    }

    public function forgetPasswordReset(string $tokenHash): void
    {
        $statement = $this->database->prepare('DELETE FROM password_reset_tokens WHERE token_hash = :token');
        $statement->execute(['token' => $tokenHash]);
    }

    public function canResetPassword(string $tokenHash): bool
    {
        $statement = $this->database->prepare(
            'SELECT 1 FROM password_reset_tokens
             WHERE token_hash = :token AND expires_at > clock_timestamp()',
        );
        $statement->execute(['token' => $tokenHash]);
        return $statement->fetchColumn() !== false;
    }

    public function resetPassword(string $tokenHash, string $passwordHash): bool
    {
        $statement = $this->database->prepare(
            'WITH used_token AS (
                 DELETE FROM password_reset_tokens
                 WHERE token_hash = :token AND expires_at > clock_timestamp()
                 RETURNING user_id
             )
             UPDATE users SET password_hash = :password
             FROM used_token WHERE users.id = used_token.user_id',
        );
        $statement->execute(['token' => $tokenHash, 'password' => $passwordHash]);
        return $statement->rowCount() === 1;
    }
}
