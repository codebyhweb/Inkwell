<?php

declare(strict_types=1);

namespace app\models;

use core\DbModel;

/**
 * Writer account (author / publisher). No roles — the table defines the type.
 */
class Writer extends DbModel
{
    public string $pen_name = '';
    public ?string $display_name = null;
    public string $email = '';
    public ?string $phone = null;
    public string $password = '';
    public ?string $avatar = null;
    public ?string $bio = null;
    public ?string $website = null;
    public ?string $genre_focus = null;
    public int $verified = 0;
    public string $status = 'pending';
    public ?string $bank_name = null;
    public ?string $bank_account_name = null;
    public ?string $bank_account_number = null;
    public int $payout_enabled = 0;
    public string $total_earnings = '0';
    public int $followers_count = 0;
    public ?string $api_token = null;
    public ?string $token_expires_at = null;
    public ?string $last_login_at = null;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'writers';
    }

    public static function primaryKey(): string
    {
        return 'id';
    }

    public function attributes(): array
    {
        return [
            'uuid', 'pen_name', 'display_name', 'email', 'phone', 'password', 'avatar', 'bio',
            'website', 'genre_focus', 'verified', 'status', 'bank_name', 'bank_account_name',
            'bank_account_number', 'payout_enabled', 'total_earnings', 'followers_count',
            'api_token', 'token_expires_at', 'last_login_at',
        ];
    }

    public function rules(): array
    {
        return [
            'pen_name' => [self::RULE_REQUIRED, [self::RULE_MIN, 'min' => 3]],
            'email' => [self::RULE_REQUIRED, self::RULE_EMAIL],
            'password' => [self::RULE_REQUIRED, [self::RULE_MIN, 'min' => 8]],
        ];
    }

    public function publicProfile(): array
    {
        return [
            'id' => (int) $this->id,
            'uuid' => $this->uuid,
            'pen_name' => $this->pen_name,
            'display_name' => $this->display_name,
            'email' => $this->email,
            'avatar' => $this->avatar,
            'bio' => $this->bio,
            'verified' => (bool) $this->verified,
            'followers_count' => (int) $this->followers_count,
        ];
    }
}
