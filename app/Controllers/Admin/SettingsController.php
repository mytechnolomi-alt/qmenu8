<?php

namespace App\Controllers\Admin;

use Core\Auth;
use Core\Response;
use Components\Db\DB;

class SettingsController
{
    // ══════════════════════════════════════
    //  حساسیت‌زاها
    // ══════════════════════════════════════

    public function allergens(): void
    {
        $db = DB::connection();
        $allergens = $db->findAll('allergens', [], 'name ASC');

        Response::render('admin.settings.allergens', [
            'pageTitle'  => 'مدیریت حساسیت‌زاها',
            'allergens'  => $allergens,
        ]);
    }

    public function storeAllergen(): void
    {
        if (!verify_csrf()) { flash('توکن نامعتبر', 'danger'); back(); }

        $name = trim(clean($_POST['name'] ?? ''));
        $icon = trim(clean($_POST['icon'] ?? ''));

        if ($name === '') { flash('نام الزامی است', 'danger'); back(); }

        DB::connection()->insert('allergens', [
            'name' => $name,
            'icon' => $icon ?: null,
        ]);

        flash('حساسیت‌زا اضافه شد', 'success');
        redirect(url('admin/settings/allergens'));
    }

    public function updateAllergen(string $id): void
    {
        if (!verify_csrf()) { flash('توکن نامعتبر', 'danger'); back(); }

        $name = trim(clean($_POST['name'] ?? ''));
        $icon = trim(clean($_POST['icon'] ?? ''));

        if ($name === '') { flash('نام الزامی است', 'danger'); back(); }

        DB::connection()->update('allergens', [
            'name' => $name,
            'icon' => $icon ?: null,
        ], ['id' => (int)$id]);

        flash('حساسیت‌زا بروزرسانی شد', 'success');
        redirect(url('admin/settings/allergens'));
    }

    public function destroyAllergen(string $id): void
    {
        $db = DB::connection();

        // بررسی استفاده
        $usage = (int)$db->queryValue("SELECT COUNT(*) FROM item_allergens WHERE allergen_id = ?", [(int)$id]);
        if ($usage > 0) {
            flash("این حساسیت‌زا در {$usage} آیتم استفاده شده. اول آن‌ها را حذف کنید.", 'danger');
        } else {
            $db->delete('allergens', ['id' => (int)$id]);
            flash('حساسیت‌زا حذف شد', 'success');
        }
        redirect(url('admin/settings/allergens'));
    }

    // ══════════════════════════════════════
    //  مواد تشکیل‌دهنده
    // ══════════════════════════════════════

    public function ingredients(): void
    {
        $db = DB::connection();
        $ingredients = $db->findAll('ingredients', [], 'name ASC');

        Response::render('admin.settings.ingredients', [
            'pageTitle'   => 'مدیریت مواد تشکیل‌دهنده',
            'ingredients' => $ingredients,
        ]);
    }

    public function storeIngredient(): void
    {
        if (!verify_csrf()) { flash('توکن نامعتبر', 'danger'); back(); }

        $name = trim(clean($_POST['name'] ?? ''));
        $icon = trim(clean($_POST['icon'] ?? ''));

        if ($name === '') { flash('نام الزامی است', 'danger'); back(); }

        DB::connection()->insert('ingredients', [
            'name' => $name,
            'icon' => $icon ?: null,
        ]);

        flash('ماده تشکیل‌دهنده اضافه شد', 'success');
        redirect(url('admin/settings/ingredients'));
    }

    public function updateIngredient(string $id): void
    {
        if (!verify_csrf()) { flash('توکن نامعتبر', 'danger'); back(); }

        $name = trim(clean($_POST['name'] ?? ''));
        $icon = trim(clean($_POST['icon'] ?? ''));

        if ($name === '') { flash('نام الزامی است', 'danger'); back(); }

        DB::connection()->update('ingredients', [
            'name' => $name,
            'icon' => $icon ?: null,
        ], ['id' => (int)$id]);

        flash('ماده تشکیل‌دهنده بروزرسانی شد', 'success');
        redirect(url('admin/settings/ingredients'));
    }

    public function destroyIngredient(string $id): void
    {
        $db = DB::connection();

        $usage = (int)$db->queryValue("SELECT COUNT(*) FROM item_ingredients WHERE ingredient_id = ?", [(int)$id]);
        if ($usage > 0) {
            flash("این ماده در {$usage} آیتم استفاده شده. اول آن‌ها را حذف کنید.", 'danger');
        } else {
            $db->delete('ingredients', ['id' => (int)$id]);
            flash('ماده تشکیل‌دهنده حذف شد', 'success');
        }
        redirect(url('admin/settings/ingredients'));
    }
}
