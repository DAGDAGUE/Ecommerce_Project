@extends('layouts.admin')
@section('content')
<div class="main-content-inner">
    <div class="main-content-wrap">
        <div class="flex items-center flex-wrap justify-between gap20 mb-27">
            <h3>Orders</h3>
            <ul class="breadcrumbs flex items-center flex-wrap justify-start gap10">
                <li>
                    <a href="{{route('admin.index')}}">
                        <div class="text-tiny">Dashboard</div>
                    </a>
                </li>
                <li>
                    <i class="icon-chevron-right"></i>
                </li>
                <li>
                    <div class="text-tiny">Orders</div>
                </li>
            </ul>
        </div>

        <div class="wg-box">
            <div class="flex items-center justify-between gap10 flex-wrap">
                <div class="wg-filter flex-grow">
                    <form action="{{ route('admin.orders') }}" method="GET" class="form-search">
                        <fieldset class="name">
                            <input type="text" placeholder="Search by order ID, name or phone..." class="" name="search"
                                value="{{ request('search') }}" tabindex="2">
                        </fieldset>
                        <div class="button-submit">
                            <button type="submit"><i class="icon-search"></i></button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="wg-table table-all-user">
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th style="width:70px">OrderNo</th>
                                <th class="text-center">Name</th>
                                <th class="text-center">Phone</th>
                                <th class="text-center">Subtotal</th>
                                <th class="text-center">Tax</th>
                                <th class="text-center">Total</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Order Date</th>
                                <th class="text-center">Items</th>
                                <th class="text-center">Delivered Date</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($orders as $order)
                            <tr>
                                <td class="text-center">{{$order->id}}</td>
                                <td class="text-center">{{$order->name}}</td>
                                <td class="text-center">{{$order->phone}}</td>
                                <td class="text-center">{{number_format($order->subtotal, 2)}}</td>
                                <td class="text-center">{{number_format($order->tax, 2)}}</td>
                                <td class="text-center">{{number_format($order->total, 2)}}</td>
                                <td class="text-center">
                                    <span class="badge bg-{{ $order->status == 'ordered' ? 'primary' : ($order->status == 'delivered' ? 'success' : 'danger') }}">
                                        {{ucfirst($order->status)}}
                                    </span>
                                </td>
                                <td class="text-center">{{$order->created_at->format('Y-m-d H:i')}}</td>
                                <td class="text-center">{{ optional($order->orderItems)->count() ?? 0 }}</td>
                                <td class="text-center">
                                    @if($order->delivered_date)
                                        @if($order->delivered_date instanceof \Carbon\Carbon)
                                            {{$order->delivered_date->format('Y-m-d')}}
                                        @else
                                            {{\Carbon\Carbon::parse($order->delivered_date)->format('Y-m-d')}}
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="text-center">
                                    <a href="{{route('admin.order_details', ['order_id' => $order->id])}}">
                                        <i class="icon-eye"></i> 
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="11" class="text-center">No orders found</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="divider"></div>
            <div class="flex items-center justify-between flex-wrap gap10 wgp-pagination">
                {{$orders->links('pagination::bootstrap-5')}}
            </div>
        </div>
    </div>
</div>
@endsection