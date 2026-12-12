@extends('admin.layouts.master')

@section('title', 'Thống kê doanh thu')

@section('content')
    
    <div class="page-header">
        <div class="page-title-group">
            <h1><i class="fa-solid fa-chart-pie"></i> Báo cáo & Thống kê doanh thu</h1>
            <p>Biểu đồ doanh thu 12 tháng, cơ cấu sản phẩm bán chạy và danh sách đơn hàng thành công.</p>
        </div>
    </div>

    
    @if(session('success'))
        <div class="alert-box alert-box-success">
            <i class="fa-solid fa-circle-check" style="font-size: 18px;"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="alert-box alert-box-error">
            <i class="fa-solid fa-triangle-exclamation" style="font-size: 18px;"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    
    <div class="card-container" style="margin-bottom: 24px;">
        <div style="padding: 18px 24px; background: #ffffff;">
            <form id="filterForm" method="GET" action="{{ route('admin.thongKe') }}" style="display: flex; align-items: flex-end; gap: 16px; flex-wrap: wrap;">
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="font-size: 13px; font-weight: 600; color: #475569;">Từ ngày</label>
                    <input type="date" id="startDateInput" name="start_date" value="{{ $startDate }}" 
                           style="padding: 9px 12px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px; outline: none; font-family: inherit;">
                </div>
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="font-size: 13px; font-weight: 600; color: #475569;">Đến ngày</label>
                    <input type="date" id="endDateInput" name="end_date" value="{{ $endDate }}" 
                           style="padding: 9px 12px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px; outline: none; font-family: inherit;">
                </div>
                <button type="submit" class="btn-search-action">
                    <i class="fa-solid fa-filter"></i> Lọc thống kê
                </button>
            </form>
        </div>
    </div>

    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon-wrapper" style="background: #eff6ff; color: #2563eb;">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Tổng doanh thu toàn thời gian</span>
                <span class="stat-value" style="font-size: 20px; color: #2563eb;">
                    {{ number_format($totalAllTime, 0, ',', '.') }} đ
                </span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon-wrapper" style="background: #ecfdf5; color: #10b981;">
                <i class="fa-solid fa-chart-line"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Doanh thu trong kỳ lọc</span>
                <span class="stat-value" style="font-size: 20px; color: #059669;">
                    {{ number_format($totalFiltered, 0, ',', '.') }} đ
                </span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon-wrapper" style="background: #f0f9ff; color: #0284c7;">
                <i class="fa-solid fa-truck-fast"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Tổng phí ship trong kỳ lọc</span>
                <span class="stat-value" style="font-size: 20px; color: #0369a1;">
                    {{ number_format($phiShipFiltered ?? 0, 0, ',', '.') }} đ
                </span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon-wrapper" style="background: #fff1f2; color: #e11d48;">
                <i class="fa-solid fa-boxes-stacked"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Giá vốn trong kỳ lọc</span>
                <span class="stat-value" style="font-size: 20px; color: #be123c;">
                    {{ number_format($giaVonFiltered ?? 0, 0, ',', '.') }} đ
                </span>
            </div>
        </div>

        @php
            $loiLo = $loiLoFiltered ?? ((($totalFiltered ?? 0) - ($phiShipFiltered ?? 0)) - ($giaVonFiltered ?? 0));
            $isLoi = $loiLo > 0;
            $isLo = $loiLo < 0;
            $nhanLoiLo = $isLoi ? 'Lời trong kỳ lọc' : ($isLo ? 'Lỗ trong kỳ lọc' : 'Hòa vốn trong kỳ lọc');
            $mauLoiLo = $isLoi ? '#047857' : ($isLo ? '#b91c1c' : '#475569');
            $nenIconLoiLo = $isLoi ? '#d1fae5' : ($isLo ? '#fee2e2' : '#f1f5f9');
            $iconLoiLo = $isLoi ? 'fa-arrow-trend-up' : ($isLo ? 'fa-arrow-trend-down' : 'fa-minus');
        @endphp

        <div class="stat-card">
            <div class="stat-icon-wrapper" style="background: {{ $nenIconLoiLo }}; color: {{ $mauLoiLo }};">
                <i class="fa-solid {{ $iconLoiLo }}"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">{{ $nhanLoiLo }}</span>
                <span class="stat-value" style="font-size: 20px; color: {{ $mauLoiLo }};">
                    {{ $isLo ? '-' : '' }}{{ number_format(abs($loiLo), 0, ',', '.') }} đ
                </span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon-wrapper" style="background: #fffbeb; color: #d97706;">
                <i class="fa-solid fa-receipt"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Số đơn hoàn tất</span>
                <span class="stat-value">{{ $totalRows }}</span>
            </div>
        </div>
    </div>

    
    <div style="display: grid; grid-template-columns: 1.6fr 1fr; gap: 20px; margin-bottom: 28px;">
        <div class="card-container" style="margin-bottom: 0;">
            <div class="card-header-tools" style="background: #f8fafc; border-bottom: 1px solid var(--border-color);">
                <strong style="font-size: 15px; color: #0f172a;"><i class="fa-solid fa-chart-area" style="color: #2563eb;"></i> Doanh thu theo 12 tháng</strong>
            </div>
            <div style="padding: 20px; ">
                <canvas id="revChart" style=" max-height: 280px;"></canvas>
            </div>
        </div>

        <div class="card-container" style="margin-bottom: 0;">
            <div class="card-header-tools" style="background: #f8fafc; border-bottom: 1px solid var(--border-color);">
                <strong style="font-size: 15px; color: #0f172a;"><i class="fa-solid fa-chart-pie" style="color: #10b981;"></i> Top 5 sản phẩm bán chạy</strong>
            </div>
            <div style="padding: 20px; display: flex; justify-content: center;">
                <canvas id="pieChart" style="max-height: 280px;"></canvas>
            </div>
        </div>
    </div>

    {{-- <div class="card-container" style="margin-bottom: 28px;">
        <div class="card-header-tools" style="background: #f8fafc; border-bottom: 1px solid var(--border-color);">
            <strong style="font-size: 15px; color: #0f172a;"><i class="fa-solid fa-chart-column" style="color: #2563eb;"></i> Doanh thu Top 5 sản phẩm</strong>
        </div>
        <div style="padding: 20px;">
            <canvas id="revenueBarChart" style="max-height: 320px;"></canvas>
        </div>
    </div> --}}

    
    <div class="card-container">
        <div class="card-header-tools" style="background: #f8fafc; border-bottom: 1px solid var(--border-color);">
            <strong style="font-size: 15px; color: #0f172a;">Danh sách đơn đã thanh toán trong kỳ lọc</strong>
        </div>

        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th style="width: 80px;">Mã đơn</th>
                        <th>Ngày thanh toán</th>
                        <th>Khách hàng</th>
                        <th>Tổng tiền</th>
                        <th style="text-align: center;">Trạng thái đơn hàng</th>
                        <th style="text-align: center;">Trạng thái thanh toán</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $row)
                        <tr>
                            <td><span class="product-id-badge">#{{ $row->id }}</span></td>
                            <td>{{ $row->lichSuThanhToan->thoi_gian_thanh_toan->format('d/m/Y') }}</td>
                            <td><strong style="color: #0f172a;">{{ $row->ten }}</strong></td>
                            <td>
                                <strong style="color: #059669; font-size: 15px;">
                                    {{ number_format($row->tong_tien, 0, ',', '.') }} đ
                                </strong>
                            </td>
                            <td style="text-align: center;">
                                <span class="role-badge" style="background: {{ $row->trang_thai === 'Từ chối trả hàng' ? '#fef2f2' : '#ecfdf5' }}; color: {{ $row->trang_thai === 'Từ chối trả hàng' ? '#b91c1c' : '#047857' }}; border: 1px solid {{ $row->trang_thai === 'Từ chối trả hàng' ? '#fecaca' : '#a7f3d0' }};">
                                    {{ $row->trang_thai }}
                                </span>
                            </td>
                            <td style="text-align: center;">
                                <span class="role-badge" style="background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0;">
                                    <i class="fa-solid fa-check"></i> {{ $row->lichSuThanhToan->trang_thai_thanh_toan }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <div class="empty-state-icon">
                                        <i class="fa-solid fa-receipt"></i>
                                    </div>
                                    <h3>Không có đơn hàng nào trong khoảng thời gian này</h3>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($orders, 'hasPages') && $orders->hasPages())
            <div class="card-footer-pagination">
                {{ $orders->links('pagination::bootstrap-4') }}
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    new Chart(document.getElementById('revChart'), {
        type: 'line',
        data: {
            labels: {!! json_encode($months) !!},
            datasets: [{ 
                label: 'Doanh thu tháng (VNĐ)', 
                data: {!! json_encode($revenues) !!}, 
                borderColor: '#2563eb', 
                backgroundColor: 'rgba(37, 99, 235, 0.1)', 
                borderWidth: 2,
                tension: 0.3,
                fill: true 
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    new Chart(document.getElementById('pieChart'), {
        type: 'pie',
        data: {
            labels: {!! json_encode($spNames) !!},
            datasets: [{
                data: {!! json_encode($spQtys) !!},
                backgroundColor: ['#2563eb', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // new Chart(document.getElementById('revenueBarChart'), {
    //     type: 'bar',
    //     data: {
    //         labels: {!! json_encode($spNames) !!},
    //         datasets: [{
    //             label: 'Doanh thu (VNĐ)',
    //             data: {!! json_encode($spRevenues) !!},
    //             backgroundColor: '#2563eb',
    //             borderRadius: 6
    //         }]
    //     },
    //     options: {
    //         responsive: true,
    //         maintainAspectRatio: false,
    //         scales: {
    //             y: {
    //                 beginAtZero: true,
    //                 ticks: {
    //                     callback: value => Number(value).toLocaleString('vi-VN') + ' đ'
    //                 }
    //             }
    //         },
    //         plugins: {
    //             tooltip: {
    //                 callbacks: {
    //                     label: context =>
    //                         'Doanh thu: ' + Number(context.raw).toLocaleString('vi-VN') + ' đ'
    //                 }
    //             }
    //         }
    //     }
    // });

//     new Chart(document.getElementById('revenueBarChart'), {
//     type: 'bar',
//     data: {
//         labels: @json($spNames), 
//         datasets: [{
//             label: 'Doanh thu (VNĐ)',
//             data: @json($spRevenues), 
//             backgroundColor: '#2563eb',
//             borderRadius: 6
//         }]
//     },
//     options: {
//         indexAxis: 'y', 
//         responsive: true,
//         maintainAspectRatio: false,
//         scales: {
//             x: { 
//                 beginAtZero: true,
//                 ticks: {
//                     callback: value => Number(value).toLocaleString('vi-VN') + ' đ'
//                 }
//             }
//         },
//         plugins: {
//             tooltip: {
//                 callbacks: {
//                     label: context =>
//                         'Doanh thu: ' + Number(context.parsed.x).toLocaleString('vi-VN') + ' đ'
//                 }
//             }
//         }
//     }
// });


</script>
@endpush
