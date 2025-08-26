@extends('layouts.app')
@section('content')
<style>
    .pt-90 {
      padding-top: 90px !important;
    }

    .pr-6px {
      padding-right: 6px;
      text-transform: uppercase;
    }

    .my-account .page-title {
      font-size: 1.5rem;
      font-weight: 700;
      text-transform: uppercase;
      margin-bottom: 40px;
      border-bottom: 1px solid;
      padding-bottom: 13px;
    }

    .my-account .wg-box {
      display: -webkit-box;
      display: -moz-box;
      display: -ms-flexbox;
      display: -webkit-flex;
      display: flex;
      padding: 24px;
      flex-direction: column;
      gap: 24px;
      border-radius: 12px;
      background: var(--White);
      box-shadow: 0px 4px 24px 2px rgba(20, 25, 38, 0.05);
    }

    .bg-success {
      background-color: #40c710 !important;
    }

    .bg-danger {
      background-color: #f44032 !important;
    }

    .bg-warning {
      background-color: #f5d700 !important;
      color: #000;
    }

    .table-transaction>tbody>tr:nth-of-type(odd) {
      --bs-table-accent-bg: #fff !important;

    }

    .table-transaction th,
    .table-transaction td {
      padding: 0.625rem 1.5rem .25rem !important;
      color: #000 !important;
    }

    .table> :not(caption)>tr>th {
      padding: 0.625rem 1.5rem .25rem !important;
      background-color: #6a6e51 !important;
    }

    .table-bordered>:not(caption)>tr>th {
      border-width: inherit;
      line-height: 32px;
      font-size: 14px;
      border: 1px solid #e1e1e1;
      vertical-align: middle;
    }

    .table-striped .image {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 50px;
      height: 50px;
      flex-shrink: 0;
      border-radius: 10px;
      overflow: hidden;
    }

    .table-striped td:nth-child(1) {
      min-width: 250px;
      padding-bottom: 7px;
    }

    .pname {
      display: flex;
      gap: 13px;
    }

    .table-bordered> :not(caption)>tr>th,
    .table-bordered> :not(caption)>tr>td {
      border-width: 1px 1px;
      border-color: #6a6e51;
    }

    .table-bordered th,
    .table-bordered td {
        border: 1px solid #000000 !important;
    }
    .table-bordered thead th {
        border-bottom-width: 2px !important;
    }

    .back-link {
        position: relative;
        color: inherit;
        text-decoration: none;
        transition: color 0.2s;
        display: inline-block;
    }
    .back-link h5 {
        margin: 0;
        display: inline;
    }
    .back-link::after {
        content: "";
        display: block;
        width: 0;
        height: 2px;
        background: #000; /* or your preferred color */
        transition: width 0.2s;
        position: absolute;
        left: 0;
        bottom: 0;
    }
    .back-link:hover::after {
        width: 100%;
    }
    
    /* Cancel Order Button Styles */
    .cancel-order-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(220, 53, 69, 0.4) !important;
    }
    
    .cancel-order-btn:hover .btn-hover-effect {
        left: 0 !important;
    }
    
    .cancel-order-btn:active {
        transform: translateY(0);
    }
    
    .action-icon-wrapper {
        transition: all 0.3s ease;
    }
    
    .action-icon-wrapper:hover {
        transform: scale(1.05);
        box-shadow: 0 6px 12px rgba(220, 53, 69, 0.4) !important;
    }
    
    .status-indicator {
        transition: all 0.3s ease;
    }
    
    .status-indicator:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .icon-spin {
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
</style>
    <main class="pt-90" style="padding-top: 0px;">
        <div class="mb-4 pb-4"></div>
        <section class="my-account container">
            <h2 class="page-title">Orders Details</h2>
            <div class="row">
                <div class="col-lg-2">
                    @include('user.account-nav')
                </div>

                <div class="col-lg-10">
                    <div class="wg-box">
                        <div class="flex items-center justify-between gap10 flex-wrap">
                            <div class="row">
                                <div class="col-6">
                                    <h5>Ordered Details</h5>
                                </div>
                                <div class="col-6 text-right">
                                    <a class="btn btn-sm back-link" href="{{route('user.orders')}}">
                                        <h5>Back</h5>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            @if(Session::has('status'))
                                <p class="alert alert-success">{{Session::get("status")}}</p>
                            @endif
                            <table class="table table-bordered">
                                <tr>
                                    <th>Order No</th>
                                    <td>{{$order->id}}</td>
                                    <th>Mobile</th>
                                    <td>{{$order->phone}}</td>
                                    <th>Zip Code</th>
                                    <td>{{$order->zip}}</td>
                                </tr>
                                <tr>
                                    <th>Order Date</th>
                                    <td>{{$order->created_at->format('Y-m-d H:i:s')}}</td>
                                    <th>Delivered Date</th>
                                    <td>
                                        @if($order->delivered_date)
                                            @if($order->delivered_date instanceof \Carbon\Carbon)
                                                {{$order->delivered_date->format('Y-m-d H:i:s')}}
                                            @else
                                                {{\Carbon\Carbon::parse($order->delivered_date)->format('Y-m-d H:i:s')}}
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <th>Canceled Date</th>
                                    <td>
                                        @if($order->canceled_date)
                                            @if($order->canceled_date instanceof \Carbon\Carbon)
                                                {{$order->canceled_date->format('Y-m-d H:i:s')}}
                                            @else
                                                {{\Carbon\Carbon::parse($order->canceled_date)->format('Y-m-d H:i:s')}}
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Order Status</th>
                                    <td colspan="5">
                                        <span class="badge bg-{{ $order->status == 'ordered' ? 'primary' : ($order->status == 'delivered' ? 'success' : 'danger') }}">
                                            {{ucfirst($order->status)}}
                                        </span>
                                    </td>
                                    
                                </tr>
                            </table>
                        </div>
                    </div>

                <div class="wg-box">
                    <div class="flex items-center justify-between gap10 flex-wrap">
                        <div class="wg-filter flex-grow">
                            <h5>Ordered Items</h5>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th class="text-center">Price</th>
                                    <th class="text-center">Quantity</th>
                                    <th class="text-center">SKU</th>
                                    <th class="text-center">Category</th>
                                    <th class="text-center">Brand</th>
                                    <th class="text-center">Options</th>
                                    <th class="text-center">Return Status</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($orderItems as $item)
                                    <tr>
                                        <td class="pname">
                                            <div class="image">
                                                <img src="{{asset('uploads/products')}}/{{$item->product->image}}" alt="{{$item->product->name}}" class="image">
                                            </div>
                                            <div class="name">
                                                <a href="{{route('shop.product_details', ['product_slug' => $item->product->slug])}}" target="_blank"
                                                    class="body-title-2">{{$item->product->name}}</a>
                                            </div>
                                        </td>
                                        <td class="text-center">${{$item->price}}</td>
                                        <td class="text-center">{{$item->quantity}}</td>
                                        <td class="text-center">{{$item->product->SKU}}</td>
                                        <td class="text-center">{{$item->product->category->name}}</td>
                                        <td class="text-center">{{$item->product->brand->name}}</td>
                                        <td class="text-center">{{$item->options}}</td>
                                        <td class="text-center">{{$item->rstatus == 0 ? 'No' : 'Yes'}}</td>
                                        <td class="text-center">
                                            <div class="list-icon-function view-icon">
                                                <div class="item eye">
                                                    <i class="icon-eye"></i>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                <div class="divider"></div>
                <div class="flex items-center justify-between flex-wrap gap10 wgp-pagination">
                    {{$orderItems->links('pagination::bootstrap-5')}}
                </div>
            </div>

        <div class="wg-box mt-5">
            <h5>Shipping Address</h5>
            <div class="my-account__address-item col-md-6">
                <div class="my-account__address-item__detail">
                    <p>{{$order->name}}</p>
                    <p>{{$order->address}}</p>
                    <p>{{$order->locality}}</p>
                    <p>{{$order->city}}, {{$order->country}}</p>
                    <p>{{$order->landmark}}</p>
                    <p>{{$order->zip}}</p>
                    <br>
                    <p>Mobile : {{$order->phone}}</p>
                </div>
            </div>
        </div>

        <div class="wg-box mt-5">
            <h5>Transactions</h5>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <tbody>
                        <tr>
                            <th>Subtotal</th>
                            <td>${{$order->subtotal}}</td>
                            <th>Tax</th>
                            <td>${{$order->tax}}</td>
                            <th>Discount</th>
                            <td>${{$order->discount}}</td>
                        </tr>
                        <tr>
                            <th>Total</th>
                            <td>${{$order->total}}</td>
                            <th>Payment Mode</th>
                            <td>{{$transactions->first()->mode ?? 'N/A'}}</td>
                            <th>Status</th>
                            <td>
                                @if($transactions->first())
                                    @if($transactions->first()->status == 'approved')
                                        <span class="badge bg-success">Approved</span>
                                    @elseif($transactions->first()->status == 'declined')
                                        <span class="badge bg-danger">Declined</span>
                                    @elseif($transactions->first()->status == 'refunded')
                                        <span class="badge bg-secondary">Refunded</span>
                                    @else
                                        <span class="badge bg-warning">Pending</span>
                                    @endif
                                @else
                                    <span class="badge bg-warning">No Transaction</span>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="wg-box mt-5" style="background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%); border: 1px solid #e9ecef; border-radius: 12px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center mb-3">
                        <div class="action-icon-wrapper me-3" style="width: 50px; height: 50px; background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 8px rgba(220, 53, 69, 0.3);">
                            <i class="icon-alert-triangle" style="color: white; font-size: 20px;"></i>
                        </div>
                        <div>
                            <h5 class="mb-1" style="color: #2c3e50; font-weight: 600; font-size: 18px;">Order Management</h5>
                            <p class="text-muted mb-0" style="font-size: 14px; line-height: 1.4;">
                                @if($order->status == 'ordered')
                                    <i class="icon-clock me-1"></i> Order is pending. You can cancel it before processing begins.
                                @elseif($order->status == 'delivered')
                                    <i class="icon-check-circle me-1" style="color: #28a745;"></i> Order has been delivered successfully.
                                @elseif($order->status == 'canceled')
                                    <i class="icon-x-circle me-1" style="color: #dc3545;"></i> Order has been canceled.
                                @endif
                            </p>
                        </div>
                    </div>
                    
                    <div class="status-indicator" style="display: inline-flex; align-items: center; padding: 8px 16px; background: rgba(108, 117, 125, 0.1); border-radius: 20px; font-size: 13px; font-weight: 500;">
                        <span class="status-dot me-2" style="width: 8px; height: 8px; border-radius: 50%; 
                            @if($order->status == 'ordered') background-color: #ffc107; @endif
                            @if($order->status == 'delivered') background-color: #28a745; @endif
                            @if($order->status == 'canceled') background-color: #dc3545; @endif
                        "></span>
                        Current Status: <span class="text-capitalize fw-bold ms-1">{{$order->status}}</span>
                    </div>
                </div>
                
                @if($order->status=="ordered" || $order->status=="canceled")
                <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                    <form action="{{route('user.order_cancel')}}" method="post" class="d-inline">
                        @csrf
                        @method("put")
                        <input type="hidden" name="order_id" value="{{$order->id}}">
                        <button type="button" class="cancel-order-btn cancel-order" 
                                style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); 
                                       border: none; 
                                       color: white; 
                                       padding: 12px 24px; 
                                       border-radius: 8px; 
                                       font-weight: 500; 
                                       font-size: 14px; 
                                       transition: all 0.3s ease; 
                                       box-shadow: 0 4px 8px rgba(220, 53, 69, 0.3);
                                       position: relative;
                                       overflow: hidden;
                                       @if($order->status == 'canceled') opacity: 0.7; cursor: not-allowed; @endif">
                            <span style="position: relative; z-index: 2; display: flex; align-items: center; justify-content: center;">
                                <i class="icon-x me-2" style="font-size: 16px;"></i>
                                @if($order->status == 'canceled')
                                    Order Canceled
                                @else
                                    Cancel Order
                                @endif
                            </span>
                            <div class="btn-hover-effect" style="position: absolute; top: 0; left: -100%; width: 100%; height: 100%; background: linear-gradient(135deg, #c82333 0%, #dc3545 100%); transition: left 0.3s ease;"></div>
                        </button>
                    </form>
                </div>
                @endif
                
            </div>
        </div>
        </div>       
            </div>
        </section>
    </main>
@endsection 

@push('scripts')
    <script>
        $(function(){
            $('.cancel-order').on('click', function(e){
                e.preventDefault();
                var form = $(this).closest('form');
                
                // Create custom modal
                var modal = $(`
                    <div class="custom-modal" style="
                        position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
                        background: rgba(0,0,0,0.5); z-index: 9999; display: flex; 
                        align-items: center; justify-content: center;
                    ">
                        <div style="
                            background: white; border-radius: 12px; padding: 30px; 
                            max-width: 400px; width: 90%; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.3);
                        ">
                            <div style="
                                width: 60px; height: 60px; background: #dc3545; 
                                border-radius: 50%; display: flex; align-items: center; 
                                justify-content: center; margin: 0 auto 20px;
                            ">
                                <i class="icon-alert-triangle" style="color: white; font-size: 24px;"></i>
                            </div>
                            <h4 style="color: #2c3e50; margin-bottom: 15px;">Cancel Order</h4>
                            <p style="color: #6c757d; margin-bottom: 25px;">Are you sure you want to cancel this order?</p>
                            <div style="display: flex; gap: 10px; justify-content: center;">
                                <button class="btn-no" style="
                                    background: #6c757d; color: white; border: none; 
                                    padding: 10px 20px; border-radius: 6px; cursor: pointer;
                                ">No</button>
                                <button class="btn-yes" style="
                                    background: #dc3545; color: white; border: none; 
                                    padding: 10px 20px; border-radius: 6px; cursor: pointer;
                                ">Yes</button>
                            </div>
                        </div>
                    </div>
                `);
                
                $('body').append(modal);
                
                // Handle No button
                modal.find('.btn-no').click(function() {
                    modal.remove();
                });
                
                // Handle Yes button
                modal.find('.btn-yes').click(function() {
                    $(this).prop('disabled', true).text('Canceling...');
                    form.submit();
                });
                
                // Close on outside click
                modal.click(function(e) {
                    if (e.target === this) {
                        modal.remove();
                    }
                });
            });
            
            // Auto-hide alerts
            setTimeout(function() {
                $('.alert').fadeOut('slow');
            }, 5000);
        });
    </script>
@endpush