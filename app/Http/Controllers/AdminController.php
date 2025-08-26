<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Product;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Slide;
use App\Models\User;
use App\Models\Transaction;
use Intervention\Image\Laravel\Facades\Image;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    public function index()
    {
        $orders = Order::orderBy('created_at', 'DESC')->get()->take(10);
        $dashboardDatas = DB::select("SELECT SUM(total) as TotalAmount,
                                    SUM(if(status = 'ordered', total,0)) as TotalOrderedAmount, 
                                    SUM(if(status = 'delivered', total,0)) as TotalDeliveredAmount, 
                                    SUM(if(status = 'canceled', total,0)) as TotalCanceledAmount,
                                    COUNT(*) as Total,
                                    SUM(if(status = 'ordered', 1,0)) as TotalOrdered, 
                                    SUM(if(status = 'delivered', 1,0)) as TotalDelivered, 
                                    SUM(if(status = 'canceled', 1,0)) as TotalCanceled FROM orders
                                    ");
        $monthtyDates = DB::select("SELECT M.id AS MonthNo, M.name AS MonthName,
                IFNULL(D.TotalAmount, 0) AS TotalAmount,
                IFNULL(D.TotalOrderedAmount, 0) AS TotalOrderedAmount,
                IFNULL(D.TotalDeliveredAmount, 0) AS TotalDeliveredAmount,
                IFNULL(D.TotalCanceledAmount, 0) AS TotalCanceledAmount
            FROM month_names M
            LEFT JOIN (
                SELECT DATE_FORMAT(created_at, '%b') AS MonthName,
                    MONTH(created_at) AS MonthNo,
                    SUM(total) AS TotalAmount,
                    SUM(IF(status = 'ordered', total, 0)) AS TotalOrderedAmount,
                    SUM(IF(status = 'delivered', total, 0)) AS TotalDeliveredAmount,
                    SUM(IF(status = 'canceled', total, 0)) AS TotalCanceledAmount
                FROM orders
                WHERE YEAR(created_at) = YEAR(NOW())
                GROUP BY YEAR(created_at), MONTH(created_at), DATE_FORMAT(created_at, '%b')
                ORDER BY MONTH(created_at)
            ) D ON D.MonthNo = M.id
            ORDER BY M.id
        ");

        $AmountM = implode(',', collect($monthtyDates)->pluck('TotalAmount')->toArray());                   
        $OrderedAmountM = implode(',', collect($monthtyDates)->pluck('TotalOrderedAmount')->toArray()); 
        $DeliveredAmountM = implode(',', collect($monthtyDates)->pluck('TotalDeliveredAmount')->toArray()); 
        $CanceledAmountM = implode(',', collect($monthtyDates)->pluck('TotalCanceledAmount')->toArray()); 

        $TotalAmount = collect($monthtyDates)->sum('TotalAmount');
        $TotalOrderedAmount = collect($monthtyDates)->sum('TotalOrderedAmount');
        $TotalDeliveredAmount = collect($monthtyDates)->sum('TotalDeliveredAmount');
        $TotalCanceledAmount = collect($monthtyDates)->sum('TotalCanceledAmount');

        return view('admin.index', compact('orders','dashboardDatas', 'AmountM', 'OrderedAmountM', 'DeliveredAmountM', 'CanceledAmountM', 'TotalAmount', 'TotalOrderedAmount', 'TotalDeliveredAmount', 'TotalCanceledAmount' ));
    }


    public function brands()
    {
        $brands = Brand::orderBy('id', 'DESC')->paginate(10);
        return view('admin.brands', compact('brands'));
    }


    public function add_brand()
    {
        return view('admin.add_brand');
    }


    public function store_brand(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'slug' => 'required|unique:brands,slug',
            'image' => 'mimes:jpeg,png,jpg|max:2048'
        ]);

        try {
            $brand = new Brand();
            $brand->name = $request->name;
            $brand->slug = Str::slug($request->name);
            
            if ($request->hasFile('image')) {
                $image = $request->file('image');
                $file_extension = $image->getClientOriginalExtension();
                $file_name = Carbon::now()->timestamp . '.' . $file_extension;
                
                $destinationPath = public_path('uploads/brands');
                if (!file_exists($destinationPath)) {
                    mkdir($destinationPath, 0777, true);
                }
                
                $image->move($destinationPath, $file_name);
                $brand->image = $file_name;
            }
            
            $brand->save();
            
            Session::flash('success', 'Brand created successfully');
            return redirect()->route('admin.brands');
            
        } catch (\Exception $e) {
            Session::flash('error', 'Error creating brand: ' . $e->getMessage());
            return redirect()->back()->withInput();
        }
    }


    public function edit_brand($id)
    {
        $brand = Brand::find($id);
        return view('admin.edit_brand', compact('brand'));
    }


    public function update_brand(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'slug' => 'required|unique:brands,slug,'.$request->id,
            'image' => 'mimes:jpeg,png,jpg|max:2048'
        ]);

        $brand = Brand::find($request->id);
        $brand->name = $request->name;
        $brand->slug = Str::slug($request->slug);
        
        if ($request->hasFile('image')) {
            if(File::exists(public_path('uploads/brands').'/'.$brand->image)) {
                File::delete(public_path('uploads/brands').'/'.$brand->image);
            }

            $image = $request->file('image');
            $file_extension = $image->getClientOriginalExtension();
            $file_name = Carbon::now()->timestamp . '.' . $file_extension;
            
            $image->move(public_path('uploads/brands'), $file_name);
            
            $brand->image = $file_name;
        }

        $brand->save();
        return redirect()->route('admin.brands')->with('status', 'Brand updated successfully');
    }


    public function GenerateBrandThumbailsImage($image, $imageName)
    {
        $destinationPath = public_path('uploads/brands');
        $img = Image::make($image->getRealPath());
        $img->fit(124, 124, function ($constraint) {
            $constraint->aspectRatio();
        })->save($destinationPath . '/' . $imageName);
    }

    public function delete_brand($id)
    {
        $brand = Brand::find($id);
        if(File::exists(public_path('uploads/brands').'/'.$brand->image))
        {
            File::delete(public_path('uploads/brands').'/'.$brand->image);
        }
        $brand->delete();
        return redirect()->route('admin.brands')->with('status', 'Brand deleted successfully');
    }

    //Categories:

    public function categories()
    {
        $categories = Category::orderBy('id', 'DESC')->paginate(10);
        return view('admin.categories', compact('categories'));
    }


    public function add_category()
    {
        return view('admin.add_category');
    }

    public function store_category(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'slug' => 'required|unique:categories,slug',
            'image' => 'mimes:jpeg,png,jpg|max:2048'
        ]);

        try {
            $category = new Category();
            $category->name = $request->name;
            $category->slug = Str::slug($request->name);
            
            if ($request->hasFile('image')) {
                $image = $request->file('image');
                $file_extension = $image->getClientOriginalExtension();
                $file_name = Carbon::now()->timestamp . '.' . $file_extension;
                
                $destinationPath = public_path('uploads/categories');
                if (!file_exists($destinationPath)) {
                    mkdir($destinationPath, 0777, true);
                }
                
                $image->move($destinationPath, $file_name);
                $category->image = $file_name;
            }
            
            $category->save();
            
            Session::flash('success', 'Category created successfully');
            return redirect()->route('admin.categories');
            
        } catch (\Exception $e) {
            Session::flash('error', 'Error creating category: ' . $e->getMessage());
            return redirect()->back()->withInput();
        }
    }

    public function edit_category($id)
    {
        $category = Category::find($id);
        return view('admin.edit_category', compact('category'));
    }

    public function update_category(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'slug' => 'required|unique:categories,slug,'.$request->id,
            'image' => 'mimes:jpeg,png,jpg|max:2048'
        ]);

        $category = Category::find($request->id);
        $category->name = $request->name;
        $category->slug = Str::slug($request->slug);
    
        if ($request->hasFile('image')) {
            if(File::exists(public_path('uploads/categories').'/'.$category->image)) {
                File::delete(public_path('uploads/categories').'/'.$category->image);
            
        }

        $image = $request->file('image');
        $file_extension = $image->getClientOriginalExtension();
        $file_name = Carbon::now()->timestamp . '.' . $file_extension;
        
        $image->move(public_path('uploads/categories'), $file_name);
        
        $category->image = $file_name;
        }

        $category->save();
        return redirect()->route('admin.categories')->with('status', 'Category updated successfully');
    }

    public function GenerateCategoryThumbailsImage($image, $imageName)
    {
        $destinationPath = public_path('uploads/categories');
        $img = Image::make($image->getRealPath());
        $img->fit(124, 124, function ($constraint) {
            $constraint->aspectRatio();
        })->save($destinationPath . '/' . $imageName);
    }


    public function delete_category($id)
    {
        $category = Category::find($id);
        if(File::exists(public_path('uploads/categories').'/'.$category->image))
        {
            File::delete(public_path('uploads/categories').'/'.$category->image);
        }
        $category->delete();
        return redirect()->route('admin.categories')->with('status', 'Category deleted successfully');
    }

    //Products:

    public function products()
    {
        $products = Product::orderBy('created_at', 'DESC')->paginate(10);
        return view('admin.products', compact('products'));
    }

    public function add_product()
    {
        $categories = Category::select('id', 'name')->orderBy('name')->get();
        $brands = Brand::select('id', 'name')->orderBy('name')->get();
        return view('admin.add_product', compact('categories', 'brands'));
    }

    public function store_product(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'slug' => 'required|unique:products,slug',
            'short_description' => 'required',
            'description' => 'required',
            'regular_price' => 'required',
            'sale_price' => 'required',
            'SKU' => 'required',
            'stock_status' => 'required',
            'featured' => 'required',
            'quantity' => 'required',
            'image' => 'required|mimes:jpeg,png,jpg|max:2048',
            'category_id' => 'required',
            'brand_id' => 'required',
        ]);

        $product = new Product();
        $product->name = $request->name;
        $product->slug = Str::slug($request->slug);
        $product->short_description = $request->short_description;
        $product->description = $request->description;
        $product->regular_price = $request->regular_price;
        $product->sale_price = $request->sale_price;
        $product->SKU = $request->SKU;
        $product->stock_status = $request->stock_status;
        $product->featured = $request->featured;
        $product->quantity = $request->quantity;
        $product->category_id = $request->category_id;
        $product->brand_id = $request->brand_id;

        
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = time().'_'.$image->getClientOriginalName();
            $destinationPath = public_path('uploads/products');
        
            
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0777, true);
            }
        
            
            $image->move($destinationPath, $imageName);
            $product->image = $imageName;
        }

        
        $galleryImages = [];
        if ($request->hasFile('images')) {
            $allowedExtensions = ['jpeg', 'jpg', 'png'];
            $counter = 1;
        
            foreach ($request->file('images') as $file) {
                $extension = strtolower($file->getClientOriginalExtension());
            
                if (in_array($extension, $allowedExtensions)) {
                    $fileName = time().'_'.$counter.'.'.$extension;
                    $destinationPath = public_path('uploads/products/gallery');
                
                    
                    if (!file_exists($destinationPath)) {
                        mkdir($destinationPath, 0777, true);
                    }
                
                    
                    $file->move($destinationPath, $fileName);
                    $galleryImages[] = $fileName;
                    $counter++;
                }
            }
        }

        $product->images = implode(',', $galleryImages);
        $product->save();

        Session::flash('success', 'Product created successfully');
        return redirect()->route('admin.products');
    }

    public function edit_product($id)
    {
        $product = Product::find($id);
        $categories = Category::select('id', 'name')->orderBy('name')->get();
        $brands = Brand::select('id', 'name')->orderBy('name')->get();
        return view('admin.edit_product', compact('product', 'categories', 'brands'));
    }

    public function update_product(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:products,id',
            'name' => 'required',
            'slug' => 'required|unique:products,slug,'.$request->id,
            'short_description' => 'required',
            'description' => 'required',
            'regular_price' => 'required',
            'sale_price' => 'required',
            'SKU' => 'required',
            'stock_status' => 'required',
            'featured' => 'required',
            'quantity' => 'required',
            'image' => 'mimes:jpeg,png,jpg|max:2048',
            'category_id' => 'required',
            'brand_id' => 'required',
        ]);

        $product = Product::find($request->id);
        $product->name = $request->name;
        $product->slug = Str::slug($request->slug);
        $product->short_description = $request->short_description;
        $product->description = $request->description;
        $product->regular_price = $request->regular_price;
        $product->sale_price = $request->sale_price;
        $product->SKU = $request->SKU;
        $product->stock_status = $request->stock_status;
        $product->featured = $request->featured;
        $product->quantity = $request->quantity;
        $product->category_id = $request->category_id;
        $product->brand_id = $request->brand_id;

        
        if ($request->hasFile('image')) {
        
            if ($product->image && file_exists(public_path('uploads/products/'.$product->image))) {
                unlink(public_path('uploads/products/'.$product->image));
            }

            $image = $request->file('image');
            $imageName = time().'_'.$image->getClientOriginalName();
            $destinationPath = public_path('uploads/products');
        
        
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0777, true);
            }
     
            $image->move($destinationPath, $imageName);
            $product->image = $imageName;
        }

    
        $galleryImages = $product->images ? explode(',', $product->images) : [];
    
        if ($request->hasFile('images')) {
            foreach ($galleryImages as $oldImage) {
                if (file_exists(public_path('uploads/products/gallery/'.$oldImage))) {
                    unlink(public_path('uploads/products/gallery/'.$oldImage));
                }
            }
        
            $galleryImages = []; 
            $allowedExtensions = ['jpeg', 'jpg', 'png'];
            $counter = 1;
        
            foreach ($request->file('images') as $file) {
                $extension = strtolower($file->getClientOriginalExtension());
            
                if (in_array($extension, $allowedExtensions)) {
                    $fileName = time().'_'.$counter.'.'.$extension;
                    $destinationPath = public_path('uploads/products/gallery');
                
                
                    if (!file_exists($destinationPath)) {
                        mkdir($destinationPath, 0777, true);
                    }
                
                
                    $file->move($destinationPath, $fileName);
                    $galleryImages[] = $fileName;
                    $counter++;
                }
            }
        }
    
    
        $product->images = implode(',', $galleryImages);
        $product->save();
    
        Session::flash('success', 'Product updated successfully');
        return redirect()->route('admin.products');
    }
    
    public function GenerateProductThumbnailsImage($image, $imageName)
    {    
        $destinationPathThumbnail = public_path('uploads/products/thumbnails');
        $destinationPath = public_path('uploads/products');
        
        // Create directories if they don't exist
        if (!file_exists($destinationPath)) {
            mkdir($destinationPath, 0777, true);
        }
        if (!file_exists($destinationPathThumbnail)) {
            mkdir($destinationPathThumbnail, 0777, true);
        }

        try {
            // Using Intervention Image
            $img = Image::make($image->getRealPath());

            // Save main product image (540x689 - product detail size)
            $img->fit(540, 689, function ($constraint) {
                $constraint->aspectRatio();
            })->save($destinationPath . '/' . $imageName, 80);

            // Create a copy for thumbnail
            $thumbnail = Image::make($image->getRealPath());
            
            // Save thumbnail (124x124 - matches category/brand thumbnail size)
            $thumbnail->fit(124, 124, function ($constraint) {
                $constraint->aspectRatio();
            })->save($destinationPathThumbnail . '/' . $imageName, 80);

        } catch (\Exception $e) {
            throw new \Exception('Error processing image: ' . $e->getMessage());
        }
    }

    public function delete_product($id)
    {
        $product = Product::find($id);
        if(File::exists(public_path('uploads/products').'/'.$product->image))
        {
            File::delete(public_path('uploads/products').'/'.$product->image);
        }
        if(File::exists(public_path('uploads/products/gallery').'/'.$product->images))
        {
            File::delete(public_path('uploads/products/gallery').'/'.$product->images);
        }
        foreach(explode(',', $product->images) as $image)
        {
            if(File::exists(public_path('uploads/products').'/'.$image))
            {
                File::delete(public_path('uploads/products').'/'.$image);
            }
            if(File::exists(public_path('uploads/products/gallery').'/'.$image))
            {
                File::delete(public_path('uploads/products/gallery').'/'.$image);
            }
        }
        $product->delete();
        return redirect()->route('admin.products')->with('status', 'Product deleted successfully');
    }

    //Coupons:

    public function coupons()
    {
        $coupons = Coupon::orderBy('expiry_date', 'DESC')->paginate(12);
        return view('admin.coupons', compact('coupons'));
    }

    public function add_coupon()
    {
        return view('admin.add_coupon');
    }

    public function store_coupon(Request $request)
    {
        $request->validate([
            'code' => 'required',
            'type' => 'required',
            'value' => 'required|numeric',
            'cart_value' => 'required|numeric',
            'expiry_date' => 'required|date',
        ]);

        $coupon = new Coupon();
        $coupon->code = $request->code;
        $coupon->type = $request->type;
        $coupon->value = $request->value;
        $coupon->cart_value = $request->cart_value;
        $coupon->expiry_date = $request->expiry_date;
        $coupon->save();

        Session::flash('success', 'Coupon created successfully !! ');
        return redirect()->route('admin.coupons');
    }

    public function edit_coupon($id)
    {
        $coupon = Coupon::find($id);
        return view('admin.edit_coupon', compact('coupon'));
    }

    public function update_coupon(Request $request)
    {
        $request->validate([
            'code' => 'required',
            'type' => 'required',
            'value' => 'required|numeric',
            'cart_value' => 'required|numeric',
            'expiry_date' => 'required|date',
        ]);
        
        $coupon = Coupon::find($request->id);
        $coupon->code = $request->code;
        $coupon->type = $request->type;
        $coupon->value = $request->value;
        $coupon->cart_value = $request->cart_value;
        $coupon->expiry_date = $request->expiry_date;
        $coupon->save();

        Session::flash('success', 'Coupon updated successfully !! ');
        return redirect()->route('admin.coupons');
    }

    public function delete_coupon($id)
    {
        $coupon = Coupon::find($id);
        $coupon->delete();
        return redirect()->route('admin.coupons')->with('status', 'Coupon deleted successfully !! ');
    }

    public function orders()
    {
        $orders = Order::orderBy('created_at', 'DESC')->paginate(10);
        return view('admin.orders', compact('orders'));
    }

    public function order_details($order_id)
    {
        $order = Order::find($order_id);
        $orderItems = OrderItem::with(['product.category', 'product.brand'])
            ->where('order_id', $order_id)
            ->orderBy('id')
            ->paginate(10);  
        $transactions = Transaction::where('order_id', $order_id)->orderBy('id')->paginate(10);
        return view('admin.order_details', compact('order', 'orderItems', 'transactions'));
    }


    public function update_order_status(Request $request)
    {
        $order = Order::find($request->order_id);
        $order->status = $request->order_status;
        if($request->order_status == 'delivered')
        {
            $order->delivered_date = Carbon::now();
        }
        elseif($request->order_status == 'canceled')
        {
            $order->canceled_date = Carbon::now();
        }
        $order->save();


        if($request->order_status == 'delivered')
        {
            $transactions = Transaction::where('order_id',$request->order_id)->first();
            $transactions->status = 'approved';
            $transactions->save();
        }

        return back()->with('success', 'Order status updated successfully.');
    }


    //slides
    public function slides()
    {
        $slides = Slide::orderBy('id' , 'DESC')->paginate(12);
        return view('admin.slides', compact('slides'));
    }


    public function add_slide()
    { 
        return view('admin.add_slide');
    }


    public function store_slide(Request $request)
    {
        $request->validate([
            'tagline' => 'required',
            'title' => 'required',
            'subtitle' => 'required',
            'link' => 'required',
            'image' => 'required|mimes:jpeg,png,jpg|max:2048',
            'status' => 'required',
        ]);

        try {
            $slide = new Slide();
            $slide->tagline = $request->tagline;
            $slide->title = $request->title;
            $slide->subtitle = $request->subtitle;
            $slide->link = $request->link;
            $slide->status = $request->status;

            if ($request->hasFile('image')) {
                $image = $request->file('image');
                $imageName = time().'_'.$image->getClientOriginalName();
                $destinationPath = public_path('uploads/slides');
            
                if (!file_exists($destinationPath)) {
                    mkdir($destinationPath, 0777, true);
                }
            
                $image->move($destinationPath, $imageName);
                $slide->image = $imageName;
            }

            $slide->save();

            Session::flash('success', 'Slide created successfully');
            return redirect()->route('admin.slides');
            
        } catch (\Exception $e) {
            Session::flash('error', 'Error creating slide: ' . $e->getMessage());
            return redirect()->back()->withInput();
        }
    }


    public function edit_slide($id)
    {
        $slide = Slide::find($id);
        return view('admin.edit_slide', compact('slide'));
    }


    public function update_slide(Request $request)
    {
        $request->validate([
            'tagline' => 'required',
            'title' => 'required',
            'subtitle' => 'required',
            'link' => 'required',
            'image' => 'mimes:jpeg,png,jpg|max:2048',
            'status' => 'required',
        ]);

        $slide = Slide::find($request->id);
        $slide->tagline = $request->tagline;
        $slide->title = $request->title;
        $slide->subtitle = $request->subtitle;
        $slide->link = $request->link;
        $slide->status = $request->status;
    
        if ($request->hasFile('image')) {
            if(File::exists(public_path('uploads/slides').'/'.$slide->image)) {
                File::delete(public_path('uploads/slides').'/'.$slide->image);
            
        }

        $image = $request->file('image');
        $file_extension = $image->getClientOriginalExtension();
        $file_name = Carbon::now()->timestamp . '.' . $file_extension;
        
        $image->move(public_path('uploads/slides'), $file_name);
        
        $slide->image = $file_name;
        }

        $slide->save();
        return redirect()->route('admin.slides')->with('status', 'Slide updated successfully !!');
    }

    public function delete_slide($id)
    {
        $slide = Slide::find($id);
        if(File::exists(public_path('uploads/slides').'/'.$slide->image))
        {
            File::delete(public_path('uploads/slides').'/'.$slide->image);
        }
        $slide->delete();
        return redirect()->route('admin.slides')->with('status', 'Slide deleted successfully !!');
    }



    public function GenerateSlideThumbnailsImage($image, $imageName)
    {    
        $destinationPathThumbnail = public_path('uploads/slides/thumbnails');
        $destinationPath = public_path('uploads/slides');
        
        if (!file_exists($destinationPath)) {
            mkdir($destinationPath, 0777, true);
        }
        if (!file_exists($destinationPathThumbnail)) {
            mkdir($destinationPathThumbnail, 0777, true);
        }

        try {
            $img = Image::make($image->getRealPath());

            $img->fit(540, 689, function ($constraint) {
                $constraint->aspectRatio();
            })->save($destinationPath . '/' . $imageName, 80);

            $thumbnail = Image::make($image->getRealPath());
            
            $thumbnail->fit(124, 124, function ($constraint) {
                $constraint->aspectRatio();
            })->save($destinationPathThumbnail . '/' . $imageName, 80);

        } catch (\Exception $e) {
            throw new \Exception('Error processing image: ' . $e->getMessage());
        }
    }
    
    //Contact:
    public function contacts()
    {
        $contacts = Contact::orderBy('created_at','DESC')->paginate(10);
        return view('admin.contacts',compact('contacts'));
    }

    public function delete_contact($id)
    {
        $contact = Contact::find($id);
        $contact->delete();
        return redirect()->route('admin.contacts')->with('success','Message Deleted Successfuly !!');
    }

    //Search :
    public function search(Request $request)
    {
        $query = $request->input('query');
        $results = Product::where('name', 'LIKE', "{$query}%")->get()->take(8);
        return response()->json($results);
    }

    public function search_products(Request $request)
    {
        $query = $request->input('query');
        $results = Product::where('name', 'LIKE', "{$query}%")->get()->take(8);
        return response()->json($results);
    }

    public function search_categories(Request $request)
    {
        $query = $request->input('query');
        $results = Category::where('name', 'LIKE', "{$query}%")->get()->take(8);
        return response()->json($results);
    }

    public function search_coupons(Request $request)
    {
        $query = $request->input('query');
        $results = Coupon::where('code', 'LIKE', "{$query}%")->get()->take(8);
        return response()->json($results);
    }

    // Admin search for brands
    public function search_brands(Request $request)
    {
        $query = $request->input('query');
        $results = Brand::where('name', 'LIKE', "{$query}%")->get()->take(8);
        return response()->json($results);
    }

    public function users()
    {
        $users = User::where('utype', 'USR')->withCount('orders')->paginate(10);
        return view('admin.users', compact('users'));
    }

    public function delete_user($id)
    {
        if (auth()->id() == $id) {
            return redirect()->back()->with('status', 'You cannot delete yourself!');
        }
        $user = User::findOrFail($id);
        $user->delete();
        return redirect()->route('admin.users')->with('status', 'User deleted successfully!');
    }

    public function search_users(Request $request)
    {
        $query = $request->input('query');
        $results = User::where('utype', 'USR')
            ->where(function($q) use ($query) {
                $q->where('name', 'LIKE', "{$query}%")
                  ->orWhere('email', 'LIKE', "{$query}%");
            })
            ->withCount('orders')
            ->take(8)
            ->get();
        return response()->json($results);
    }
}