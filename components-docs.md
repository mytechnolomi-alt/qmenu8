# مستندات کامل کامپوننت‌های DB و Upload

> این داکیومنت برای آموزش هوش مصنوعی طراحی شده تا بتواند با استفاده از این دو کامپوننت، اپلیکیشن‌های PHP بسازد.

---

## فهرست مطالب

1. [معرفی و معماری کلی](#1-معرفی-و-معماری-کلی)
2. [کامپوننت DB — راهنمای کامل](#2-کامپوننت-db)
3. [کامپوننت Upload — راهنمای کامل](#3-کامپوننت-upload)
4. [ترکیب دو کامپوننت — الگوهای عملی](#4-ترکیب-دو-کامپوننت)
5. [قوانین و محدودیت‌ها](#5-قوانین-و-محدودیتها)
6. [نمونه پروژه‌های کامل](#6-نمونه-پروژههای-کامل)

---

## 1. معرفی و معماری کلی

### ساختار پوشه‌ها

```
project-root/
├── components/
│   ├── db/
│   │   ├── DB.php              # کلاس اصلی دیتابیس
│   │   ├── QueryBuilder.php    # کوئری بیلدر زنجیره‌ای
│   │   ├── Model.php           # مدل Active Record
│   │   ├── Migration.php       # سیستم مایگریشن
│   │   ├── config.php          # تنظیمات اتصال
│   │   ├── init.php            # بارگذاری و مقداردهی اولیه
│   │   ├── install.php         # نصب‌کننده (حذف بعد از نصب)
│   │   └── migrations/         # فایل‌های مایگریشن
│   └── upload/
│       ├── FileUploader.php    # کلاس اصلی آپلود
│       ├── config.php          # تنظیمات آپلود
│       ├── init.php            # بارگذاری (db + upload)
│       ├── install.php         # نصب‌کننده (حذف بعد از نصب)
│       ├── ajax_handler.php    # پردازشگر AJAX
│       └── assets/
│           ├── css/file-uploader.css
│           └── js/file-uploader.js
├── applicationuploadfolder/    # محل ذخیره فایل‌های آپلودشده (ساخته می‌شود توسط installer)
├── assets/                     # فایل‌های CSS/JS اپلیکیشن
└── index.php                   # صفحه اصلی اپلیکیشن
```

### وابستگی‌ها

- **کامپوننت DB**: مستقل — فقط به PHP با PDO نیاز دارد
- **کامپوننت Upload**: وابسته به کامپوننت DB — حتماً اول DB نصب شود

### نحوه بارگذاری

```php
// فقط DB
require_once 'components/db/init.php';
$db = \Components\Db\DB::connection();

// DB + Upload (init.php آپلود خودش DB را هم لود می‌کند)
require_once 'components/upload/init.php';
$config   = require 'components/upload/config.php';
$uploader = new \Components\Upload\FileUploader($config);
```

---

## 2. کامپوننت DB

### 2.1 کلاس DB — عملیات پایه

Namespace: `Components\Db\DB`

#### اتصال

```php
// اتصال پیش‌فرض
$db = \Components\Db\DB::connection();

// اتصال نام‌گذاری شده (برای چند دیتابیس)
$logDb = \Components\Db\DB::connection('logs');
```

> **نکته مهم**: `DB::init()` در فایل `init.php` صدا زده می‌شود. نیازی به فراخوانی دستی نیست.

#### فایل تنظیمات (`config.php`)

```php
return [
    'default' => 'mysql',
    'connections' => [
        'mysql' => [
            'driver'    => 'mysql',
            'host'      => 'localhost',
            'port'      => 3306,
            'dbname'    => 'my_database',
            'username'  => 'root',
            'password'  => '',
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',          // پیشوند جداول (اختیاری)
            'timezone'  => '+03:30',    // منطقه زمانی
        ],
        // اتصال دوم (اختیاری)
        'logs' => [
            'driver'   => 'mysql',
            'host'     => 'localhost',
            'dbname'   => 'logs_db',
            'username' => 'root',
            'password' => '',
            'charset'  => 'utf8mb4',
        ],
    ],
    'options' => [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_STRINGIFY_FETCHES  => false,
    ],
    'logging' => [
        'enabled'    => false,
        'slow_query' => 1.0,      // ثانیه — کوئری‌های کندتر لاگ می‌شوند
        'log_file'   => __DIR__ . '/logs/queries.log',
    ],
    'migrations_path' => __DIR__ . '/migrations',
];
```

---

### 2.2 عملیات CRUD

#### درج (Insert)

```php
// یک ردیف — خروجی: ID رکورد جدید (int)
$id = $db->insert('users', [
    'name'  => 'علی',
    'email' => 'ali@test.com',
    'role'  => 'admin',
]);
// $id = 1

// چند ردیف — خروجی: تعداد ردیف‌های درج شده (int)
$count = $db->insertMany('users', [
    ['name' => 'حسن', 'email' => 'hasan@test.com', 'role' => 'user'],
    ['name' => 'رضا', 'email' => 'reza@test.com',  'role' => 'user'],
]);
// $count = 2

// درج یا آپدیت (Upsert) — اگر رکورد وجود داشت فقط ستون‌های مشخص‌شده آپدیت می‌شوند
$db->upsert('users', [
    'email' => 'ali@test.com',
    'name'  => 'علی جدید',
], ['name']);  // فقط name آپدیت می‌شود
```

**قاعده**: `insert` همیشه `lastInsertId` را برمی‌گرداند. `insertMany` تعداد ردیف‌ها را. `upsert` هم `lastInsertId` را.

#### خواندن (Select)

```php
// پیدا کردن با ID — خروجی: object یا null
$user = $db->find('users', 5);
// $user->name, $user->email, ...

// پیدا کردن با ID و کلید اصلی سفارشی
$item = $db->find('products', 100, 'product_id');

// پیدا کردن با شرط — خروجی: object یا null (فقط اولین نتیجه)
$admin = $db->findBy('users', ['role' => 'admin', 'is_active' => 1]);

// همه رکوردها با شرط — خروجی: array of objects
$users = $db->findAll('users', ['role' => 'admin'], 'name ASC', 10, 0);
// پارامترها: جدول, شرط‌ها, مرتب‌سازی, limit, offset
// همه اختیاری هستند بجز جدول

// بدون شرط — همه رکوردها
$allUsers = $db->findAll('users');
```

**خروجی**: `find` و `findBy` یک `object` یا `null`. `findAll` یک `array` از `object`.

#### ویرایش (Update)

```php
// خروجی: تعداد ردیف‌های تغییر یافته (int)
$affected = $db->update('users', 
    ['name' => 'نام جدید', 'updated_at' => date('Y-m-d H:i:s')],  // داده‌ها
    ['id' => 5]  // شرط
);
```

#### حذف (Delete)

```php
// خروجی: تعداد ردیف‌های حذف شده (int)
$deleted = $db->delete('users', ['id' => 5]);
```

---

### 2.3 سیستم شرط‌ها (Where Conditions)

شرط‌ها یک آرایه associative هستند. کلید شامل نام ستون + عملگر (اختیاری) و مقدار.

```php
$conditions = [
    // مقایسه ساده (= پیش‌فرض)
    'status' => 'active',
    
    // عملگرهای مقایسه
    'age >='        => 18,
    'age <'         => 60,
    'price <='      => 1000,
    'id !='         => 5,
    
    // LIKE — جستجوی متنی
    'name LIKE'     => '%علی%',
    'email NOT LIKE'=> '%spam%',
    
    // IN — مقادیر چندگانه
    'role IN'       => ['admin', 'editor', 'moderator'],
    'id NOT IN'     => [1, 2, 3],
    
    // NULL چک
    'deleted_at IS'     => null,   // IS NULL
    'verified_at IS NOT'=> null,   // IS NOT NULL
    
    // BETWEEN — بازه
    'id BETWEEN'        => [10, 50],
    'created_at BETWEEN'=> ['2024-01-01', '2024-12-31'],
];

// استفاده در هر متد:
$db->findAll('users', $conditions);
$db->update('users', $data, $conditions);
$db->delete('users', $conditions);
$db->count('users', $conditions);
$db->exists('users', $conditions);
```

**عملگرهای پشتیبانی‌شده**: `=`, `!=`, `<>`, `>`, `<`, `>=`, `<=`, `LIKE`, `NOT LIKE`, `IN`, `NOT IN`, `IS`, `IS NOT`, `BETWEEN`

**قاعده**: همه شرط‌ها با `AND` ترکیب می‌شوند. اگر `OR` نیاز دارید از Query Builder استفاده کنید.

---

### 2.4 کوئری مستقیم (Raw Queries)

وقتی نیاز به کوئری پیچیده‌تر دارید:

```php
// لیست — خروجی: array of objects
$users = $db->query(
    "SELECT u.*, COUNT(o.id) as order_count 
     FROM users u 
     LEFT JOIN orders o ON o.user_id = u.id 
     WHERE u.role = ? AND u.is_active = ? 
     GROUP BY u.id 
     ORDER BY order_count DESC",
    ['admin', 1]
);

// یک ردیف — خروجی: object یا null
$user = $db->queryOne(
    "SELECT * FROM users WHERE email = ? LIMIT 1",
    ['ali@test.com']
);

// یک مقدار — خروجی: scalar (string|int|null)
$count = $db->queryValue("SELECT COUNT(*) FROM users WHERE role = ?", ['admin']);
$name  = $db->queryValue("SELECT name FROM users WHERE id = ?", [5]);

// یک ستون — خروجی: array of scalar values
$names  = $db->queryColumn("SELECT name FROM users ORDER BY name");
// ['حسن', 'رضا', 'علی']

$emails = $db->queryColumn("SELECT email FROM users WHERE role = ?", ['admin']);
// ['admin1@test.com', 'admin2@test.com']

// جفت key-value — خروجی: associative array
$map = $db->queryPairs("SELECT id, name FROM users");
// [1 => 'علی', 2 => 'حسن', 3 => 'رضا']

// اجرای دستور بدون خروجی خاص — خروجی: PDOStatement
$stmt = $db->execute("UPDATE users SET last_login = NOW() WHERE id = ?", [5]);
$affected = $stmt->rowCount();
```

**قاعده**: همیشه از `?` (placeholder) برای پارامترها استفاده کنید. هرگز مقادیر را مستقیم در SQL قرار ندهید (SQL Injection).

---

### 2.5 Query Builder — کوئری‌ساز زنجیره‌ای

برای ساخت کوئری‌های پیچیده بدون نوشتن SQL خام:

```php
// شروع با from
$query = $db->from('users');
```

#### انتخاب ستون‌ها

```php
$db->from('users')
    ->select('id', 'name', 'email')
    ->get();

// ستون محاسباتی
$db->from('orders')
    ->select('user_id')
    ->selectRaw('SUM(total) as total_amount')
    ->groupBy('user_id')
    ->get();

// حذف تکراری‌ها
$db->from('orders')
    ->select('city')
    ->distinct()
    ->get();
```

#### شرط‌ها

```php
$db->from('users')
    ->where('is_active', 1)                    // = پیش‌فرض
    ->where('age', '>=', 18)                   // عملگر مقایسه
    ->where('role', 'IN', ['admin', 'editor']) // IN
    ->where('name', 'LIKE', '%علی%')           // LIKE
    ->where('score', 'BETWEEN', [80, 100])     // BETWEEN
    ->get();

// OR
$db->from('users')
    ->where('role', 'admin')
    ->orWhere('role', 'superadmin')
    ->get();

// NULL
$db->from('users')
    ->whereNull('deleted_at')       // IS NULL
    ->whereNotNull('verified_at')   // IS NOT NULL
    ->get();

// شرط خام (Raw)
$db->from('orders')
    ->whereRaw('YEAR(created_at) = ? AND MONTH(created_at) = ?', [2024, 6])
    ->get();
```

#### مرتب‌سازی

```php
$db->from('users')
    ->orderBy('name', 'ASC')
    ->orderBy('created_at', 'DESC')
    ->get();

// میانبر: آخرین رکوردها (بر اساس created_at DESC)
$db->from('posts')->latest()->get();

// میانبر: قدیمی‌ترین رکوردها (بر اساس created_at ASC)
$db->from('posts')->oldest()->get();

// با ستون سفارشی
$db->from('posts')->latest('updated_at')->get();
```

#### محدودسازی

```php
$db->from('users')
    ->limit(10)
    ->offset(20)   // skip 20
    ->get();
```

#### گروه‌بندی

```php
$db->from('orders')
    ->select('user_id')
    ->selectRaw('COUNT(*) as count, SUM(total) as total')
    ->groupBy('user_id')
    ->having('COUNT(*) > ?', [5])
    ->get();
```

#### JOIN

```php
// INNER JOIN
$db->from('posts')
    ->select('posts.*', 'users.name as author_name')
    ->join('users', 'posts.user_id', '=', 'users.id')
    ->where('posts.status', 'published')
    ->get();

// LEFT JOIN
$db->from('users')
    ->select('users.*')
    ->selectRaw('COUNT(orders.id) as order_count')
    ->leftJoin('orders', 'users.id', '=', 'orders.user_id')
    ->groupBy('users.id')
    ->get();

// RIGHT JOIN
$db->from('orders')
    ->rightJoin('users', 'orders.user_id', '=', 'users.id')
    ->get();
```

**قاعده JOIN**: پارامترها به ترتیب: نام جدول، ستون چپ، عملگر، ستون راست. prefix جدول خودکار اضافه می‌شود.

#### خروجی‌ها

```php
// لیست — array of objects
$users = $db->from('users')->where('is_active', 1)->get();

// اولین نتیجه — object یا null
$user = $db->from('users')->where('email', 'ali@test.com')->first();

// یک مقدار از یک ستون
$name = $db->from('users')->where('id', 5)->value('name');

// آرایه مقادیر یک ستون
$emails = $db->from('users')->where('is_active', 1)->pluck('email');
// ['ali@test.com', 'hasan@test.com', ...]
```

#### توابع تجمعی (Aggregate)

```php
$count = $db->from('users')->where('is_active', 1)->count();
$total = $db->from('orders')->where('user_id', 5)->sum('total');
$avg   = $db->from('products')->avg('price');
$max   = $db->from('orders')->max('total');
$min   = $db->from('products')->where('category', 'books')->min('price');
$has   = $db->from('users')->where('email', 'ali@test.com')->exists(); // bool
```

#### آپدیت و حذف با Query Builder

```php
// آپدیت — خروجی: تعداد ردیف‌های تغییر یافته
$affected = $db->from('users')
    ->where('last_login', '<', '2024-01-01')
    ->updateQuery(['is_active' => 0]);

// حذف — خروجی: تعداد ردیف‌های حذف شده
$deleted = $db->from('logs')
    ->where('created_at', '<', '2023-01-01')
    ->deleteQuery();
```

#### صفحه‌بندی (Pagination)

```php
// از طریق Query Builder
$page = $db->from('posts')
    ->where('status', 'published')
    ->orderBy('created_at', 'DESC')
    ->paginate(1, 15);  // صفحه 1، هر صفحه 15

// از طریق DB مستقیم
$page = $db->paginate('users', 1, 15, ['is_active' => 1], 'id DESC');
// پارامترها: جدول, صفحه, تعداد, شرط‌ها, مرتب‌سازی
```

**خروجی صفحه‌بندی** (هر دو روش یکسان):

```php
$page['items']     // array of objects — نتایج صفحه فعلی
$page['total']     // int — کل رکوردها
$page['page']      // int — شماره صفحه فعلی
$page['per_page']  // int — تعداد هر صفحه
$page['pages']     // int — تعداد کل صفحات
$page['has_prev']  // bool — صفحه قبلی دارد؟
$page['has_next']  // bool — صفحه بعدی دارد؟
```

#### دیدن SQL تولید شده

```php
$sql = $db->from('users')
    ->where('is_active', 1)
    ->orderBy('name')
    ->toSql();
// "SELECT * FROM `users` WHERE `is_active` = ? ORDER BY `name` ASC"
```

---

### 2.6 ابزارهای کمکی DB

```php
// شمارش
$count = $db->count('users', ['role' => 'admin']);

// وجود دارد؟
$exists = $db->exists('users', ['email' => 'ali@test.com']); // bool

// افزایش مقدار
$db->increment('posts', 'view_count', ['id' => 5]);       // +1
$db->increment('posts', 'view_count', ['id' => 5], 5);    // +5

// کاهش مقدار
$db->decrement('products', 'stock', ['id' => 3]);          // -1
$db->decrement('products', 'stock', ['id' => 3], 2);       // -2

// اطلاعات دیتابیس
$version = $db->version();                // نسخه MySQL
$tables  = $db->tables();                 // لیست جداول
$columns = $db->columns('users');         // ستون‌های جدول
$exists  = $db->tableExists('users');     // جدول وجود دارد؟
$lastId  = $db->lastInsertId();           // آخرین ID درج شده

// Prefix جدول
$fullName = $db->table('users');          // prefix + users
$prefix   = $db->getPrefix();            // فقط prefix

// دسترسی مستقیم PDO
$pdo = $db->getPdo();

// لاگ کوئری‌ها
$log   = \Components\Db\DB::getQueryLog();       // آرایه همه کوئری‌ها
$count = \Components\Db\DB::getQueryCount();      // تعداد
$time  = \Components\Db\DB::getTotalQueryTime();  // زمان کل (ms)
\Components\Db\DB::clearQueryLog();               // پاکسازی لاگ

// قطع اتصال
$db->disconnect();                        // اتصال فعلی
\Components\Db\DB::disconnectAll();       // همه اتصالات
```

---

### 2.7 تراکنش‌ها (Transactions)

```php
// روش 1: خودکار (توصیه‌شده) — rollback در صورت خطا
$result = $db->transaction(function ($db) {
    $userId = $db->insert('users', [
        'name'  => 'علی',
        'email' => 'ali@test.com',
    ]);
    
    $db->insert('wallets', [
        'user_id' => $userId,
        'balance' => 0,
    ]);
    
    $db->insert('profiles', [
        'user_id' => $userId,
        'bio'     => '',
    ]);
    
    return $userId;  // مقدار بازگشتی transaction
});
// اگر هر کدام از insert ها خطا بدهد، همه rollback می‌شوند

// روش 2: دستی
$db->beginTransaction();
try {
    $db->insert('users', [...]);
    $db->update('accounts', [...], [...]);
    $db->commit();
} catch (\Throwable $e) {
    $db->rollback();
    throw $e;
}
```

**قاعده**: تراکنش‌های تو در تو (nested) با SAVEPOINT پشتیبانی می‌شوند.

---

### 2.8 مدل (Active Record)

#### تعریف مدل

```php
<?php
namespace App\Models;

use Components\Db\Model;

class User extends Model
{
    protected string $table      = 'users';       // نام جدول (اگر خالی: نام کلاس snake_case + s)
    protected string $primaryKey = 'id';           // کلید اصلی (پیش‌فرض: id)
    protected array  $fillable   = ['name', 'email', 'password', 'role', 'is_active'];  // فیلدهای مجاز
    protected array  $hidden     = ['password'];   // فیلدهایی که در toArray/toJson نیستند
    protected array  $casts      = [               // تبدیل خودکار نوع
        'is_active' => 'bool',
        'settings'  => 'json',
        'age'       => 'int',
        'balance'   => 'float',
    ];
    protected array  $defaults   = [               // مقادیر پیش‌فرض
        'role'      => 'user',
        'is_active' => true,
    ];
    protected bool   $timestamps = true;           // مدیریت خودکار created_at/updated_at
}
```

**انواع cast پشتیبانی‌شده**: `int`/`integer`, `float`/`double`, `string`, `bool`/`boolean`, `array`/`json`

**نام‌گذاری خودکار جدول**: اگر `$table` خالی باشد:
- `User` → `users`
- `BlogPost` → `blog_posts`
- `OrderItem` → `order_items`

#### ساخت (Create)

```php
// ساخت و ذخیره در دیتابیس — خروجی: نمونه مدل
$user = User::create([
    'name'     => 'علی',
    'email'    => 'ali@test.com',
    'password' => password_hash('123456', PASSWORD_DEFAULT),
]);
// $user->id اکنون مقدار دارد
// created_at و updated_at خودکار پر می‌شوند

// ساخت دستی
$user = new User(['name' => 'علی', 'email' => 'ali@test.com']);
$user->password = password_hash('123456', PASSWORD_DEFAULT);
$user->save();  // ذخیره در دیتابیس
```

**قاعده**: `create` فقط فیلدهای `$fillable` را می‌پذیرد. اگر `$fillable` خالی باشد، همه فیلدها مجازند.

#### خواندن (Read)

```php
// با ID — خروجی: نمونه مدل یا null
$user = User::find(1);

// با ID — خروجی: نمونه مدل یا Exception
$user = User::findOrFail(1);
// اگر نباشد: RuntimeException("User#1 not found")

// همه رکوردها
$users = User::all();               // بدون مرتب‌سازی
$users = User::all('name ASC');     // با مرتب‌سازی

// شمارش
$count = User::countAll(['role' => 'admin']);

// صفحه‌بندی
$page = User::paginateAll(1, 15, ['is_active' => 1]);
// خروجی مشابه صفحه‌بندی DB، ولی items آرایه از مدل‌هاست

// کوئری بیلدر
$admins = User::where('role', 'admin')->get();
$user   = User::where('email', 'ali@test.com')->first();
$count  = User::where('is_active', 1)->count();

// زنجیره‌ای
$users = User::where('is_active', 1)
    ->where('role', 'IN', ['admin', 'editor'])
    ->orderBy('name')
    ->limit(10)
    ->get();
```

**نکته**: خروجی `where()->get()` آرایه از **object** است (نه مدل). برای دسترسی Active Record باید `find` استفاده کنید.

#### ویرایش (Update)

```php
$user = User::find(1);

// روش 1: تغییر مستقیم + save
$user->name = 'نام جدید';
$user->email = 'new@test.com';
$user->save();  // فقط فیلدهای تغییر یافته آپدیت می‌شوند

// روش 2: update با آرایه
$user->update(['name' => 'نام جدید', 'role' => 'editor']);

// updated_at خودکار پر می‌شود
```

#### حذف (Delete)

```php
// از طریق نمونه
$user = User::find(1);
$user->destroy();  // bool

// از طریق ID مستقیم
User::deleteById(5);  // bool
```

#### ابزارهای مدل

```php
$user = User::find(1);

// تبدیل به آرایه (بدون فیلدهای hidden)
$array = $user->toArray();

// تبدیل به JSON
$json = $user->toJson();

// دسترسی به همه attribute ها
$attrs = $user->getAttributes();

// فیلدهای تغییر یافته
$dirty = $user->getDirty();
$isDirty = $user->isDirty();

// بازخوانی از دیتابیس
$user->refresh();

// کپی (بدون id و timestamps)
$newUser = $user->replicate();
$newUser->email = 'copy@test.com';
$newUser->save();
```

---

### 2.9 مایگریشن (Migration)

#### ساخت فایل مایگریشن

```php
// با نام create_xxx_table جدول خودکار تشخیص داده می‌شود
\Components\Db\Migration::create('create_products_table');
// خروجی: فایل migrations/2024_06_15_143022_create_products_table.php

// بدون الگوی create
\Components\Db\Migration::create('add_phone_to_users');
```

#### ساختار فایل مایگریشن

```php
<?php
return [
    'up' => function (\Components\Db\DB $db) {
        $db->execute("
            CREATE TABLE IF NOT EXISTS `products` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(255) NOT NULL,
                `price` DECIMAL(10,2) NOT NULL DEFAULT 0,
                `category_id` INT UNSIGNED NULL,
                `is_active` TINYINT(1) DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_category` (`category_id`),
                INDEX `idx_active` (`is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    },
    'down' => function (\Components\Db\DB $db) {
        $db->execute("DROP TABLE IF EXISTS `products`");
    },
];
```

#### اجرای مایگریشن‌ها

```php
$migration = new \Components\Db\Migration();

// اجرای مایگریشن‌های جدید
$result = $migration->run();
// ['message' => '3 مایگریشن اجرا شد.', 'count' => 3, 'migrations' => [...]]

// برگرداندن آخرین batch
$result = $migration->rollback();

// برگرداندن همه
$result = $migration->reset();

// برگرداندن همه + اجرای مجدد
$result = $migration->refresh();

// وضعیت
$status = $migration->status();
// [['migration' => '2024_...', 'status' => 'ran'], ['migration' => '...', 'status' => 'pending']]
```

---

## 3. کامپوننت Upload

### 3.1 مقداردهی اولیه

```php
require_once 'components/upload/init.php';

$config   = require 'components/upload/config.php';
$uploader = new \Components\Upload\FileUploader($config);

// با اتصال دیتابیس سفارشی
$uploader = new \Components\Upload\FileUploader($config, 'logs');
```

### 3.2 فایل تنظیمات آپلود

```php
return [
    'upload' => [
        'base_path'          => dirname(dirname(__DIR__)) . '/applicationuploadfolder',
        'base_url'           => '/project/applicationuploadfolder',
        'max_file_size'      => 50 * 1024 * 1024,   // 50MB
        'max_files'          => 20,
        'organize_by_date'   => true,    // ذخیره در پوشه Y/m
        'generate_thumbnail' => true,    // ساخت بندانگشتی خودکار
        'thumbnail_width'    => 300,
        'thumbnail_height'   => 300,
        'thumbnail_quality'  => 85,
    ],
    'allowed_types' => [
        'image'    => [
            'extensions' => ['jpg','jpeg','png','gif','webp','bmp','svg'],
            'mimes'      => ['image/jpeg','image/png','image/gif','image/webp','image/bmp','image/svg+xml'],
            'max_size'   => 10*1024*1024,   // 10MB
        ],
        'video'    => [
            'extensions' => ['mp4','avi','mkv','mov','wmv','flv','webm'],
            'mimes'      => ['video/mp4','video/avi','video/x-matroska','video/quicktime'],
            'max_size'   => 200*1024*1024,  // 200MB
        ],
        'audio'    => [
            'extensions' => ['mp3','wav','ogg','flac','aac'],
            'mimes'      => ['audio/mpeg','audio/wav','audio/ogg','audio/flac'],
            'max_size'   => 50*1024*1024,
        ],
        'document' => [
            'extensions' => ['pdf','doc','docx','xls','xlsx','ppt','pptx','txt','csv','rtf'],
            'mimes'      => ['application/pdf','application/msword','text/plain','text/csv'],
            'max_size'   => 25*1024*1024,
        ],
        'archive'  => [
            'extensions' => ['zip','rar','7z','tar','gz'],
            'mimes'      => ['application/zip','application/x-rar-compressed','application/gzip'],
            'max_size'   => 100*1024*1024,
        ],
    ],
    'security' => [
        'verify_mime'          => true,
        'rename_files'         => true,
        'dangerous_extensions' => ['php','phtml','php3','php4','php5','phps','cgi','pl','asp','aspx','jsp','sh','bash','exe','bat','cmd'],
        'csrf_enabled'         => true,
    ],
    'messages' => [
        'upload_success'        => 'فایل با موفقیت آپلود شد.',
        'upload_multi_success'  => ':count فایل با موفقیت آپلود شد.',
        'upload_failed'         => 'خطا در آپلود فایل.',
        'file_too_large'        => 'حجم فایل بیش از حد مجاز (حداکثر: :max).',
        'file_type_not_allowed' => 'فرمت مجاز نیست.',
        'max_files_exceeded'    => 'حداکثر :max فایل مجاز است.',
        'no_file_selected'      => 'فایلی انتخاب نشده.',
        'file_not_found'        => 'فایل یافت نشد.',
        'delete_success'        => 'فایل حذف شد.',
        'invalid_request'       => 'درخواست نامعتبر.',
    ],
];
```

---

### 3.3 آپلود فایل (PHP Server-Side)

#### آپلود ساده

```php
// یک فایل
$result = $uploader->upload($_FILES['myfile']);

if ($result['success']) {
    $file = $result['data'];
    echo $file['id'];              // شناسه دیتابیس
    echo $file['file_url'];        // آدرس URL فایل
    echo $file['stored_name'];     // نام ذخیره‌شده (تغییر نام شده)
    echo $file['original_name'];   // نام اصلی فایل
    echo $file['file_type'];       // image, video, document, audio, archive, other
    echo $file['file_extension'];  // jpg, pdf, ...
    echo $file['mime_type'];       // image/jpeg, ...
    echo $file['file_size'];       // حجم بایت
    echo $file['file_path'];       // مسیر فیزیکی روی سرور
    echo $file['width'];           // عرض (فقط تصاویر)
    echo $file['height'];          // ارتفاع (فقط تصاویر)
    echo $file['thumbnail_path'];  // مسیر بندانگشتی (فقط تصاویر)
    echo $file['thumbnail_url'];   // URL بندانگشتی
    echo $file['folder'];          // پوشه ذخیره
} else {
    echo $result['message'];  // پیام خطا
}
```

#### آپلود چندتایی

```php
// <input type="file" name="myfiles[]" multiple>
$result = $uploader->upload($_FILES['myfiles']);

// $result['success']   — bool (حداقل یکی موفق بوده؟)
// $result['uploaded']  — آرایه فایل‌های موفق
// $result['results']   — آرایه نتایج تک‌تک فایل‌ها
// $result['errors']    — آرایه خطاها

foreach ($result['uploaded'] as $file) {
    echo $file['file_url'] . "\n";
}
```

#### آپلود با تنظیمات سفارشی

```php
$result = $uploader->upload($_FILES['photo'], 'avatars', [
    'allowed_types'      => ['image'],              // فقط تصاویر
    'allowed_extensions' => ['jpg', 'png', 'webp'], // فقط این پسوندها
    'max_size'           => 2 * 1024 * 1024,        // حداکثر 2MB
    'max_files'          => 5,                       // حداکثر 5 فایل
    'user_id'            => 12,                      // شناسه کاربر
]);
```

**پارامتر دوم** (`'avatars'`): نام پوشه. فایل ذخیره می‌شود در:
`applicationuploadfolder/2026/02/avatars/file_xxx.jpg`

---

### 3.4 آپلود تکه‌ای (Chunk Upload)

برای فایل‌های بزرگ:

```php
$result = $uploader->handleChunk(
    $uploadId,     // string — شناسه یکتا آپلود
    $chunkIndex,   // int — شماره تکه (از 0)
    $totalChunks,  // int — تعداد کل تکه‌ها
    $fileName,     // string — نام فایل اصلی
    $totalSize,    // int — حجم کل فایل (بایت)
    $tmpPath,      // string — مسیر موقت تکه آپلود شده
    'documents',   // string|null — پوشه (اختیاری)
    ['user_id' => 5]  // array — گزینه‌ها (اختیاری)
);

if ($result['completed']) {
    // آپلود کامل شد
    echo $result['data']['file_url'];
} else {
    // هنوز تکه‌ها باقی مانده
    echo $result['progress'] . '%';
}
```

#### پاکسازی تکه‌های ناقص

```php
// پاکسازی یک آپلود خاص
$uploader->cleanChunks($uploadId);

// پاکسازی همه تکه‌های قدیمی (مناسب برای cron)
$cleaned = $uploader->cleanStaleChunks(86400);  // قدیمی‌تر از 24 ساعت
```

---

### 3.5 مدیریت فایل‌ها (CRUD)

#### لیست فایل‌ها

```php
$result = $uploader->getFiles([
    'type'      => 'image',         // فیلتر نوع: image, video, audio, document, archive
    'folder'    => 'avatars',       // فیلتر پوشه
    'user_id'   => 12,              // فیلتر کاربر
    'extension' => 'pdf',           // فیلتر پسوند
    'search'    => 'عکس پروفایل',  // جستجو در نام، عنوان، توضیحات
    'page'      => 1,               // شماره صفحه
    'per_page'  => 24,              // تعداد هر صفحه (حداکثر 100)
    'order_by'  => 'created_at',    // مرتب‌سازی: created_at, file_size, original_name
    'order_dir' => 'DESC',          // جهت: DESC, ASC
]);

// خروجی:
$result['files'];     // آرایه فایل‌ها (objects)
$result['total'];     // تعداد کل
$result['page'];      // صفحه فعلی
$result['per_page'];  // تعداد هر صفحه
$result['pages'];     // تعداد کل صفحات

foreach ($result['files'] as $file) {
    echo $file->id;
    echo $file->original_name;
    echo $file->file_url;
    echo $file->file_size;
    echo $file->file_type;
    echo $file->created_at;
}
```

#### دریافت یک فایل

```php
$file = $uploader->getFile(15);  // object یا null
if ($file) {
    echo $file->file_url;
}
```

#### ویرایش اطلاعات فایل

```php
$result = $uploader->updateFile(15, [
    'title'       => 'عکس پروفایل',
    'alt_text'    => 'عکس کاربر علی',
    'description' => 'عکس پروفایل اصلی',
    'folder'      => 'profiles',
    'is_public'   => 1,
    'sort_order'  => 5,
]);
```

#### حذف فایل

```php
$result = $uploader->delete(15);
// فایل فیزیکی + بندانگشتی + رکورد دیتابیس همه حذف می‌شوند
```

---

### 3.6 CSRF

```php
// تولید توکن (در session ذخیره می‌شود)
$token = \Components\Upload\FileUploader::generateCsrfToken();

// بررسی توکن
$valid = \Components\Upload\FileUploader::validateCsrfToken($token);

// بازتولید توکن
$newToken = \Components\Upload\FileUploader::regenerateCsrfToken();
```

```html
<!-- در فرم HTML -->
<input type="hidden" name="csrf_token" 
       value="<?= \Components\Upload\FileUploader::generateCsrfToken() ?>">
```

---

### 3.7 جدول دیتابیس `media_files`

ستون‌ها و نوع آن‌ها:

| ستون | نوع | توضیح |
|------|-----|-------|
| `id` | INT UNSIGNED AUTO_INCREMENT | شناسه |
| `original_name` | VARCHAR(500) | نام اصلی فایل |
| `stored_name` | VARCHAR(500) | نام ذخیره‌شده (تغییر نام شده) |
| `file_path` | VARCHAR(1000) | مسیر فیزیکی روی سرور |
| `file_url` | VARCHAR(1000) | آدرس URL قابل دسترس |
| `mime_type` | VARCHAR(100) | نوع MIME |
| `file_size` | BIGINT UNSIGNED | حجم به بایت |
| `file_extension` | VARCHAR(20) | پسوند فایل |
| `file_type` | VARCHAR(20) | نوع: image, video, audio, document, archive, other |
| `width` | INT UNSIGNED NULL | عرض تصویر (فقط تصاویر) |
| `height` | INT UNSIGNED NULL | ارتفاع تصویر (فقط تصاویر) |
| `thumbnail_path` | VARCHAR(1000) NULL | مسیر بندانگشتی |
| `thumbnail_url` | VARCHAR(1000) NULL | URL بندانگشتی |
| `folder` | VARCHAR(255) | پوشه (پیش‌فرض: general) |
| `user_id` | INT UNSIGNED NULL | شناسه کاربر |
| `alt_text` | VARCHAR(500) NULL | متن جایگزین |
| `title` | VARCHAR(500) NULL | عنوان |
| `description` | TEXT NULL | توضیحات |
| `is_public` | TINYINT(1) | عمومی/خصوصی (پیش‌فرض: 1) |
| `sort_order` | INT | ترتیب نمایش (پیش‌فرض: 0) |
| `download_count` | INT UNSIGNED | تعداد دانلود (پیش‌فرض: 0) |
| `created_at` | TIMESTAMP | تاریخ ایجاد |
| `updated_at` | TIMESTAMP | تاریخ ویرایش |

---

### 3.8 AJAX Endpoints

فایل `ajax_handler.php` این endpoint ها را ارائه می‌دهد:

| Method | Action | پارامترها | توضیح |
|--------|--------|-----------|-------|
| GET | `?action=csrf_token` | — | دریافت توکن CSRF |
| POST | `?action=upload` | files, folder?, user_id?, csrf_token | آپلود فایل |
| POST | `?action=chunk_upload` | chunk, upload_id, chunk_index, total_chunks, file_name, total_size, folder?, csrf_token | آپلود تکه‌ای |
| POST | `?action=cancel_chunk` | upload_id, csrf_token | لغو آپلود تکه‌ای |
| POST | `?action=delete` | file_id, csrf_token | حذف فایل |
| POST | `?action=update` | file_id, title?, alt_text?, description?, csrf_token | ویرایش اطلاعات |
| GET | `?action=list` | type?, folder?, search?, user_id?, page?, per_page?, order_by?, order_dir? | لیست فایل‌ها |
| GET | `?action=get&file_id=5` | file_id | جزئیات فایل |

**خروجی همه endpoint ها**: JSON

```json
{
    "success": true,
    "message": "پیام",
    "data": { ... }
}
```

---

### 3.9 استفاده با JavaScript (کلاینت)

#### بارگذاری فایل‌های مورد نیاز

```html
<!-- آیکون‌ها -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<!-- CSS کامپوننت -->
<link rel="stylesheet" href="components/upload/assets/css/file-uploader.css">

<!-- JS کامپوننت -->
<script src="components/upload/assets/js/file-uploader.js"></script>
```

#### آپلودر ساده

```html
<div id="uploader"></div>

<script>
const uploader = new FileUploaderJS('#uploader', {
    ajaxUrl: 'components/upload/ajax_handler.php',
    multiple: true,
    maxFiles: 20,
    maxFileSize: 50 * 1024 * 1024,  // 50MB
    autoUpload: false,               // آپلود خودکار بعد انتخاب
    dragDrop: true,
    showPreview: true,
    chunkUpload: true,
    chunkSize: 2 * 1024 * 1024,     // 2MB هر تکه
    chunkThreshold: 5 * 1024 * 1024, // فایل‌های بالای 5MB تکه‌ای
    csrfEnabled: true,
    enableCrop: true,                 // قابلیت برش تصویر

    // فیلتر نوع فایل
    allowedTypes: ['image', 'document'],     // یا خالی = همه
    allowedExtensions: ['jpg', 'png', 'pdf'], // یا خالی = همه

    // ذخیره‌سازی
    folder: 'photos',
    userId: 12,

    // رویدادها
    onSelect: function(file) {
        console.log('انتخاب شد:', file.name);
    },
    onBeforeUpload: function(files) {
        // return false برای لغو آپلود
        return true;
    },
    onProgress: function(file, percent) {
        console.log(file.name, percent + '%');
    },
    onUploadSuccess: function(file, response) {
        console.log('آپلود شد:', response.data.file_url);
    },
    onUploadError: function(file, error) {
        console.log('خطا:', error.message);
    },
    onUploadComplete: function(files) {
        console.log('همه تمام شد');
    },
    onFileRemove: function(fileId) {
        console.log('حذف شد:', fileId);
    },
    onCrop: function(file, blob) {
        console.log('برش شد:', file.name, blob.size);
    },
});
</script>
```

#### گالری رسانه

```html
<div id="gallery"></div>

<script>
const gallery = new FileUploaderJS('#gallery', {
    ajaxUrl: 'components/upload/ajax_handler.php',
    showGallery: true,
    showPreview: false,
    dragDrop: false,
    csrfEnabled: true,

    onGallerySelect: function(file, selected) {
        console.log('فایل:', file.id, 'انتخاب:', selected);
    },
});
</script>
```

#### تنظیمات کامل JavaScript

| تنظیم | نوع | پیش‌فرض | توضیح |
|-------|-----|---------|-------|
| `ajaxUrl` | string | `'components/upload/ajax_handler.php'` | آدرس پردازشگر |
| `multiple` | bool | `true` | آپلود چند فایل |
| `maxFiles` | int | `20` | حداکثر تعداد |
| `maxFileSize` | int | `50*1024*1024` | حداکثر حجم (بایت) |
| `autoUpload` | bool | `false` | آپلود خودکار بعد انتخاب |
| `dragDrop` | bool | `true` | کشیدن و رها کردن |
| `showPreview` | bool | `true` | نمایش پیش‌نمایش |
| `showGallery` | bool | `false` | نمایش گالری رسانه |
| `editable` | bool | `true` | قابلیت ویرایش |
| `chunkUpload` | bool | `true` | آپلود تکه‌ای |
| `chunkSize` | int | `2*1024*1024` | اندازه هر تکه |
| `chunkThreshold` | int | `5*1024*1024` | آستانه تکه‌ای شدن |
| `csrfEnabled` | bool | `true` | محافظت CSRF |
| `csrfToken` | string|null | `null` | توکن از پیش تعیین شده |
| `enableCrop` | bool | `true` | قابلیت برش تصویر |
| `cropAspectRatio` | float|null | `null` | نسبت ابعاد (null=آزاد, 1=مربع, 16/9=عریض) |
| `maxRetries` | int | `3` | تعداد تلاش مجدد |
| `retryDelay` | int | `2000` | تأخیر تلاش مجدد (ms) |
| `folder` | string|null | `null` | پوشه ذخیره |
| `userId` | int|null | `null` | شناسه کاربر |
| `allowedTypes` | array | `[]` | انواع مجاز |
| `allowedExtensions` | array | `[]` | پسوندهای مجاز |

#### متدهای عمومی JavaScript

```javascript
uploader.getFiles();          // همه فایل‌ها
uploader.getUploadedFiles();  // فقط موفق‌ها
uploader.getPendingFiles();   // فقط در انتظار
uploader.getServerData();     // اطلاعات سرور (آرایه data ها)
uploader.isUploading();       // در حال آپلود؟ (bool)
uploader.cancelAll();         // لغو همه آپلودهای جاری
uploader.clearAll();          // پاکسازی همه فایل‌ها از لیست
uploader.reset();             // ریست کامل
uploader.destroy();           // نابودسازی instance
uploader.refreshGallery();    // بازخوانی گالری
uploader.setOption('folder', 'newFolder');  // تغییر تنظیم
```

---

## 4. ترکیب دو کامپوننت — الگوهای عملی

### 4.1 دسترسی مستقیم به جدول media_files با DB

```php
$db = \Components\Db\DB::connection();

// آخرین 12 تصویر
$images = $db->from('media_files')
    ->where('file_type', 'image')
    ->latest()
    ->limit(12)
    ->get();

// حجم کل فایل‌های یک کاربر
$totalSize = $db->from('media_files')
    ->where('user_id', 5)
    ->sum('file_size');

// تعداد فایل‌ها بر اساس نوع
$stats = $db->query("
    SELECT file_type, COUNT(*) as count, SUM(file_size) as total_size
    FROM media_files 
    GROUP BY file_type
");

// جستجوی پیشرفته
$files = $db->from('media_files')
    ->where('file_type', 'IN', ['image', 'video'])
    ->where('file_size', '>', 1024 * 1024)  // بیشتر از 1MB
    ->where('created_at', '>=', '2024-01-01')
    ->whereNotNull('user_id')
    ->orderBy('file_size', 'DESC')
    ->paginate(1, 20);
```

### 4.2 ساخت مدل برای media_files

```php
<?php
namespace App\Models;

use Components\Db\Model;

class MediaFile extends Model
{
    protected string $table    = 'media_files';
    protected array  $fillable = [
        'original_name', 'stored_name', 'file_path', 'file_url',
        'mime_type', 'file_size', 'file_extension', 'file_type',
        'width', 'height', 'thumbnail_path', 'thumbnail_url',
        'folder', 'user_id', 'alt_text', 'title', 'description',
        'is_public', 'sort_order',
    ];
    protected array $casts = [
        'file_size'      => 'int',
        'width'          => 'int',
        'height'         => 'int',
        'is_public'      => 'bool',
        'sort_order'     => 'int',
        'download_count' => 'int',
    ];

    public function isImage(): bool { return $this->file_type === 'image'; }
    public function sizeFormatted(): string {
        $u = ['بایت','KB','MB','GB'];
        $b = max($this->file_size, 0);
        $p = floor(($b ? log($b) : 0) / log(1024));
        return round($b / (1 << (10 * $p)), 1) . ' ' . $u[min($p, 3)];
    }
}
```

### 4.3 نمونه: سیستم پروفایل کاربر با آواتار

```php
// مایگریشن
return [
    'up' => function (\Components\Db\DB $db) {
        $db->execute("
            CREATE TABLE IF NOT EXISTS `users` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(255) NOT NULL,
                `email` VARCHAR(255) UNIQUE NOT NULL,
                `password` VARCHAR(255) NOT NULL,
                `avatar_id` INT UNSIGNED NULL,
                `role` ENUM('admin','user') DEFAULT 'user',
                `is_active` TINYINT(1) DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (`avatar_id`) REFERENCES `media_files`(`id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    },
    'down' => function (\Components\Db\DB $db) {
        $db->execute("DROP TABLE IF EXISTS `users`");
    },
];
```

```php
// آپلود آواتار + ذخیره در پروفایل
require_once 'components/upload/init.php';
$config   = require 'components/upload/config.php';
$uploader = new \Components\Upload\FileUploader($config);
$db       = \Components\Db\DB::connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['avatar'])) {
    $result = $uploader->upload($_FILES['avatar'], 'avatars', [
        'allowed_types' => ['image'],
        'max_size'      => 2 * 1024 * 1024,
        'user_id'       => $userId,
    ]);
    
    if ($result['success']) {
        // حذف آواتار قبلی
        $user = $db->find('users', $userId);
        if ($user->avatar_id) {
            $uploader->delete($user->avatar_id);
        }
        
        // آپدیت کاربر
        $db->update('users', ['avatar_id' => $result['data']['id']], ['id' => $userId]);
    }
}
```

### 4.4 نمونه: بلاگ با تصویر شاخص

```php
// ذخیره پست با تصویر
$db->transaction(function ($db) use ($uploader) {
    // 1. آپلود تصویر
    $imgResult = $uploader->upload($_FILES['featured_image'], 'blog');
    $imageId = $imgResult['success'] ? $imgResult['data']['id'] : null;
    
    // 2. ذخیره پست
    $postId = $db->insert('posts', [
        'title'      => $_POST['title'],
        'content'    => $_POST['content'],
        'image_id'   => $imageId,
        'author_id'  => $currentUserId,
        'status'     => 'draft',
    ]);
    
    // 3. ذخیره تگ‌ها
    foreach ($_POST['tags'] as $tagId) {
        $db->insert('post_tags', ['post_id' => $postId, 'tag_id' => $tagId]);
    }
    
    return $postId;
});
```

### 4.5 نمونه: API ساده برای آپلود با بررسی لاگین

```php
<?php
session_start();
require_once 'components/upload/init.php';

header('Content-Type: application/json; charset=utf-8');

// بررسی لاگین
if (empty($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'لطفاً وارد شوید.']);
    exit;
}

$config   = require 'components/upload/config.php';
$uploader = new \Components\Upload\FileUploader($config);

// بررسی CSRF
$token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!$uploader::validateCsrfToken($token)) {
    echo json_encode(['success' => false, 'message' => 'توکن نامعتبر.']);
    exit;
}

$result = $uploader->upload($_FILES['file'] ?? [], 'user_files', [
    'user_id' => $_SESSION['user_id'],
]);

echo json_encode($result, JSON_UNESCAPED_UNICODE);
```

---

## 5. قوانین و محدودیت‌ها

### قوانین کلی

1. **همیشه اول `init.php` را لود کنید** — قبل از هر استفاده‌ای.
2. **هرگز SQL Injection نکنید** — همیشه از placeholder (`?`) یا متدهای DB استفاده کنید.
3. **CSRF را غیرفعال نکنید** — در production حتماً فعال باشد.
4. **فایل‌های `install.php` را بعد نصب حذف کنید.**
5. **`applicationuploadfolder` باید دسترسی نوشتن داشته باشد** (`chmod 755`).

### محدودیت‌های DB

- `buildWhere` فقط `AND` پشتیبانی می‌کند. برای `OR` از Query Builder یا raw query استفاده کنید.
- `findAll`، `find`، `findBy` فقط با یک جدول کار می‌کنند. برای JOIN از Query Builder استفاده کنید.
- مدل `where()` خروجی object ساده می‌دهد نه نمونه مدل (Active Record).
- Fetch mode پیش‌فرض `FETCH_OBJ` است — خروجی‌ها object هستند نه array.

### محدودیت‌های Upload

- پسوندهای خطرناک (php, exe, ...) همیشه مسدود هستند حتی اگر allowed_types تنظیم نشود.
- بندانگشتی فقط برای تصاویر raster (jpg, png, gif, webp, bmp) ساخته می‌شود نه SVG.
- آپلود تکه‌ای نیاز به فضای موقت در `.chunks/` دارد.
- `file_url` نسبی است — مسیر کامل URL بستگی به تنظیمات `base_url` دارد.

### نکات امنیتی

- MIME type فایل‌ها با `finfo` بررسی می‌شود (قابل تنظیم در config).
- فایل‌ها تغییر نام می‌گیرند (`rename_files: true`) — نام اصلی در دیتابیس ذخیره می‌شود.
- هرگز مسیر `file_path` را به کاربر نشان ندهید — فقط `file_url` را استفاده کنید.
- برای فایل‌های خصوصی (`is_public: 0`) یک middleware دسترسی بسازید.

---

## 6. نمونه پروژه‌های کامل

### 6.1 اپلیکیشن مدیریت فایل (File Manager)

ساختار صفحه اصلی (`index.php`):

```php
<?php
require_once __DIR__ . '/components/upload/init.php';

$config   = require __DIR__ . '/components/upload/config.php';
$uploader = new \Components\Upload\FileUploader($config);
$db       = \Components\Db\DB::connection();

// آمار داشبورد
$totalFiles  = (int) $db->queryValue("SELECT COUNT(*) FROM media_files");
$totalSize   = (int) $db->queryValue("SELECT COALESCE(SUM(file_size),0) FROM media_files");
$totalImages = (int) $db->queryValue("SELECT COUNT(*) FROM media_files WHERE file_type='image'");
$totalDocs   = (int) $db->queryValue("SELECT COUNT(*) FROM media_files WHERE file_type='document'");
$totalVideos = (int) $db->queryValue("SELECT COUNT(*) FROM media_files WHERE file_type='video'");
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="components/upload/assets/css/file-uploader.css">
</head>
<body>
    <!-- آپلودر -->
    <div id="fileUploader"></div>
    
    <!-- گالری -->
    <div id="galleryManager"></div>
    
    <script src="components/upload/assets/js/file-uploader.js"></script>
    <script>
    // آپلودر
    const uploader = new FileUploaderJS('#fileUploader', {
        ajaxUrl: 'components/upload/ajax_handler.php',
        multiple: true,
        csrfEnabled: true,
        enableCrop: true,
        chunkUpload: true,
        onUploadComplete: () => gallery.refreshGallery(),
    });
    
    // گالری
    const gallery = new FileUploaderJS('#galleryManager', {
        ajaxUrl: 'components/upload/ajax_handler.php',
        showGallery: true,
        showPreview: false,
        dragDrop: false,
        csrfEnabled: true,
    });
    </script>
</body>
</html>
```

### 6.2 الگوی فرم آپلود ساده بدون JS Component

```php
<?php
require_once 'components/upload/init.php';
$config   = require 'components/upload/config.php';
$uploader = new \Components\Upload\FileUploader($config);
$message  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!$uploader::validateCsrfToken($token)) {
        $message = 'توکن نامعتبر.';
    } elseif (!empty($_FILES['myfile'])) {
        $result = $uploader->upload($_FILES['myfile'], 'documents');
        $message = $result['message'];
    }
}
?>
<form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" 
           value="<?= \Components\Upload\FileUploader::generateCsrfToken() ?>">
    <input type="file" name="myfile" required>
    <button type="submit">آپلود</button>
</form>
<?php if ($message): ?>
    <p><?= htmlspecialchars($message) ?></p>
<?php endif; ?>
```

---

## خلاصه سریع (Cheat Sheet)

```php
// ═══ DB ═══
$db = \Components\Db\DB::connection();

// CRUD ساده
$id    = $db->insert('table', ['col' => 'val']);
$rows  = $db->findAll('table', ['col' => 'val']);
$one   = $db->find('table', $id);
$n     = $db->update('table', ['col' => 'new'], ['id' => $id]);
$n     = $db->delete('table', ['id' => $id]);

// Query Builder
$db->from('table')->where('col', 'val')->orderBy('id', 'DESC')->limit(10)->get();
$db->from('table')->where('col', '>', 5)->count();
$db->from('table')->where('col', 'IN', [1,2,3])->pluck('name');

// تراکنش
$db->transaction(function($db) { /* ... */ });

// مدل
$item = MyModel::find($id);
$item = MyModel::create([...]);
$item->update([...]);
$item->destroy();

// ═══ Upload ═══
$uploader = new \Components\Upload\FileUploader($config);

$result = $uploader->upload($_FILES['f'], 'folder', ['user_id' => 1]);
$files  = $uploader->getFiles(['type' => 'image', 'page' => 1]);
$file   = $uploader->getFile($id);
$uploader->delete($id);
```
