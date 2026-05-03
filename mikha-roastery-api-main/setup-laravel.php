<?php

/**
 * MIKHA ROASTERY — Laravel Setup Script
 * Jalankan dari folder mikha-roastery-api:
 * php setup-laravel.php
 */

function writeFile($path, $content) {
    $dir = dirname($path);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    file_put_contents($path, $content);
    echo "✓ $path\n";
}

// ============================================================
// MODELS
// ============================================================

writeFile('app/Models/Outlet.php', '<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Outlet extends Model {
    use HasUuids;
    protected $fillable = [\'name\', \'address\', \'phone\', \'email\', \'is_active\'];
    protected $casts = [\'is_active\' => \'boolean\'];
    public function users() { return $this->hasMany(User::class); }
    public function categories() { return $this->hasMany(Category::class); }
    public function products() { return $this->hasMany(Product::class); }
    public function transactions() { return $this->hasMany(Transaction::class); }
    public function stocks() { return $this->hasMany(Stock::class); }
}
');

writeFile('app/Models/User.php', '<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject {
    use HasUuids;
    protected $fillable = [\'outlet_id\', \'name\', \'email\', \'password\', \'pin\', \'role\', \'wa_number\', \'is_active\'];
    protected $hidden = [\'password\', \'pin\', \'remember_token\'];
    protected $casts = [\'is_active\' => \'boolean\', \'last_login_at\' => \'datetime\'];
    public function getJWTIdentifier() { return $this->getKey(); }
    public function getJWTCustomClaims() { return [\'role\' => $this->role, \'outlet_id\' => $this->outlet_id]; }
    public function outlet() { return $this->belongsTo(Outlet::class); }
}
');

writeFile('app/Models/Category.php', '<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Category extends Model {
    use HasUuids;
    protected $fillable = [\'outlet_id\', \'name\', \'icon\', \'sort_order\', \'is_active\'];
    protected $casts = [\'is_active\' => \'boolean\'];
    public function products() { return $this->hasMany(Product::class); }
}
');

writeFile('app/Models/Product.php', '<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Product extends Model {
    use HasUuids;
    protected $fillable = [
        \'outlet_id\', \'category_id\', \'name\', \'description\',
        \'base_price\', \'image_url\', \'image_emoji\', \'sku\',
        \'is_active\', \'track_stock\'
    ];
    protected $casts = [\'is_active\' => \'boolean\', \'track_stock\' => \'boolean\', \'base_price\' => \'decimal:2\'];
    public function category() { return $this->belongsTo(Category::class); }
    public function outlet() { return $this->belongsTo(Outlet::class); }
    public function variants() { return $this->hasMany(ProductVariant::class)->orderBy(\'sort_order\'); }
    public function addons() { return $this->hasMany(ProductAddon::class)->orderBy(\'sort_order\'); }
    public function stock() { return $this->hasOne(Stock::class); }
}
');

writeFile('app/Models/ProductVariant.php', '<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class ProductVariant extends Model {
    use HasUuids;
    protected $fillable = [\'product_id\', \'name\', \'type\', \'price_adj\', \'is_default\', \'is_active\', \'sort_order\'];
    protected $casts = [\'is_default\' => \'boolean\', \'is_active\' => \'boolean\', \'price_adj\' => \'decimal:2\'];
}
');

writeFile('app/Models/ProductAddon.php', '<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class ProductAddon extends Model {
    use HasUuids;
    protected $fillable = [\'product_id\', \'name\', \'price\', \'is_active\', \'sort_order\'];
    protected $casts = [\'is_active\' => \'boolean\', \'price\' => \'decimal:2\'];
}
');

writeFile('app/Models/Stock.php', '<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Stock extends Model {
    use HasUuids;
    protected $fillable = [\'outlet_id\', \'product_id\', \'quantity\', \'unit\', \'low_stock_threshold\'];
    protected $casts = [\'quantity\' => \'decimal:3\', \'low_stock_threshold\' => \'decimal:3\'];
    public function product() { return $this->belongsTo(Product::class); }
    public function isLow(): bool { return $this->quantity <= $this->low_stock_threshold; }
}
');

writeFile('app/Models/StockMovement.php', '<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class StockMovement extends Model {
    use HasUuids;
    protected $fillable = [
        \'outlet_id\', \'product_id\', \'user_id\', \'transaction_id\',
        \'movement_type\', \'quantity_before\', \'quantity_change\', \'quantity_after\', \'notes\'
    ];
    public function product() { return $this->belongsTo(Product::class); }
    public function user() { return $this->belongsTo(User::class); }
}
');

writeFile('app/Models/Shift.php', '<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Shift extends Model {
    use HasUuids;
    protected $fillable = [
        \'outlet_id\', \'opened_by\', \'closed_by\', \'status\',
        \'opening_cash\', \'closing_cash\', \'expected_cash\', \'cash_difference\',
        \'notes\', \'opened_at\', \'closed_at\'
    ];
    protected $casts = [\'opened_at\' => \'datetime\', \'closed_at\' => \'datetime\'];
    public function transactions() { return $this->hasMany(Transaction::class); }
    public function openedBy() { return $this->belongsTo(User::class, \'opened_by\'); }
}
');

writeFile('app/Models/Transaction.php', '<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Transaction extends Model {
    use HasUuids;
    protected $fillable = [
        \'outlet_id\', \'shift_id\', \'user_id\', \'order_number\', \'order_type\',
        \'table_number\', \'status\', \'subtotal\', \'discount_amount\', \'tax_amount\',
        \'total\', \'payment_method\', \'amount_paid\', \'change_amount\',
        \'customer_wa\', \'customer_email\', \'notes\', \'voided_by\',
        \'void_reason\', \'voided_at\', \'is_synced\'
    ];
    protected $casts = [
        \'subtotal\' => \'decimal:2\', \'total\' => \'decimal:2\',
        \'voided_at\' => \'datetime\', \'is_synced\' => \'boolean\'
    ];
    public function items() { return $this->hasMany(TransactionItem::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function outlet() { return $this->belongsTo(Outlet::class); }
    public function shift() { return $this->belongsTo(Shift::class); }
}
');

writeFile('app/Models/TransactionItem.php', '<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class TransactionItem extends Model {
    use HasUuids;
    protected $fillable = [
        \'transaction_id\', \'product_id\', \'product_name\', \'variant_id\',
        \'variant_name\', \'unit_price\', \'quantity\', \'subtotal\', \'addons\'
    ];
    protected $casts = [\'addons\' => \'array\', \'unit_price\' => \'decimal:2\', \'subtotal\' => \'decimal:2\'];
    public function product() { return $this->belongsTo(Product::class); }
}
');

writeFile('app/Models/AuditLog.php', '<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class AuditLog extends Model {
    use HasUuids;
    protected $fillable = [\'outlet_id\', \'user_id\', \'action\', \'entity_type\', \'entity_id\', \'old_value\', \'new_value\', \'ip_address\'];
    protected $casts = [\'old_value\' => \'array\', \'new_value\' => \'array\'];
}
');

writeFile('app/Models/NotificationLog.php', '<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class NotificationLog extends Model {
    use HasUuids;
    protected $fillable = [\'outlet_id\', \'channel\', \'notification_type\', \'recipient\', \'subject\', \'message_preview\', \'status\', \'error_message\'];
}
');

// ============================================================
// CONTROLLERS
// ============================================================

writeFile('app/Http/Controllers/Api/AuthController.php', '<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller {
    public function login(Request $request) {
        $request->validate([
            \'email\' => \'required|email\',
            \'password\' => \'required|string\',
        ]);
        $user = User::where(\'email\', $request->email)->where(\'is_active\', true)->first();
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([\'message\' => \'Email atau password salah\'], 401);
        }
        $token = JWTAuth::fromUser($user);
        $user->update([\'last_login_at\' => now()]);
        AuditLog::create([
            \'outlet_id\' => $user->outlet_id,
            \'user_id\' => $user->id,
            \'action\' => \'user_login\',
            \'entity_type\' => \'user\',
            \'entity_id\' => $user->id,
            \'ip_address\' => $request->ip(),
        ]);
        return response()->json([
            \'token\' => $token,
            \'user\' => [
                \'id\' => $user->id,
                \'name\' => $user->name,
                \'email\' => $user->email,
                \'role\' => $user->role,
                \'outlet_id\' => $user->outlet_id,
            ]
        ]);
    }

    public function me(Request $request) {
        return response()->json([\'user\' => $request->user()]);
    }

    public function logout(Request $request) {
        JWTAuth::invalidate(JWTAuth::getToken());
        return response()->json([\'message\' => \'Berhasil logout\']);
    }

    public function verifyPin(Request $request) {
        $request->validate([\'pin\' => \'required|string\']);
        $user = $request->user();
        if (!Hash::check($request->pin, $user->pin)) {
            return response()->json([\'message\' => \'PIN salah\'], 401);
        }
        return response()->json([\'message\' => \'PIN valid\']);
    }
}
');

writeFile('app/Http/Controllers/Api/ProductController.php', '<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Stock;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class ProductController extends Controller {
    public function index(Request $request) {
        $outletId = $request->user()->outlet_id;
        $query = Product::with([\'category\', \'variants\', \'addons\', \'stock\'])
            ->where(\'outlet_id\', $outletId);
        if ($request->category_id) $query->where(\'category_id\', $request->category_id);
        if ($request->search) $query->where(\'name\', \'ilike\', \'%\' . $request->search . \'%\');
        if ($request->has(\'is_active\')) $query->where(\'is_active\', $request->boolean(\'is_active\'));
        return response()->json([\'data\' => $query->orderBy(\'name\')->get()]);
    }

    public function store(Request $request) {
        $request->validate([
            \'name\' => \'required|string|max:150\',
            \'base_price\' => \'required|numeric|min:0\',
            \'category_id\' => \'required|uuid\',
        ]);
        $outletId = $request->user()->outlet_id;
        $product = Product::create(array_merge($request->only([
            \'category_id\', \'name\', \'description\', \'base_price\',
            \'image_emoji\', \'sku\', \'track_stock\'
        ]), [\'outlet_id\' => $outletId, \'is_active\' => true]));

        if ($product->track_stock) {
            Stock::create([
                \'outlet_id\' => $outletId,
                \'product_id\' => $product->id,
                \'quantity\' => 0,
                \'unit\' => $request->unit ?? \'pcs\',
                \'low_stock_threshold\' => $request->low_stock_threshold ?? 5,
            ]);
        }

        AuditLog::create([
            \'outlet_id\' => $outletId,
            \'user_id\' => $request->user()->id,
            \'action\' => \'product_created\',
            \'entity_type\' => \'product\',
            \'entity_id\' => $product->id,
            \'new_value\' => $product->toArray(),
            \'ip_address\' => $request->ip(),
        ]);

        return response()->json([\'data\' => $product->load([\'variants\', \'addons\', \'stock\'])], 201);
    }

    public function show(Request $request, $id) {
        $product = Product::with([\'category\', \'variants\', \'addons\', \'stock\'])
            ->where(\'outlet_id\', $request->user()->outlet_id)
            ->findOrFail($id);
        return response()->json([\'data\' => $product]);
    }

    public function update(Request $request, $id) {
        $outletId = $request->user()->outlet_id;
        $product = Product::where(\'outlet_id\', $outletId)->findOrFail($id);
        $oldPrice = $product->base_price;
        $product->update($request->only([
            \'category_id\', \'name\', \'description\', \'base_price\',
            \'image_emoji\', \'sku\', \'track_stock\', \'is_active\'
        ]));

        $action = $oldPrice != $product->base_price ? \'product_price_changed\' : \'product_updated\';
        AuditLog::create([
            \'outlet_id\' => $outletId,
            \'user_id\' => $request->user()->id,
            \'action\' => $action,
            \'entity_type\' => \'product\',
            \'entity_id\' => $product->id,
            \'old_value\' => [\'base_price\' => $oldPrice],
            \'new_value\' => $product->toArray(),
            \'ip_address\' => $request->ip(),
        ]);
        return response()->json([\'data\' => $product->load([\'variants\', \'addons\', \'stock\'])]);
    }

    public function toggle(Request $request, $id) {
        $product = Product::where(\'outlet_id\', $request->user()->outlet_id)->findOrFail($id);
        $product->update([\'is_active\' => !$product->is_active]);
        return response()->json([\'data\' => $product, \'is_active\' => $product->is_active]);
    }
}
');

writeFile('app/Http/Controllers/Api/CategoryController.php', '<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller {
    public function index(Request $request) {
        $categories = Category::where(\'outlet_id\', $request->user()->outlet_id)
            ->where(\'is_active\', true)
            ->orderBy(\'sort_order\')
            ->get();
        return response()->json([\'data\' => $categories]);
    }

    public function store(Request $request) {
        $request->validate([\'name\' => \'required|string|max:100\']);
        $category = Category::create(array_merge(
            $request->only([\'name\', \'icon\', \'sort_order\']),
            [\'outlet_id\' => $request->user()->outlet_id]
        ));
        return response()->json([\'data\' => $category], 201);
    }

    public function update(Request $request, $id) {
        $category = Category::where(\'outlet_id\', $request->user()->outlet_id)->findOrFail($id);
        $category->update($request->only([\'name\', \'icon\', \'sort_order\', \'is_active\']));
        return response()->json([\'data\' => $category]);
    }
}
');

writeFile('app/Http/Controllers/Api/StockController.php', '<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class StockController extends Controller {
    public function index(Request $request) {
        $stocks = Stock::with(\'product\')
            ->whereHas(\'product\', fn($q) => $q->where(\'outlet_id\', $request->user()->outlet_id))
            ->get();
        return response()->json([\'data\' => $stocks]);
    }

    public function update(Request $request, $id) {
        $request->validate([
            \'quantity_change\' => \'required|numeric\',
            \'movement_type\' => \'required|in:restock,adjustment,waste\',
            \'notes\' => \'nullable|string\',
        ]);

        $stock = Stock::whereHas(\'product\', fn($q) => $q->where(\'outlet_id\', $request->user()->outlet_id))
            ->where(\'product_id\', $id)
            ->firstOrFail();

        $change = $request->movement_type === \'waste\'
            ? -abs($request->quantity_change)
            : $request->quantity_change;

        $before = $stock->quantity;
        $after = max(0, $before + $change);

        $stock->update([\'quantity\' => $after]);

        StockMovement::create([
            \'outlet_id\' => $request->user()->outlet_id,
            \'product_id\' => $id,
            \'user_id\' => $request->user()->id,
            \'movement_type\' => $request->movement_type,
            \'quantity_before\' => $before,
            \'quantity_change\' => $change,
            \'quantity_after\' => $after,
            \'notes\' => $request->notes,
        ]);

        AuditLog::create([
            \'outlet_id\' => $request->user()->outlet_id,
            \'user_id\' => $request->user()->id,
            \'action\' => \'stock_adjusted\',
            \'entity_type\' => \'stock\',
            \'entity_id\' => $stock->id,
            \'old_value\' => [\'quantity\' => $before],
            \'new_value\' => [\'quantity\' => $after],
            \'ip_address\' => $request->ip(),
        ]);

        return response()->json([\'data\' => $stock->fresh(\'product\')]);
    }

    public function movements(Request $request) {
        $movements = StockMovement::with(\'product\', \'user\')
            ->where(\'outlet_id\', $request->user()->outlet_id)
            ->orderByDesc(\'created_at\')
            ->limit(100)
            ->get();
        return response()->json([\'data\' => $movements]);
    }

    public function lowStock(Request $request) {
        $stocks = Stock::with(\'product\')
            ->whereHas(\'product\', fn($q) => $q->where(\'outlet_id\', $request->user()->outlet_id)->where(\'is_active\', true))
            ->whereColumn(\'quantity\', \'<=\', \'low_stock_threshold\')
            ->get();
        return response()->json([\'data\' => $stocks]);
    }
}
');

writeFile('app/Http/Controllers/Api/TransactionController.php', '<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller {
    public function index(Request $request) {
        $query = Transaction::with([\'items\', \'user\'])
            ->where(\'outlet_id\', $request->user()->outlet_id);
        if ($request->date) $query->whereDate(\'created_at\', $request->date);
        if ($request->status) $query->where(\'status\', $request->status);
        return response()->json([\'data\' => $query->orderByDesc(\'created_at\')->limit(100)->get()]);
    }

    public function store(Request $request) {
        $request->validate([
            \'items\' => \'required|array|min:1\',
            \'payment_method\' => \'required|in:cash,qris,transfer\',
            \'total\' => \'required|numeric|min:0\',
        ]);

        $outletId = $request->user()->outlet_id;

        DB::beginTransaction();
        try {
            $orderNumber = \'MR-\' . date(\'Ymd\') . \'-\' . strtoupper(Str::random(4));

            $transaction = Transaction::create([
                \'outlet_id\' => $outletId,
                \'shift_id\' => $request->shift_id,
                \'user_id\' => $request->user()->id,
                \'order_number\' => $orderNumber,
                \'order_type\' => $request->order_type ?? \'dine_in\',
                \'table_number\' => $request->table_number,
                \'status\' => \'completed\',
                \'subtotal\' => $request->subtotal ?? $request->total,
                \'discount_amount\' => $request->discount_amount ?? 0,
                \'total\' => $request->total,
                \'payment_method\' => $request->payment_method,
                \'amount_paid\' => $request->amount_paid,
                \'change_amount\' => $request->change_amount ?? 0,
                \'customer_email\' => $request->customer_email,
                \'notes\' => $request->notes,
                \'is_synced\' => true,
            ]);

            foreach ($request->items as $item) {
                TransactionItem::create([
                    \'transaction_id\' => $transaction->id,
                    \'product_id\' => $item[\'product_id\'],
                    \'product_name\' => $item[\'product_name\'],
                    \'variant_id\' => $item[\'variant_id\'] ?? null,
                    \'variant_name\' => $item[\'variant_name\'] ?? null,
                    \'unit_price\' => $item[\'unit_price\'],
                    \'quantity\' => $item[\'quantity\'],
                    \'subtotal\' => $item[\'subtotal\'],
                    \'addons\' => $item[\'addons\'] ?? [],
                ]);

                // Kurangi stok
                $stock = Stock::where(\'outlet_id\', $outletId)
                    ->where(\'product_id\', $item[\'product_id\'])
                    ->first();
                if ($stock) {
                    $before = $stock->quantity;
                    $after = max(0, $before - $item[\'quantity\']);
                    $stock->update([\'quantity\' => $after]);
                    StockMovement::create([
                        \'outlet_id\' => $outletId,
                        \'product_id\' => $item[\'product_id\'],
                        \'user_id\' => $request->user()->id,
                        \'transaction_id\' => $transaction->id,
                        \'movement_type\' => \'sale\',
                        \'quantity_before\' => $before,
                        \'quantity_change\' => -$item[\'quantity\'],
                        \'quantity_after\' => $after,
                    ]);
                }
            }

            DB::commit();
            return response()->json([\'data\' => $transaction->load(\'items\')], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([\'message\' => \'Gagal membuat transaksi: \' . $e->getMessage()], 500);
        }
    }

    public function void(Request $request, $id) {
        $request->validate([\'void_reason\' => \'required|string\']);
        $transaction = Transaction::where(\'outlet_id\', $request->user()->outlet_id)
            ->where(\'status\', \'completed\')
            ->findOrFail($id);

        DB::beginTransaction();
        try {
            $transaction->update([
                \'status\' => \'voided\',
                \'voided_by\' => $request->user()->id,
                \'void_reason\' => $request->void_reason,
                \'voided_at\' => now(),
            ]);

            // Kembalikan stok
            foreach ($transaction->items as $item) {
                $stock = Stock::where(\'outlet_id\', $transaction->outlet_id)
                    ->where(\'product_id\', $item->product_id)->first();
                if ($stock) {
                    $before = $stock->quantity;
                    $after = $before + $item->quantity;
                    $stock->update([\'quantity\' => $after]);
                    StockMovement::create([
                        \'outlet_id\' => $transaction->outlet_id,
                        \'product_id\' => $item->product_id,
                        \'user_id\' => $request->user()->id,
                        \'transaction_id\' => $transaction->id,
                        \'movement_type\' => \'void_return\',
                        \'quantity_before\' => $before,
                        \'quantity_change\' => $item->quantity,
                        \'quantity_after\' => $after,
                    ]);
                }
            }

            AuditLog::create([
                \'outlet_id\' => $transaction->outlet_id,
                \'user_id\' => $request->user()->id,
                \'action\' => \'transaction_voided\',
                \'entity_type\' => \'transaction\',
                \'entity_id\' => $transaction->id,
                \'new_value\' => [\'void_reason\' => $request->void_reason],
                \'ip_address\' => $request->ip(),
            ]);

            DB::commit();
            return response()->json([\'data\' => $transaction->fresh()]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([\'message\' => \'Gagal void transaksi\'], 500);
        }
    }
}
');

writeFile('app/Http/Controllers/Api/ReportController.php', '<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller {
    public function daily(Request $request) {
        $outletId = $request->user()->outlet_id;
        $date = $request->date ?? today()->toDateString();

        $transactions = Transaction::where(\'outlet_id\', $outletId)
            ->whereDate(\'created_at\', $date)
            ->where(\'status\', \'completed\')
            ->get();

        return response()->json([\'data\' => [
            \'date\' => $date,
            \'total_revenue\' => $transactions->sum(\'total\'),
            \'total_transactions\' => $transactions->count(),
            \'avg_order\' => $transactions->count() > 0 ? $transactions->avg(\'total\') : 0,
            \'cash_revenue\' => $transactions->where(\'payment_method\', \'cash\')->sum(\'total\'),
            \'qris_revenue\' => $transactions->where(\'payment_method\', \'qris\')->sum(\'total\'),
            \'transfer_revenue\' => $transactions->where(\'payment_method\', \'transfer\')->sum(\'total\'),
        ]]);
    }

    public function weekly(Request $request) {
        $outletId = $request->user()->outlet_id;
        $data = DB::select("
            SELECT DATE(created_at) as date,
                   COUNT(*) as total_transactions,
                   SUM(total) as total_revenue
            FROM transactions
            WHERE outlet_id = ? AND status = \'completed\'
              AND created_at >= NOW() - INTERVAL \'7 days\'
            GROUP BY DATE(created_at)
            ORDER BY date ASC
        ", [$outletId]);
        return response()->json([\'data\' => $data]);
    }

    public function topProducts(Request $request) {
        $outletId = $request->user()->outlet_id;
        $days = $request->days ?? 7;
        $data = DB::select("
            SELECT ti.product_name, ti.product_id,
                   SUM(ti.quantity) as total_qty,
                   SUM(ti.subtotal) as total_revenue
            FROM transaction_items ti
            JOIN transactions t ON ti.transaction_id = t.id
            WHERE t.outlet_id = ? AND t.status = \'completed\'
              AND t.created_at >= NOW() - INTERVAL \'" . intval($days) . " days\'
            GROUP BY ti.product_id, ti.product_name
            ORDER BY total_revenue DESC
            LIMIT 10
        ", [$outletId]);
        return response()->json([\'data\' => $data]);
    }
}
');

writeFile('app/Http/Controllers/Api/ShiftController.php', '<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Models\Transaction;
use Illuminate\Http\Request;

class ShiftController extends Controller {
    public function open(Request $request) {
        $request->validate([\'opening_cash\' => \'required|numeric|min:0\']);
        $existing = Shift::where(\'outlet_id\', $request->user()->outlet_id)
            ->where(\'status\', \'open\')->first();
        if ($existing) return response()->json([\'message\' => \'Shift sudah terbuka\'], 400);
        $shift = Shift::create([
            \'outlet_id\' => $request->user()->outlet_id,
            \'opened_by\' => $request->user()->id,
            \'status\' => \'open\',
            \'opening_cash\' => $request->opening_cash,
            \'opened_at\' => now(),
        ]);
        return response()->json([\'data\' => $shift], 201);
    }

    public function close(Request $request, $id) {
        $request->validate([\'closing_cash\' => \'required|numeric|min:0\']);
        $shift = Shift::where(\'outlet_id\', $request->user()->outlet_id)
            ->where(\'status\', \'open\')->findOrFail($id);
        $cashTransactions = Transaction::where(\'shift_id\', $shift->id)
            ->where(\'status\', \'completed\')->where(\'payment_method\', \'cash\')->sum(\'total\');
        $expected = $shift->opening_cash + $cashTransactions;
        $shift->update([
            \'status\' => \'closed\',
            \'closed_by\' => $request->user()->id,
            \'closing_cash\' => $request->closing_cash,
            \'expected_cash\' => $expected,
            \'cash_difference\' => $request->closing_cash - $expected,
            \'notes\' => $request->notes,
            \'closed_at\' => now(),
        ]);
        return response()->json([\'data\' => $shift]);
    }

    public function current(Request $request) {
        $shift = Shift::where(\'outlet_id\', $request->user()->outlet_id)
            ->where(\'status\', \'open\')->with(\'openedBy\')->first();
        return response()->json([\'data\' => $shift]);
    }
}
');

// ============================================================
// ROUTES
// ============================================================

writeFile('routes/api.php', '<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\ShiftController;
use App\Http\Controllers\Api\ReportController;

// Public routes
Route::prefix(\'auth\')->group(function () {
    Route::post(\'login\', [AuthController::class, \'login\']);
});

// Protected routes
Route::middleware(\'auth:api\')->group(function () {
    Route::prefix(\'auth\')->group(function () {
        Route::get(\'me\', [AuthController::class, \'me\']);
        Route::post(\'logout\', [AuthController::class, \'logout\']);
        Route::post(\'verify-pin\', [AuthController::class, \'verifyPin\']);
    });

    // Categories
    Route::apiResource(\'categories\', CategoryController::class)->only([\'index\', \'store\', \'update\']);

    // Products
    Route::apiResource(\'products\', ProductController::class)->only([\'index\', \'store\', \'show\', \'update\']);
    Route::patch(\'products/{id}/toggle\', [ProductController::class, \'toggle\']);

    // Stock
    Route::get(\'stocks\', [StockController::class, \'index\']);
    Route::get(\'stocks/low\', [StockController::class, \'lowStock\']);
    Route::get(\'stocks/movements\', [StockController::class, \'movements\']);
    Route::patch(\'stocks/{id}\', [StockController::class, \'update\']);

    // Transactions
    Route::get(\'transactions\', [TransactionController::class, \'index\']);
    Route::post(\'transactions\', [TransactionController::class, \'store\']);
    Route::patch(\'transactions/{id}/void\', [TransactionController::class, \'void\']);

    // Shifts
    Route::post(\'shifts/open\', [ShiftController::class, \'open\']);
    Route::patch(\'shifts/{id}/close\', [ShiftController::class, \'close\']);
    Route::get(\'shifts/current\', [ShiftController::class, \'current\']);

    // Reports
    Route::get(\'reports/daily\', [ReportController::class, \'daily\']);
    Route::get(\'reports/weekly\', [ReportController::class, \'weekly\']);
    Route::get(\'reports/top-products\', [ReportController::class, \'topProducts\']);
});
');

// ============================================================
// SEEDER
// ============================================================

writeFile('database/seeders/DatabaseSeeder.php', '<?php
namespace Database\Seeders;
use App\Models\Outlet;
use App\Models\User;
use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder {
    public function run(): void {
        // Outlet
        $outlet = Outlet::create([
            \'id\' => Str::uuid(),
            \'name\' => \'Mikha Roastery\',
            \'address\' => \'Bandung, Jawa Barat\',
            \'email\' => \'hello@mikharoastery.com\',
            \'is_active\' => true,
        ]);

        // Users
        $users = [
            [\'name\' => \'Budi Santoso\', \'email\' => \'owner@mikha.com\', \'role\' => \'owner\'],
            [\'name\' => \'Sari Dewi\', \'email\' => \'manager@mikha.com\', \'role\' => \'manager\'],
            [\'name\' => \'Rini Wulandari\', \'email\' => \'kasir@mikha.com\', \'role\' => \'kasir\'],
            [\'name\' => \'Deni Pratama\', \'email\' => \'admin@mikha.com\', \'role\' => \'admin\'],
        ];

        $passwords = [\'owner\' => \'owner123\', \'manager\' => \'manager123\', \'kasir\' => \'kasir123\', \'admin\' => \'admin123\'];

        foreach ($users as $u) {
            User::create([
                \'id\' => Str::uuid(),
                \'outlet_id\' => $outlet->id,
                \'name\' => $u[\'name\'],
                \'email\' => $u[\'email\'],
                \'password\' => Hash::make($passwords[$u[\'role\']]),
                \'pin\' => Hash::make(\'1234\'),
                \'role\' => $u[\'role\'],
                \'is_active\' => true,
            ]);
        }

        // Categories
        $categories = [
            [\'name\' => \'Espresso\', \'icon\' => \'coffee\'],
            [\'name\' => \'Manual Brew\', \'icon\' => \'droplets\'],
            [\'name\' => \'Non Kopi\', \'icon\' => \'cup-soda\'],
            [\'name\' => \'Makanan\', \'icon\' => \'utensils\'],
            [\'name\' => \'Beans\', \'icon\' => \'package\'],
        ];

        $categoryIds = [];
        foreach ($categories as $i => $c) {
            $cat = Category::create([
                \'id\' => Str::uuid(),
                \'outlet_id\' => $outlet->id,
                \'name\' => $c[\'name\'],
                \'icon\' => $c[\'icon\'],
                \'sort_order\' => $i + 1,
                \'is_active\' => true,
            ]);
            $categoryIds[$c[\'name\']] = $cat->id;
        }

        // Products
        $products = [
            [\'name\' => \'Espresso\', \'price\' => 22000, \'cat\' => \'Espresso\', \'emoji\' => \'☕\'],
            [\'name\' => \'Americano\', \'price\' => 27000, \'cat\' => \'Espresso\', \'emoji\' => \'🖤\'],
            [\'name\' => \'Cappuccino\', \'price\' => 32000, \'cat\' => \'Espresso\', \'emoji\' => \'🍵\'],
            [\'name\' => \'Latte\', \'price\' => 35000, \'cat\' => \'Espresso\', \'emoji\' => \'🥛\'],
            [\'name\' => \'Flat White\', \'price\' => 35000, \'cat\' => \'Espresso\', \'emoji\' => \'☁️\'],
            [\'name\' => \'V60 Pour Over\', \'price\' => 38000, \'cat\' => \'Manual Brew\', \'emoji\' => \'⬡\'],
            [\'name\' => \'Aeropress\', \'price\' => 35000, \'cat\' => \'Manual Brew\', \'emoji\' => \'◎\'],
            [\'name\' => \'Chocolate\', \'price\' => 28000, \'cat\' => \'Non Kopi\', \'emoji\' => \'🍫\'],
            [\'name\' => \'Matcha Latte\', \'price\' => 33000, \'cat\' => \'Non Kopi\', \'emoji\' => \'🍃\'],
            [\'name\' => \'Croissant\', \'price\' => 24000, \'cat\' => \'Makanan\', \'emoji\' => \'🥐\'],
            [\'name\' => \'Banana Bread\', \'price\' => 26000, \'cat\' => \'Makanan\', \'emoji\' => \'🍞\'],
            [\'name\' => \'Cikajang Natural 100g\', \'price\' => 120000, \'cat\' => \'Beans\', \'emoji\' => \'☕\'],
        ];

        foreach ($products as $p) {
            $product = Product::create([
                \'id\' => Str::uuid(),
                \'outlet_id\' => $outlet->id,
                \'category_id\' => $categoryIds[$p[\'cat\']],
                \'name\' => $p[\'name\'],
                \'base_price\' => $p[\'price\'],
                \'image_emoji\' => $p[\'emoji\'],
                \'is_active\' => true,
                \'track_stock\' => true,
            ]);

            Stock::create([
                \'id\' => Str::uuid(),
                \'outlet_id\' => $outlet->id,
                \'product_id\' => $product->id,
                \'quantity\' => rand(10, 50),
                \'unit\' => \'pcs\',
                \'low_stock_threshold\' => 5,
            ]);
        }

        echo "✅ Seeder selesai!\n";
        echo "Email: owner@mikha.com | Password: owner123\n";
    }
}
');

// ============================================================
// CORS & JWT CONFIG
// ============================================================

writeFile('config/cors.php', '<?php
return [
    \'paths\' => [\'api/*\'],
    \'allowed_methods\' => [\'*\'],
    \'allowed_origins\' => [\'http://localhost:3000\'],
    \'allowed_origins_patterns\' => [],
    \'allowed_headers\' => [\'*\'],
    \'exposed_headers\' => [],
    \'max_age\' => 0,
    \'supports_credentials\' => true,
];
');

// Update auth config to use JWT
$authConfig = file_get_contents('config/auth.php');
$authConfig = str_replace(
    "'driver' => 'session',",
    "'driver' => 'jwt',",
    $authConfig
);
$authConfig = str_replace(
    "'provider' => 'users',\n        ],\n\n        'api' => [\n            'driver' => 'sanctum',",
    "'provider' => 'users',\n        ],\n\n        'api' => [\n            'driver' => 'jwt',",
    $authConfig
);
file_put_contents('config/auth.php', $authConfig);
echo "✓ config/auth.php (JWT updated)\n";

echo "\n✅ Setup Laravel selesai!\n";
echo "Jalankan:\n";
echo "1. php artisan db:seed\n";
echo "2. php artisan serve --port=8000\n";
