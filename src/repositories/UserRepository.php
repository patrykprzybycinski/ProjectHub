<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/User.php';

final class UserRepository
{
    public const DISPLAY_LABEL_SQL = "COALESCE(NULLIF(btrim(users.display_name), ''), 'Użytkownik #' || users.id::text)";

    public function __construct(private PDO $database)
    {
    }

    public function findByEmail(string $email): ?User
    {
        $statement = $this->database->prepare(
            'SELECT id, email, password_hash, created_at, display_name FROM users WHERE email = :email',
        );
        $statement->execute(['email' => strtolower(trim($email))]);
        $row = $statement->fetch();
        return $row === false ? null : new User(
            (int) $row['id'],
            $row['email'],
            $row['password_hash'],
            new DateTimeImmutable($row['created_at']),
            $row['display_name'],
        );
    }

    // false oznacza konflikt adresu, także przy równoczesnej rejestracji.
    public function save(User $user): bool
    {
        if ($user->getId() !== null) {
            throw new InvalidArgumentException('Użytkownik jest już zapisany.');
        }
        $statement = $this->database->prepare(
            'INSERT INTO users (email, password_hash, display_name) VALUES (:email, :password_hash, :display_name)
             ON CONFLICT ON CONSTRAINT users_email_unique DO NOTHING
             RETURNING id, created_at',
        );
        $statement->execute([
            'email' => $user->getEmail(),
            'password_hash' => $user->getPasswordHash(),
            'display_name' => $user->getDisplayName(),
        ]);
        $row = $statement->fetch();
        if ($row === false) {
            return false;
        }
        $user->setPersistenceData((int) $row['id'], new DateTimeImmutable($row['created_at']));
        return true;
    }

    public function sessionAccount(int $id, string $stamp): ?array
    {
        $statement = $this->database->prepare(
            'SELECT password_hash, role, ' . self::DISPLAY_LABEL_SQL . ' AS display_label FROM users WHERE id = :id',
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        if ($row === false || !hash_equals(hash('sha256', $row['password_hash']), $stamp)) {
            return null;
        }
        return ['displayLabel' => $row['display_label'], 'role' => $row['role']];
    }

    public function settings(int $id): ?array
    {
        $statement = $this->database->prepare(
            'SELECT email, display_name, notify_tasks, notify_deadlines, notify_announcements FROM users WHERE id = :id',
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }
        foreach (['notify_tasks', 'notify_deadlines', 'notify_announcements'] as $key) {
            $row[$key] = in_array($row[$key], [true, 't', '1'], true);
        }
        return $row;
    }

    public function updateDisplayName(int $id, ?string $displayName): void
    {
        $statement = $this->database->prepare('UPDATE users SET display_name = :name WHERE id = :id');
        $statement->execute(['id' => $id, 'name' => $displayName]);
    }

    public function updateNotifications(int $id, bool $tasks, bool $deadlines, bool $announcements): void
    {
        $statement = $this->database->prepare(
            'UPDATE users SET notify_tasks = :tasks, notify_deadlines = :deadlines,
                notify_announcements = :announcements WHERE id = :id',
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':tasks', $tasks, PDO::PARAM_BOOL);
        $statement->bindValue(':deadlines', $deadlines, PDO::PARAM_BOOL);
        $statement->bindValue(':announcements', $announcements, PDO::PARAM_BOOL);
        $statement->execute();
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
