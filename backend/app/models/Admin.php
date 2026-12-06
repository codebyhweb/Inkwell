<?php

declare(strict_types=1);

namespace app\models;

use core\DbModel;

/**
 * Admin account (platform staff). No roles — the table defines the type.
 */
class Admin extends DbModel
{
    public string $name = '';
    public string $email = '';
    public ?string $phone = null;
    public string $password = '';
    public ?string $avatar = null;
    public ?string $permissions = null;
    public string $status = 'active';
    public ?string $api_token = null;
    public ?string $token_expires_at = null;
    public ?string $last_login_at = null;
    public ?string $last_action_at = null;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'admins';
    }

    public static function primaryKey(): string
    {
        return 'id';
    }

    public function attributes(): array
    {
        return [
            'uuid', 'name', 'email', 'phone', 'password', 'avatar', 'permissions', 'status',
            'api_token', 'token_expires_at', 'last_login_at',
        ];
    }

    public function rules(): array
    {
        return [
            'name' => [self::RULE_REQUIRED],
            'email' => [self::RULE_REQUIRED, self::RULE_EMAIL],
            'password' => [self::RULE_REQUIRED, [self::RULE_MIN, 'min' => 8]],
        ];
    }

    public function publicProfile(): array
    {
        return [
            'id' => (int) $this->id,
            'uuid' => $this->uuid,
            'name' => $this->name,
            'email' => $this->email,
            'avatar' => $this->avatar,
        ];
    }
}
