@extends('admin.layouts.master')

@section('title', 'Sửa lô hàng - ' . $loHang->ma_lo)

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/sanPham/read.css') }}">
@endpush

@section('content')
    <div class="product-read-header">
        <div class="product-read-title-group">
            <h1><i class="fa-solid fa-pen-to-square"></i> Sửa lô hàng</h1>
            <p>Chỉ có thể chỉnh sửa lô hàng chưa từng được sử dụng trong đơn hàng.</p>
        </div>
        <div>
            <a href="{{ route('admin.sanpham.show', ['id' => $product->id] + request()->query()) }}" class="btn-reset-action">
                <i class="fa-solid fa-arrow-left"></i> Trở về chi tiết sản phẩm
            </a>
        </div>
    </div>

    <div class="product-read-card">
        <div class="product-read-card-header">
            <span class="product-read-id-badge">{{ $loHang->ma_lo }}</span>
            <span class="product-read-name-strong">{{ $product->ten }}</span>
        </div>

        <div class="product-read-body">
            <form action="{{ route('admin.sanpham.lo_hang.update', ['id' => $product->id, 'loHangId' => $loHang->id] + request()->query()) }}" method="POST">
                @csrf
                @method('PUT')

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px;">
                    <div>
                        <label for="so_luong_nhap">Số lượng nhập <span style="color: #dc2626;">*</span></label>
                        <input type="number" id="so_luong_nhap" name="so_luong_nhap" min="1" step="1"
                               value="{{ old('so_luong_nhap', $loHang->so_luong_nhap) }}" required
                               style="display: block; width: 100%; margin-top: 6px; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
                        @error('so_luong_nhap')
                            <span style="color: #dc2626; font-size: 13px;">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label for="gia_nhap">Giá nhập (VNĐ) <span style="color: #dc2626;">*</span></label>
                        <input type="number" id="gia_nhap" name="gia_nhap" min="0" step="any"
                               value="{{ old('gia_nhap', $loHang->gia_nhap) }}" readonly 
                               style="display: block; width: 100%; margin-top: 6px; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
                        @error('gia_nhap')
                            <span style="color: #dc2626; font-size: 13px;">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label for="ngay_het_han">Hạn sử dụng <span style="color: #dc2626;">*</span></label>
                        <input type="date" id="ngay_het_han" name="ngay_het_han"
                               value="{{ old('ngay_het_han', optional($loHang->ngay_het_han)->format('Y-m-d')) }}" required
                               style="display: block; width: 100%; margin-top: 6px; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
                        @error('ngay_het_han')
                            <span style="color: #dc2626; font-size: 13px;">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <p style="margin-top: 16px; color: #64748b; font-size: 13px;">
                    Mã lô và ngày nhập được giữ nguyên. Tồn còn lại sẽ được cập nhật theo số lượng nhập mới.
                </p>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <a href="{{ route('admin.sanpham.show', ['id' => $product->id] + request()->query()) }}" class="btn-reset-action">
                        Hủy bỏ
                    </a>
                    <button type="submit" class="btn-cta-primary">
                        <i class="fa-solid fa-floppy-disk"></i> Lưu thay đổi
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
