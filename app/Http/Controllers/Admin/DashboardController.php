<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\DonHang;
use App\Models\CtDonHang;
use App\Models\SanPham;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\NguoiDung;

class DashboardController extends Controller
{
    public function index()
    {
        $totalUsers = NguoiDung::count();
        $totalProducts = SanPham::count();
        $totalOrders = DonHang::count();
        $totalPending = DonHang::where('trang_thai', 'Đang chờ duyệt')->count();
        $recentOrders = DonHang::with('lichSuThanhToan')->orderBy('id', 'desc')->limit(10)->get();

        return view('admin.dashboard', compact(
            'totalUsers',
            'totalOrders',
            'totalProducts',
            'totalPending',
            'recentOrders'
        ));
    }

    public function thongKe(Request $request)
    {
        if (!Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard')->with('error', 'TK của bạn ko có quyền truy cập vào trang thống kê');
        }

        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());

        $parsedStart = Carbon::parse($startDate);
        $parsedEnd = Carbon::parse($endDate);

        if ($parsedStart->gt($parsedEnd)) {
            return redirect()->route('admin.thongKe')->with('error', 'Ngày bắt đầu không được lớn hơn ngày kết thúc!');
        }

        $trangThaiHopLe = ['Đã nhận hàng', 'Từ chối trả hàng'];
        $revenueQuery = DonHang::join('lich_su_thanh_toan as lstt', 'don_hang.id', '=', 'lstt.id_don_hang')
            ->whereIn('don_hang.trang_thai', $trangThaiHopLe);

        $totalAllTime = (clone $revenueQuery)->sum('don_hang.tong_tien');

        $filterQuery = (clone $revenueQuery)
            ->whereBetween('lstt.thoi_gian_thanh_toan', [
                $startDate . ' 00:00:00',
                $endDate . ' 23:59:59',
            ]);

        $totalFiltered = (clone $filterQuery)->sum('don_hang.tong_tien');
        
        $totalRows = (clone $filterQuery)->count('don_hang.id');
        $orders = (clone $filterQuery)
            ->with('lichSuThanhToan')
            ->select('don_hang.*')
            ->orderByDesc('lstt.thoi_gian_thanh_toan')
            ->paginate(15)
            ->withQueryString();

        $currentYear = Carbon::now()->year;
        $monthlyRevenues = DonHang::join('lich_su_thanh_toan as lstt', 'don_hang.id', '=', 'lstt.id_don_hang')
            ->whereIn('don_hang.trang_thai', $trangThaiHopLe)
            ->whereYear('lstt.thoi_gian_thanh_toan', $currentYear)
            ->selectRaw('MONTH(lstt.thoi_gian_thanh_toan) as month, SUM(don_hang.tong_tien) as total')
            ->groupBy(DB::raw('MONTH(lstt.thoi_gian_thanh_toan)'))
            ->pluck('total', 'month')
            ->toArray();


        $months = [];
        $revenues = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[] = "T" . $m;
            $revenues[] = $monthlyRevenues[$m] ?? 0;
        }

        $topProducts = CtDonHang::join('san_pham as sp', 'ct_don_hang.id_san_pham', '=', 'sp.id')
            ->join('don_hang as dh', 'ct_don_hang.id_don_hang', '=', 'dh.id')
            ->join('lich_su_thanh_toan as lstt', 'dh.id', '=', 'lstt.id_don_hang')
            ->whereIn('dh.trang_thai', $trangThaiHopLe)
            ->whereBetween('lstt.thoi_gian_thanh_toan', [
                $startDate . ' 00:00:00',
                $endDate . ' 23:59:59',
            ])
            ->selectRaw('
                sp.ten,
                SUM(ct_don_hang.so_luong) as qty,
                SUM(ct_don_hang.so_luong * ct_don_hang.gia) as revenue
            ')
            ->groupBy('sp.ten', 'sp.id')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();

        $spNames = $topProducts->pluck('ten')->toArray();
        $spQtys = $topProducts->pluck('qty')->toArray();
        $spRevenues = $topProducts->pluck('revenue')->toArray();

        $phiShipFiltered = (float) (clone $filterQuery)
            ->selectRaw('COALESCE(SUM(don_hang.phi_van_chuyen), 0) as ship')
            ->value('ship');

        $giaVonFiltered = (float) CtDonHang::join('don_hang as dh', 'ct_don_hang.id_don_hang', '=', 'dh.id')
            ->join('lich_su_thanh_toan as lstt', 'dh.id', '=', 'lstt.id_don_hang')
            ->join('lo_hang as lh', function ($join) {
                $join->on('ct_don_hang.ma_lo', '=', 'lh.ma_lo')
                    ->on('ct_don_hang.id_san_pham', '=', 'lh.id_san_pham');
            })
            ->whereIn('dh.trang_thai', $trangThaiHopLe)
            ->whereBetween('lstt.thoi_gian_thanh_toan', [
                $startDate . ' 00:00:00',
                $endDate . ' 23:59:59',
            ])
            ->selectRaw('SUM(ct_don_hang.so_luong * lh.gia_nhap) as total')
            ->value('total');

        $loiLoFiltered = ((float) $totalFiltered - $phiShipFiltered) - $giaVonFiltered;
       
        return view('admin.thongKe', compact(
            'startDate',
            'endDate',
            'totalAllTime',
            'totalFiltered',
            'phiShipFiltered',
            'giaVonFiltered',
            'loiLoFiltered',
            'totalRows',
            'orders',
            'months',
            'revenues',
            'spNames',
            'spQtys',
            'spRevenues'
        ));
    }
}
