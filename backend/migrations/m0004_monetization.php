<?php

declare(strict_types=1);

use app\database\Schema;
use core\Application;

/**
 * m0004_monetization — Plans, subscriptions, wallets, payouts, ads
 */
class m0004_monetization
{
    public function up(): void
    {
        $db = Application::$app->db;
        $schema = Schema::make($db);

        // ---- Subscription plans ------------------------------------------------
        $schema->table('plans')
            ->id()
            ->uuid()
            ->string('name')
            ->string('slug')->unique('slug')
            ->text('description')
            ->decimal('price_monthly')
            ->decimal('price_yearly')
            ->string('currency', 8)
            ->integer('coin_bonus')
            ->json('features', true)              // list of included features
            ->boolean('is_active', true)
            ->integer('sort_order')
            ->timestamps()
            ->create();

        // ---- Subscriptions (reader/writer/admin can subscribe) -------------------
        $schema->table('subscriptions')
            ->id()
            ->uuid()
            ->actor('subscriber_')
            ->foreignId('plan_id')->references('plan_id', 'plans', 'id', 'RESTRICT')
            ->string('provider', 32)              // stripe | paystack | flutterwave | monnify | paypal
            ->string('provider_subscription_id', 255, true)
            ->string('status', 16)                // active | past_due | canceled | expired
            ->datetime('starts_at')
            ->datetime('ends_at')
            ->datetime('canceled_at')
            ->timestamps()
            ->index('plan_id')
            ->create();

        // ---- Wallets (writer earnings, reader coins/tips) ---------------------------
        $schema->table('wallets')
            ->id()
            ->uuid()
            ->actor('owner_')
            ->string('type', 16)                  // earnings | coins | tips
            ->decimal('balance')
            ->decimal('total_earned')
            ->decimal('total_withdrawn')
            ->timestamps()
            ->create();

        // ---- Transactions ------------------------------------------------------------
        $schema->table('transactions')
            ->id()
            ->uuid()
            ->actor('owner_')
            ->string('type', 24)                  // subscription | coin_purchase | tip | payout | refund | donation
            ->string('reference')->unique('reference')
            ->string('provider', 32)
            ->string('provider_reference', 255, true)
            ->decimal('amount')
            ->string('currency', 8)
            ->string('status', 16)                // pending | success | failed | refunded
            ->string('description', 500, true)
            ->timestamps()
            ->index('owner_reader_id')
            ->index('owner_writer_id')
            ->index('status')
            ->create();

        // ---- Withdrawals (writer payouts) ---------------------------------------------
        $schema->table('withdrawals')
            ->id()
            ->uuid()
            ->foreignId('writer_id')->references('writer_id', 'writers', 'id', 'CASCADE')
            ->foreignId('wallet_id', true)->references('wallet_id', 'wallets', 'id', 'SET NULL')
            ->decimal('amount')
            ->string('currency', 8)
            ->string('method', 32)                // bank | paystack | flutterwave | paypal
            ->string('status', 16)                // pending | approved | processed | rejected
            ->string('bank_name', 255, true)
            ->string('account_name', 255, true)
            ->string('account_number', 64, true)
            ->datetime('processed_at')
            ->text('admin_note')
            ->timestamps()
            ->index('writer_id')
            ->index('status')
            ->create();

        // ---- Advertisements --------------------------------------------------------------
        $schema->table('advertisements')
            ->id()
            ->uuid()
            ->string('title')
            ->string('type', 24)                  // banner | interstitial | rewarded | native
            ->string('image', 500, true)
            ->string('target_url', 500, true)
            ->string('placement', 24)             // home | reader | dashboard
            ->integer('impressions')
            ->integer('clicks')
            ->boolean('is_active', true)
            ->datetime('starts_at')
            ->datetime('ends_at')
            ->timestamps()
            ->index('placement')
            ->create();
    }

    public function down(): void
    {
        $schema = Schema::make(Application::$app->db);
        foreach (['advertisements', 'withdrawals', 'transactions', 'wallets', 'subscriptions', 'plans'] as $table) {
            $schema->table($table)->drop();
        }
    }
}
