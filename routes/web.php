<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\WishlistController;
use App\Http\Middleware\AuthAdmin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;


Auth::routes();

Route::get('/', [HomeController::class, 'index'])->name('home.index');
Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/product/{product_slug}', [ShopController::class, 'product_details'])->name('shop.product_details');
Route::get('/about', function() { return view('about'); })->name('home.about');

//Cart:
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add', [CartController::class, 'add_to_cart'])->name('cart.add_to_cart');
Route::put('/cart/increase/{rowId}', [CartController::class, 'increase_cart_quantity'])->name('cart.increase_cart_quantity');
Route::put('/cart/decrease/{rowId}', [CartController::class, 'decrease_cart_quantity'])->name('cart.decrease_cart_quantity');
Route::delete('/cart/remove/{rowId}', [CartController::class, 'remove_item'])->name('cart.remove_item');
Route::delete('/cart/clear', [CartController::class, 'clear_cart'])->name('cart.clear_cart');

//apply the coupon code:
Route::post('/cart/apply-coupon', [CartController::class, 'apply_coupon_code'])->name('cart.apply_coupon_code');
Route::delete('/cart/remove-coupon', [CartController::class, 'remove_coupon_code'])->name('cart.remove_coupon_code');


//Wishlist:
Route::post('/wishlist/add', [WishlistController::class, 'add_to_wishlist'])->name('wishlist.add_to_wishlist');
Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
Route::delete('/wishlist/remove/{rowId}', [WishlistController::class, 'remove_item'])->name('wishlist.remove_item');
Route::delete('/wishlist/clear', [WishlistController::class, 'empty_wishlist'])->name('wishlist.empty_wishlist');
Route::post('/wishlist/move-to-cart/{rowId}', [WishlistController::class, 'move_to_cart'])->name('wishlist.move_to_cart');

//Checkout:
Route::get('/checkout', [CartController::class, 'checkout'])->name('cart.checkout');
Route::post('/place_an_order',[CartController::class, 'place_an_order'])->name('cart.place_an_order');
Route::get('/order_confirmation',[CartController::class, 'order_confirmation'])->name('cart.order_confirmation');

//Contact:
Route::get('/contact_Us',[HomeController::class, 'contact'])->name('home.contact');
Route::post('/contact/store',[HomeController::class, 'store_contact'])->name('home.store_contact');

//Search
Route::get('/search',[HomeController::class, 'search'])->name('home.search');


Route::middleware(['auth'])->group(function () {
    Route::get('/account-dashboard', [UserController::class, 'index'])->name('user.index');
    Route::get('/account-orders', [UserController::class, 'orders'])->name('user.orders');
    Route::get('/account-orders-details/{order_id}', [UserController::class, 'order_details'])->name('user.order_details');
    Route::put('/account-orders/order_cancel', [UserController::class, 'order_cancel'])->name('user.order_cancel');
});

Route::middleware(['auth', AuthAdmin::class])->group(function () {
    Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
    Route::get('/admin/brands', [AdminController::class, 'brands'])->name('admin.brands');
    Route::get('/admin/brand/add', [AdminController::class, 'add_brand'])->name('admin.add_brand');
    Route::post('/admin/brand/store', [AdminController::class, 'store_brand'])->name('admin.store_brand');
    Route::get('/admin/brand/edit/{id}', [AdminController::class, 'edit_brand'])->name('admin.edit_brand');
    Route::put('/admin/brand/update', [AdminController::class, 'update_brand'])->name('admin.update_brand');
    Route::delete('/admin/brand/delete/{id}', [AdminController::class, 'delete_brand'])->name('admin.delete_brand');

    //Categories:
    Route::get('/admin/categories', [AdminController::class, 'categories'])->name('admin.categories');
    Route::get('/admin/category/add', [AdminController::class, 'add_category'])->name('admin.add_category');
    Route::post('/admin/category/store', [AdminController::class, 'store_category'])->name('admin.store_category');
    Route::get('/admin/category/edit/{id}', [AdminController::class, 'edit_category'])->name('admin.edit_category');
    Route::put('/admin/category/update', [AdminController::class, 'update_category'])->name('admin.update_category');
    Route::delete('/admin/category/delete/{id}', [AdminController::class, 'delete_category'])->name('admin.delete_category');

    //Products:
    Route::get('/admin/products', [AdminController::class, 'products'])->name('admin.products');
    Route::get('/admin/product/add', [AdminController::class, 'add_product'])->name('admin.add_product');
    Route::post('/admin/product/store', [AdminController::class, 'store_product'])->name('admin.store_product');
    Route::get('/admin/product/edit/{id}', [AdminController::class, 'edit_product'])->name('admin.edit_product');
    Route::put('/admin/product/update', [AdminController::class, 'update_product'])->name('admin.update_product');
    Route::delete('/admin/product/delete/{id}', [AdminController::class, 'delete_product'])->name('admin.delete_product');

    //Coupons:
    Route::get('/admin/coupons', [AdminController::class, 'coupons'])->name('admin.coupons');
    Route::get('/admin/coupon/add', [AdminController::class, 'add_coupon'])->name('admin.add_coupon');
    Route::post('/admin/coupon/store', [AdminController::class, 'store_coupon'])->name('admin.store_coupon');
    Route::get('/admin/coupon/edit/{id}', [AdminController::class, 'edit_coupon'])->name('admin.edit_coupon');
    Route::put('/admin/coupon/update', [AdminController::class, 'update_coupon'])->name('admin.update_coupon');
    Route::delete('/admin/coupon/delete/{id}', [AdminController::class, 'delete_coupon'])->name('admin.delete_coupon');

    //Orders:
    Route::get('/admin/orders', [AdminController::class, 'orders'])->name('admin.orders');
    Route::get('/admin/order/details/{order_id}', [AdminController::class, 'order_details'])->name('admin.order_details');
    Route::put('/admin/order/update-status', [AdminController::class, 'update_order_status'])->name('admin.update_order_status');

    //slides:
    Route::get('/admin/slides', [AdminController::class, 'slides'])->name('admin.slides');
    Route::get('/admin/slide/add', [AdminController::class, 'add_slide'])->name('admin.add_slide');
    Route::post('/admin/slide/store', [AdminController::class, 'store_slide'])->name('admin.store_slide');
    Route::get('/admin/slide/edit/{id}', [AdminController::class, 'edit_slide'])->name('admin.edit_slide');
    Route::put('/admin/slide/update', [AdminController::class, 'update_slide'])->name('admin.update_slide');
    Route::delete('/admin/slide/delete/{id}', [AdminController::class, 'delete_slide'])->name('admin.delete_slide');

    //conatct data:
    Route::get('/admin/contact', [AdminController::class, 'contacts'])->name('admin.contacts');
    Route::delete('/admin/contact/delete/{id}', [AdminController::class, 'delete_contact'])->name('admin.delete_contact');

    //Search:
    Route::get('/admin/search', [AdminController::class, 'search'])->name('admin.search');
    Route::get('/admin/search/products', [AdminController::class, 'search_products'])->name('admin.search_products');
    Route::get('/admin/search/categories', [AdminController::class, 'search_categories'])->name('admin.search_categories');
    Route::get('/admin/search/coupons', [AdminController::class, 'search_coupons'])->name('admin.search_coupons');
    Route::get('/admin/search/brands', [AdminController::class, 'search_brands'])->name('admin.search_brands');
    Route::get('/admin/search/users', [AdminController::class, 'search_users'])->name('admin.search_users');

    Route::get('/admin/users', [AdminController::class, 'users'])->name('admin.users');
    Route::delete('/admin/user/delete/{id}', [AdminController::class, 'delete_user'])->name('admin.delete_user');

});
