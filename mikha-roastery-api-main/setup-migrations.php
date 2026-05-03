<?php

/**
 * MIKHA ROASTERY — Migration Setup Script
 * Jalankan script ini dari folder mikha-roastery-api:
 * php setup-migrations.php
 */

$migrations = glob('database/migrations/*.php');
$files = [];
foreach ($migrations as $m) {
    $files[basename($m)] = $m;
}

// ============================================================
// HELPER
// ============================================================
function writeMigration($files, $keyword, $content) {
    foreach ($files as $basename => $path) {
        if (strpos($basename, $keyword) !== false) {
            file_put_contents($path, $content);
            echo "✓ Updated: $basename\n";
            return;
        }
    }
    echo "✗ Not found: $keyword\n";
}

// ============================================================
// 1. OUTLETS
// ============================================================
writeMigration($files, 'create_outlets_table', '<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create(\'outlets\', function (Blueprint $table) {
            $table->uuid(\'id\')->primary();
            $table->string(\'name\', 100);
            $table->text(\'address\')->nullable();
            $table->string(\'phone\', 20)->nullable();
            $table->string(\'email\', 150)->nullable();
            $table->boolean(\'is_active\')->default(true);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists(\'outlets\'); }
};
');

// ============================================================
// 2. USERS (replace default Laravel users migration)
// ============================================================
writeMigration($files, 'create_users_table', '<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create(\'users\', function (Blueprint $table) {
            $table->uuid(\'id\')->primary();
            $table->foreignUuid(\'outlet_id\')->nullable()->constrained(\'outlets\')->nullOnDelete();
            $table->string(\'name\', 100);
            $table->string(\'email\', 150)->unique();
            $table->string(\'password\');
            $table->string(\'pin\', 6)->nullable();
            $table->enum(\'role\', [\'owner\', \'manager\', \'kasir\', \'admin\'])->default(\'kasir\');
            $table->string(\'wa_number\', 20)->nullable();
            $table->boolean(\'is_active\')->default(true);
            $table->timestamp(\'last_login_at\')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists(\'users\'); }
};
');

// ============================================================
// 3. CATEGORIES
// ============================================================
writeMigration($files, 'create_categories_table', '<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create(\'categories\', function (Blueprint $table) {
            $table->uuid(\'id\')->primary();
            $table->foreignUuid(\'outlet_id\')->constrained(\'outlets\')->cascadeOnDelete();
            $table->string(\'name\', 100);
            $table->string(\'icon\', 50)->nullable();
            $table->integer(\'sort_order\')->default(0);
            $table->boolean(\'is_active\')->default(true);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists(\'categories\'); }
};
');

// ============================================================
// 4. PRODUCTS
// ============================================================
writeMigration($files, 'create_products_table', '<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create(\'products\', function (Blueprint $table) {
            $table->uuid(\'id\')->primary();
            $table->foreignUuid(\'outlet_id\')->constrained(\'outlets\')->cascadeOnDelete();
            $table->foreignUuid(\'category_id\')->nullable()->constrained(\'categories\')->nullOnDelete();
            $table->string(\'name\', 150);
            $table->text(\'description\')->nullable();
            $table->decimal(\'base_price\', 12, 2);
            $table->string(\'image_url\', 500)->nullable();
            $table->string(\'image_emoji\', 10)->nullable();
            $table->string(\'sku\', 50)->nullable();
            $table->boolean(\'is_active\')->default(true);
            $table->boolean(\'track_stock\')->default(true);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists(\'products\'); }
};
');

// ============================================================
// 5. PRODUCT VARIANTS
// ============================================================
writeMigration($files, 'create_product_variants_table', '<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create(\'product_variants\', function (Blueprint $table) {
            $table->uuid(\'id\')->primary();
            $table->foreignUuid(\'product_id\')->constrained(\'products\')->cascadeOnDelete();
            $table->string(\'name\', 100);
            $table->string(\'type\', 50)->default(\'size\');
            $table->decimal(\'price_adj\', 12, 2)->default(0);
            $table->boolean(\'is_default\')->default(false);
            $table->boolean(\'is_active\')->default(true);
            $table->integer(\'sort_order\')->default(0);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists(\'product_variants\'); }
};
');

// ============================================================
// 6. PRODUCT ADDONS
// ============================================================
writeMigration($files, 'create_product_addons_table', '<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create(\'product_addons\', function (Blueprint $table) {
            $table->uuid(\'id\')->primary();
            $table->foreignUuid(\'product_id\')->constrained(\'products\')->cascadeOnDelete();
            $table->string(\'name\', 100);
            $table->decimal(\'price\', 12, 2)->default(0);
            $table->boolean(\'is_active\')->default(true);
            $table->integer(\'sort_order\')->default(0);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists(\'product_addons\'); }
};
');

// ============================================================
// 7. STOCKS
// ============================================================
writeMigration($files, 'create_stocks_table', '<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create(\'stocks\', function (Blueprint $table) {
            $table->uuid(\'id\')->primary();
            $table->foreignUuid(\'outlet_id\')->constrained(\'outlets\')->cascadeOnDelete();
            $table->foreignUuid(\'product_id\')->constrained(\'products\')->cascadeOnDelete();
            $table->decimal(\'quantity\', 12, 3)->default(0);
            $table->string(\'unit\', 20)->default(\'pcs\');
            $table->decimal(\'low_stock_threshold\', 12, 3)->default(5);
            $table->timestamps();
            $table->unique([\'outlet_id\', \'product_id\']);
        });
    }
    public function down(): void { Schema::dropIfExists(\'stocks\'); }
};
');

// ============================================================
// 8. STOCK MOVEMENTS
// ============================================================
writeMigration($files, 'create_stock_movements_table', '<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create(\'stock_movements\', function (Blueprint $table) {
            $table->uuid(\'id\')->primary();
            $table->foreignUuid(\'outlet_id\')->constrained(\'outlets\')->cascadeOnDelete();
            $table->foreignUuid(\'product_id\')->constrained(\'products\')->cascadeOnDelete();
            $table->foreignUuid(\'user_id\')->nullable()->constrained(\'users\')->nullOnDelete();
            $table->uuid(\'transaction_id\')->nullable();
            $table->enum(\'movement_type\', [\'sale\', \'restock\', \'adjustment\', \'waste\', \'void_return\']);
            $table->decimal(\'quantity_before\', 12, 3);
            $table->decimal(\'quantity_change\', 12, 3);
            $table->decimal(\'quantity_after\', 12, 3);
            $table->text(\'notes\')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists(\'stock_movements\'); }
};
');

// ============================================================
// 9. SHIFTS
// ============================================================
writeMigration($files, 'create_shifts_table', '<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create(\'shifts\', function (Blueprint $table) {
            $table->uuid(\'id\')->primary();
            $table->foreignUuid(\'outlet_id\')->constrained(\'outlets\')->cascadeOnDelete();
            $table->foreignUuid(\'opened_by\')->constrained(\'users\');
            $table->foreignUuid(\'closed_by\')->nullable()->constrained(\'users\')->nullOnDelete();
            $table->enum(\'status\', [\'open\', \'closed\'])->default(\'open\');
            $table->decimal(\'opening_cash\', 12, 2)->default(0);
            $table->decimal(\'closing_cash\', 12, 2)->nullable();
            $table->decimal(\'expected_cash\', 12, 2)->nullable();
            $table->decimal(\'cash_difference\', 12, 2)->nullable();
            $table->text(\'notes\')->nullable();
            $table->timestamp(\'opened_at\')->useCurrent();
            $table->timestamp(\'closed_at\')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists(\'shifts\'); }
};
');

// ============================================================
// 10. TRANSACTIONS
// ============================================================
writeMigration($files, 'create_transactions_table', '<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create(\'transactions\', function (Blueprint $table) {
            $table->uuid(\'id\')->primary();
            $table->foreignUuid(\'outlet_id\')->constrained(\'outlets\')->cascadeOnDelete();
            $table->foreignUuid(\'shift_id\')->nullable()->constrained(\'shifts\')->nullOnDelete();
            $table->foreignUuid(\'user_id\')->nullable()->constrained(\'users\')->nullOnDelete();
            $table->string(\'order_number\', 30)->unique();
            $table->enum(\'order_type\', [\'dine_in\', \'take_away\', \'delivery\'])->default(\'dine_in\');
            $table->string(\'table_number\', 10)->nullable();
            $table->enum(\'status\', [\'pending\', \'completed\', \'voided\'])->default(\'completed\');
            $table->decimal(\'subtotal\', 12, 2);
            $table->decimal(\'discount_amount\', 12, 2)->default(0);
            $table->decimal(\'tax_amount\', 12, 2)->default(0);
            $table->decimal(\'total\', 12, 2);
            $table->enum(\'payment_method\', [\'cash\', \'qris\', \'transfer\']);
            $table->decimal(\'amount_paid\', 12, 2)->nullable();
            $table->decimal(\'change_amount\', 12, 2)->default(0);
            $table->string(\'customer_wa\', 20)->nullable();
            $table->string(\'customer_email\', 150)->nullable();
            $table->text(\'notes\')->nullable();
            $table->foreignUuid(\'voided_by\')->nullable()->constrained(\'users\')->nullOnDelete();
            $table->text(\'void_reason\')->nullable();
            $table->timestamp(\'voided_at\')->nullable();
            $table->boolean(\'is_synced\')->default(true);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists(\'transactions\'); }
};
');

// ============================================================
// 11. TRANSACTION ITEMS
// ============================================================
writeMigration($files, 'create_transaction_items_table', '<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create(\'transaction_items\', function (Blueprint $table) {
            $table->uuid(\'id\')->primary();
            $table->foreignUuid(\'transaction_id\')->constrained(\'transactions\')->cascadeOnDelete();
            $table->foreignUuid(\'product_id\')->nullable()->constrained(\'products\')->nullOnDelete();
            $table->string(\'product_name\', 150);
            $table->uuid(\'variant_id\')->nullable();
            $table->string(\'variant_name\', 100)->nullable();
            $table->decimal(\'unit_price\', 12, 2);
            $table->integer(\'quantity\')->default(1);
            $table->decimal(\'subtotal\', 12, 2);
            $table->json(\'addons\')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists(\'transaction_items\'); }
};
');

// ============================================================
// 12. AUDIT LOGS
// ============================================================
writeMigration($files, 'create_audit_logs_table', '<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create(\'audit_logs\', function (Blueprint $table) {
            $table->uuid(\'id\')->primary();
            $table->foreignUuid(\'outlet_id\')->nullable()->constrained(\'outlets\')->nullOnDelete();
            $table->foreignUuid(\'user_id\')->nullable()->constrained(\'users\')->nullOnDelete();
            $table->string(\'action\', 100);
            $table->string(\'entity_type\', 50)->nullable();
            $table->uuid(\'entity_id\')->nullable();
            $table->json(\'old_value\')->nullable();
            $table->json(\'new_value\')->nullable();
            $table->string(\'ip_address\', 45)->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists(\'audit_logs\'); }
};
');

// ============================================================
// 13. NOTIFICATION LOGS
// ============================================================
writeMigration($files, 'create_notification_logs_table', '<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create(\'notification_logs\', function (Blueprint $table) {
            $table->uuid(\'id\')->primary();
            $table->foreignUuid(\'outlet_id\')->nullable()->constrained(\'outlets\')->nullOnDelete();
            $table->enum(\'channel\', [\'email\'])->default(\'email\');
            $table->enum(\'notification_type\', [\'stock_alert\', \'void_alert\', \'daily_summary\', \'receipt\']);
            $table->string(\'recipient\', 150);
            $table->string(\'subject\', 255)->nullable();
            $table->text(\'message_preview\')->nullable();
            $table->enum(\'status\', [\'sent\', \'failed\', \'pending\'])->default(\'pending\');
            $table->text(\'error_message\')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists(\'notification_logs\'); }
};
');

echo "\n✅ Semua migration berhasil diupdate!\n";
echo "Sekarang jalankan: php artisan migrate:fresh\n";
