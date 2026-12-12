@extends('admin.layouts.master')

@section('title', 'Cập nhật đơn hàng #' . $donHang->id)

@section('content')
    @php
        $trangThaiList = [
            'Đang chờ duyệt',
            'Đã xác nhận',
            'Đang vận chuyển',
            'Đã nhận hàng',
            'Giao hàng thất bại',
            'Đã hủy',
            'Yêu cầu trả hàng',
            'Đã trả hàng',
            'Từ chối trả hàng',
        ];

        $trangThaiTraHangChiXem = [
            'Yêu cầu trả hàng',
            'Đã trả hàng',
            'Từ chối trả hàng',
        ];

        $trangThaiChiXem = [
            'Đã hủy',
            'Đã nhận hàng',
            'Giao hàng thất bại',
            'Yêu cầu trả hàng',
            'Đã trả hàng',
            'Từ chối trả hàng',
        ];

        $isViewOnly = in_array($donHang->trang_thai, $trangThaiChiXem, true);
        $currentStatus = old('trang_thai', $donHang->trang_thai);

        $paymentStatusList = [
            'Chờ xác nhận tiền',
            'Chưa thanh toán',
            'Đã thanh toán',
        ];

        $isPaymentPaid = ($donHang->lichSuThanhToan->trang_thai_thanh_toan ?? null) === 'Đã thanh toán';
        $currentPaymentStatus = old('trang_thai_thanh_toan', $donHang->lichSuThanhToan->trang_thai_thanh_toan);
    @endphp

    <div class="page-header">
        <div class="page-title-group">
            <h1><i class="fa-solid fa-pen-to-square"></i> Cập nhật đơn hàng #{{ $donHang->id }}</h1>
            <p>Thay đổi địa chỉ nhận hàng, số điện thoại, trạng thái vận chuyển và trạng thái thanh toán.</p>
        </div>
        <div>
            <a href="{{ route('admin.donhang.index', request()->query()) }}" class="btn-reset-action">
                <i class="fa-solid fa-arrow-left"></i> Trở về danh sách
            </a>
        </div>
    </div>

    @if(session('error'))
        <div class="alert-box alert-box-error">
            <i class="fa-solid fa-triangle-exclamation" style="font-size: 18px;"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <div class="card-container" style="max-width: 800px; margin: 0 auto;">
        <div class="card-header-tools" style="background: #f8fafc; border-bottom: 1px solid var(--border-color);">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="product-id-badge" style="font-size: 14px; padding: 6px 12px;">Mã đơn: #{{ $donHang->id }}</span>
                <strong style="font-size: 15px; color: #0f172a;">Khách hàng: {{ $donHang->ten }} ({{ $donHang->sdt }})</strong>
            </div>
            <strong style="color: #d80f29ff; font-size: 16px;">
                Tổng tiền: {{ number_format($donHang->tong_tien, 0, ',', '.') }} đ
            </strong>
        </div>

        <div style="padding: 28px;">
            <form action="{{ route('admin.donhang.update', ['id' => $donHang->id] + request()->query()) }}" method="POST">
                @csrf
                @method('PUT')

                <input type="hidden" name="idCheck" value="{{ $donHang->id }}">
                <input type="hidden" name="trang_thai_ban_dau" value="{{ $donHang->trang_thai }}">

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <label for="diaChi" style="font-size: 14px; font-weight: 600; color: #334155;">
                            Địa chỉ nhận hàng
                        </label>
                        <input type="text" id="diaChi" value="{{ $donHang->dia_chi }}" readonly
                               style="width: 100%; padding: 11px 14px; border: 1px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; font-family: inherit; background: #f1f5f9; color: #64748b;">
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <label for="sdt" style="font-size: 14px; font-weight: 600; color: #334155;">
                            Số điện thoại
                        </label>
                        <input type="text" id="sdt" value="{{ $donHang->sdt }}" readonly
                               style="width: 100%; padding: 11px 14px; border: 1px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; font-family: inherit; background: #f1f5f9; color: #64748b;">
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <label for="trangThai" style="font-size: 14px; font-weight: 600; color: #334155;">
                            Trạng thái vận chuyển <span style="color: #ef4444;">*</span>
                        </label>
                        @if($isViewOnly)
                            <input type="hidden" name="trang_thai" value="{{ $donHang->trang_thai }}">
                        @endif
                        <select id="trangThai" name="trang_thai" {{ $isViewOnly ? 'disabled' : '' }}
                                style="width: 100%; padding: 11px 14px; border: 1px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; background: {{ $isViewOnly ? '#f1f5f9' : '#ffffff' }}; color: {{ $isViewOnly ? '#64748b' : '#0f172a' }}; font-family: inherit;">
                            @foreach($trangThaiList as $status)
                                @if(in_array($status, $trangThaiTraHangChiXem, true) && !in_array($donHang->trang_thai, $trangThaiTraHangChiXem, true))
                                    @continue
                                @endif

                                <option value="{{ $status }}" {{ $currentStatus === $status ? 'selected' : '' }}>
                                    {{ $status }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <label for="trangThaiThanhToan" style="font-size: 14px; font-weight: 600; color: #334155;">
                            Trạng thái thanh toán <span style="color: #ef4444;">*</span>
                        </label>
                        @if($isPaymentPaid)
                            <input type="hidden" name="trang_thai_thanh_toan" value="Đã thanh toán">
                            <select id="trangThaiThanhToan" disabled
                                    style="width: 100%; padding: 11px 14px; border: 1px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; font-family: inherit; background: #f1f5f9; color: #64748b;">
                                <option value="Đã thanh toán" selected>Đã thanh toán</option>
                            </select>
                        @else
                            <select id="trangThaiThanhToan" name="trang_thai_thanh_toan"
                                    {{ $isViewOnly ? 'disabled' : '' }}
                                    style="width: 100%; padding: 11px 14px; border: 1px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; background: {{ $isViewOnly ? '#f1f5f9' : '#ffffff' }}; color: {{ $isViewOnly ? '#64748b' : '#0f172a' }}; font-family: inherit;">
                                @foreach($paymentStatusList as $payStatus)
                                    <option value="{{ $payStatus }}" {{ $currentPaymentStatus === $payStatus ? 'selected' : '' }}>
                                        {{ $payStatus }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                </div>

                <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid var(--border-color); display: flex; justify-content: flex-end; gap: 12px;">
                    <a href="{{ route('admin.donhang.index', request()->query()) }}" class="btn-reset-action">
                        Hủy bỏ
                    </a>
                    <button type="submit" class="btn-cta-primary" {{ $isViewOnly ? 'disabled' : '' }}
                            style="{{ $isViewOnly ? 'opacity: 0.55; cursor: not-allowed;' : '' }}">
                        <i class="fa-solid fa-floppy-disk"></i> Cập nhật
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const trangThai = document.getElementById('trangThai');
            const thanhToan = document.getElementById('trangThaiThanhToan');
            const form = trangThai ? trangThai.form : null;

            if (trangThai && form) {
                const trangThaiGoc = form.querySelector('input[name="trang_thai_ban_dau"]').value;

                form.addEventListener('submit', function (e) {
                    if (
                        trangThaiGoc !== 'Đã nhận hàng'
                        && trangThai.value === 'Đã nhận hàng'
                        && !window.confirm('Xác nhận đơn hàng đã được khách nhận? Trạng thái thanh toán sẽ được cập nhật là Đã thanh toán.')
                    ) {
                        e.preventDefault();
                        return;
                    }

                    if (
                        trangThaiGoc !== 'Giao hàng thất bại'
                        && trangThai.value === 'Giao hàng thất bại'
                        && !window.confirm('Xác nhận chuyển trạng thái đơn hàng sang Giao hàng thất bại?')
                    ) {
                        e.preventDefault();
                    }
                });
            }

            if (trangThai && thanhToan && !thanhToan.disabled) {
                const thanhToanGoc = thanhToan.value;
                let daTuDongDoi = false;

                const dongBoThanhToan = function () {
                    if (trangThai.value === 'Đã nhận hàng') {
                        thanhToan.value = 'Đã thanh toán';
                        daTuDongDoi = true;
                    } else if (daTuDongDoi) {
                        thanhToan.value = thanhToanGoc;
                        daTuDongDoi = false;
                    }
                };

                trangThai.addEventListener('change', dongBoThanhToan);
                dongBoThanhToan();
            }
        });
    </script>
@endsection
