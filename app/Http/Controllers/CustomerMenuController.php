<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\SauceRecipe;
use App\Models\Table;

use App\Enums\BillDetailStatus;
use App\Enums\CacheKeys;
use App\Enums\TableActiveStatus;
use App\Enums\PayStatus;

use App\Services\MenuService;
use App\Settings\AppSettings;

use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Cache;

class CustomerMenuController extends Controller
{
    protected MenuService $menuService;
    protected AppSettings $appSettings;

    public function __construct()
    {
        $this->menuService = app(MenuService::class);
        $this->appSettings = app(AppSettings::class);
    }

    /**
     * Display the customer menu for the specified table.
     */
    public function index(string $tableId): Response
    {
        $table = Table::with([
            'bill' => function ($query) {
                $query->where('pay_status', PayStatus::UNPAID);
            },
            'bill.billDetails' => function ($query) {
                $query->where('status', '!=', BillDetailStatus::CANCELLED->value);
            },
            'bill.billDetails.dish.food',
            'bill.billDetails.dish.cookingMethod',
        ])->findOrFail($tableId);

        $menus = $this->menuService->getMenus(useCollection: false, branchId: $table->branch_id);

        $categories = Cache::remember(CacheKeys::MENU_CATEGORIES->value, 3600, function () {
            return Category::select(['id', 'name'])
                ->has('food.dishes')
                ->orderBy('order')
                ->get()
                ->map(fn($cat) => [
                    'id' => $cat->id,
                    'name' => $cat->name,
                ]);
        });

        $currentOrder = [];
        if ($table->is_active === TableActiveStatus::ACTIVE) {
            $bill = $table->bill;
            if ($bill) {
                $currentOrder = $bill->billDetails->groupBy(function ($detail) {
                    if ($detail->dish_id) {
                        return "dish_{$detail->dish_id}_{$detail->note}";
                    }
                    return "custom_{$detail->custom_dish_name}_{$detail->price}_{$detail->note}";
                })->map(function ($details) use ($table) {
                    $detail = $details->first();

                    if ($detail->dish_id && $detail->dish) {
                        return [
                            'table' => $table->table_number,
                            'foodId' => $detail->dish->food_id,
                            'dishId' => $detail->dish_id,
                            'custom_dish_name' => null,
                            'name' => $detail->dish->food->name,
                            'quantity' => $details->sum('quantity'),
                            'price' => $detail->price,
                            'cookingMethod' => $detail->dish->cookingMethod?->name,
                            'cookingMethodId' => $detail->dish->cooking_method_id,
                            'note' => $detail->note,
                        ];
                    }

                    return [
                        'table' => $table->table_number,
                        'foodId' => null,
                        'dishId' => null,
                        'custom_dish_name' => $detail->custom_dish_name,
                        'name' => $detail->custom_dish_name,
                        'quantity' => $details->sum('quantity'),
                        'price' => $detail->price,
                        'cookingMethod' => null,
                        'cookingMethodId' => null,
                        'note' => $detail->note,
                    ];
                })->values();
            }
        }

        return Inertia::render('menu/index', [
            'menus' => $menus,
            'table' => $table,
            'categories' => $categories,
            'sauceRecipes' => SauceRecipe::orderBy('order')->orderBy('id')->get(['id', 'name']),
            'currentOrder' => $currentOrder,
            'announcement' => $this->resolveAnnouncement(),
        ]);
    }

    /**
     * Resolve the announcement to show (only on first visit per session).
     */
    private function resolveAnnouncement(): ?array
    {
        if (! $this->appSettings->announcement_is_active) {
            return null;
        }

        $sessionKey = 'announcement_shown';

        if (session()->has($sessionKey)) {
            return null;
        }

        session()->put($sessionKey, true);

        return [
            'title' => $this->appSettings->announcement_title,
            'content' => $this->appSettings->announcement_content,
        ];
    }
}
