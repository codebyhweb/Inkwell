<?php

declare(strict_types=1);

namespace app\models;

use core\DbModel;

/**
 * Reader account (consumer / formerly "users"). No roles — the table defines the type.
 */
class Reader extends DbModel
{
    public string $username = '';
    public string $email = '';
    public ?string $phone = null;
    public string $password = '';
    public ?string $avatar = null;
    public ?string $bio = null;
    public int $xp = 0;
    public int $level = 1;
    public int $coins = 0;
    public int $streak = 0;
    public int $total_reading_seconds = 0;
    public string $status = 'active';
    public ?string $api_token = null;
    public ?string $token_expires_at = null;
    public ?string $last_login_at = null;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'readers';
    }

    public static function primaryKey(): string
    {
        return 'id';
    }

    public function attributes(): array
    {
        return [
            'uuid', 'username', 'email', 'phone', 'password', 'avatar', 'bio', 'xp', 'level',
            'coins', 'streak', 'total_reading_seconds', 'status', 'api_token', 'token_expires_at',
            'last_login_at',
        ];
    }

    public function rules(): array
    {
        // NOTE: RULE_UNIQUE is intentionally not used — the framework's
        // Model::validate() calls Database::prepare(), which does not exist.
        // Uniqueness is enforced by DB constraints + explicit checks in the service.
        return [
            'username' => [self::RULE_REQUIRED, [self::RULE_MIN, 'min' => 3]],
            'email' => [self::RULE_REQUIRED, self::RULE_EMAIL],
            'password' => [self::RULE_REQUIRED, [self::RULE_MIN, 'min' => 8]],
        ];
    }

    public function publicProfile(): array
    {
        return [
            'id' => (int) $this->id,
            'uuid' => $this->uuid,
            'username' => $this->username,
            'email' => $this->email,
            'avatar' => $this->avatar,
            'bio' => $this->bio,
            'xp' => (int) $this->xp,
            'level' => (int) $this->level,
            'coins' => (int) $this->coins,
            'streak' => (int) $this->streak,
            'total_reading_seconds' => (int) $this->total_reading_seconds,
        ];
    }
}
