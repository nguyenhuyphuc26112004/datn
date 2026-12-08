<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\DonHang;
use App\Models\CtDonHang;
use App\Models\SanPham;
use App\Models\LoHang;
use App\Models\KhuyenMai;
use App\Models\LichSuThanhToan;
use Illuminate\Support\Carbon;
class DonHangController extends Controller
{
    private function refundStockAndPromotion(DonHang $donHang)
    {
        $ctDonHang = CtDonHang::where('id_don_hang', $donHang->id)
            ->lockForUpdate()->get();
        
        foreach ($ctDonHang as $item) {
            $loHang = LoHang::where('ma_lo', $item->ma_lo)->lockForUpdate()->firstOrFail();
            $loHang->increment('so_luong_con_lai', $item->so_luong);

            $sanPham = SanPham::where('id', $item->id_san_pham)->lockForUpdate()->firstOrFail();
            $sanPham->increment('so_luong', $item->so_luong);
        }

        if (!empty($donHang->ma_khuyen_mai)) {
            $khuyenMai = KhuyenMai::where('ma_khuyen_mai', $donHang->ma_khuyen_mai)
                ->lockForUpdate()->first();

            if ($khuyenMai && $khuyenMai->da_dung > 0) {
                $khuyenMai->decrement('da_dung');
            }
        }
    }

    public function index(Request $request)
    {
        $now = Carbon::now();        
        $donQuaHans = DonHang::whereHas('lichSuThanhToan', function ($query) use ($now) {
            $query->where('pt_thanh_toan', 'ONLINE')
                ->where('trang_thai_thanh_toan', 'Chờ xác nhận tiền')
                ->where('thoi_gian_het_han', '<', $now);
        })
            ->with('lichSuThanhToan')
            ->get();

        if ($donQuaHans->isNotEmpty()) {
            foreach ($donQuaHans as $order) {
                $updated = DB::transaction(function () use ($order) {
                    $order = DonHang::whereKey($order->id)
                        ->lockForUpdate()->firstOrFail();
                    $lichSu = LichSuThanhToan::where('id_don_hang', $order->id)
                        ->lockForUpdate()->firstOrFail();
                    if (
                        $order->trang_thai === 'Đã hủy'
                        || $lichSu->trang_thai_thanh_toan !== 'Chờ xác nhận tiền'
                    ) {
                        return false;
                    }

                    $this->refundStockAndPromotion($order);
                    $order->update(['trang_thai' => 'Đã hủy']);
                    $lichSu->update(['trang_thai_thanh_toan' => 'Quá hạn thanh toán']);
                    return true;
                });

                if (!$updated) {
                    continue;
                }
            }
        }

        $query = DonHang::query();
        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('id', 'LIKE', "%{$searchTerm}%")
                ->orWhere('ten', 'LIKE', "%{$searchTerm}%")
                ->orWhere('sdt', 'LIKE', "%{$searchTerm}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('trang_thai', $request->status);
        }

        $soDonChoDuyet = (clone $query)->where('trang_thai', 'Đang chờ duyệt')->count();
        $soDonDangGiao = (clone $query)->where('trang_thai', 'Đang vận chuyển')->count();
        $soDonHoanTat = (clone $query)->where('trang_thai', 'Đã nhận hàng')->count();
        $donHangs = $query->with('lichSuThanhToan')->orderBy('id', 'desc')->paginate(15)->withQueryString();
        $choDuyet = DonHang::where('trang_thai', 'Đang chờ duyệt')->count();
        $soTraHang = DonHang::where('trang_thai', 'Yêu cầu trả hàng')->count();

        return view('admin.donhang.quanLyDH', compact('donHangs', 'choDuyet', 'soTraHang', 'soDonChoDuyet', 'soDonDangGiao', 'soDonHoanTat'));
    }

    public function show($id)
    {
        $donHang = DonHang::with('lichSuThanhToan')->findOrFail($id);

        $ctDonHang = CtDonHang::join('san_pham', 'ct_don_hang.id_san_pham', '=', 'san_pham.id')
            ->where('ct_don_hang.id_don_hang', $id)
            ->select(
                'ct_don_hang.*',
                'san_pham.ten as ten_san_pham',
                'san_pham.anh as anh_san_pham'
            )->get();

        return view('admin.donhang.xemCT_DH', compact('donHang', 'ctDonHang'));
    }

    public function edit($id)
    {
        $donHang = DonHang::with('lichSuThanhToan')->findOrFail($id);
        return view('admin.donhang.capNhat_DH', compact('donHang'));
    }

    public function update(Request $request, $id){
        $trangThaiBanDau = $request->input('trang_thai_ban_dau');
        $trangThaiMoi = $request->input('trang_thai');
        $trangThaiThanhToan = $request->input('trang_thai_thanh_toan');

        $result = DB::transaction(function () use (
            $id,
            $trangThaiBanDau,
            $trangThaiMoi,
            $trangThaiThanhToan
        ) {
            $donHang = DonHang::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($donHang->trang_thai === 'Đã hủy') {
                return 'cancelled';
            }

            if ($donHang->trang_thai === 'Đã nhận hàng' && $trangThaiMoi !== 'Đã nhận hàng') {
                return 'received';
            }

            if ($donHang->trang_thai !== $trangThaiBanDau) {
                return 'conflict';
            }

            $lichSu = LichSuThanhToan::where('id_don_hang', $donHang->id)
                ->lockForUpdate()->first();
            if ($lichSu && $lichSu->trang_thai_thanh_toan === 'Đã thanh toán') {
                $trangThaiThanhToan = 'Đã thanh toán';
            }

            if (
                $donHang->trang_thai !== 'Đã hủy'
                && $trangThaiMoi === 'Đã hủy'
                && $lichSu
                && $lichSu->pt_thanh_toan === 'ONLINE'
                && $lichSu->trang_thai_thanh_toan === 'Đã thanh toán'
            ) {
                return 'paid_online';
            }

            if ($trangThaiMoi === 'Đã hủy') {
                if ($donHang->trang_thai !== 'Đã hủy') {
                    $this->refundStockAndPromotion($donHang);
                }

                if ($trangThaiThanhToan !== 'Đã thanh toán') {
                    $trangThaiThanhToan = 'Đã hủy';
                }
            }

            $thongTinDonHang = [
                'trang_thai' => $trangThaiMoi,
            ];

            if ($donHang->trang_thai !== 'Đã nhận hàng' && $trangThaiMoi === 'Đã nhận hàng') {
                $trangThaiThanhToan = 'Đã thanh toán';
                $thongTinDonHang['het_han_tra_hang'] = now()->addDays(1);
            }

            $donHang->update($thongTinDonHang);

            if ($lichSu) {
                $lichSu->update([
                    'trang_thai_thanh_toan' => $trangThaiThanhToan,
                    'thoi_gian_thanh_toan' => $trangThaiThanhToan === 'Đã thanh toán'
                        ? ($lichSu->thoi_gian_thanh_toan ?? now())
                        : null,
                ]);
            }

            return 'updated';
        });

        if ($result === 'conflict') {
            return back()
                ->with('error', 'Đơn hàng vừa được cập nhật bởi người khác. Vui lòng tải lại trang trước khi cập nhật.');
        }

        if ($result === 'paid_online') {
            return back()
                ->with('error', 'Không thể hủy đơn hàng đã thanh toán online.');
        }
        
        if ($result === 'received') {
            return back()
                ->with('error', 'Không thể thay đổi trạng thái của đơn hàng đã nhận hàng.');
        }

        if ($result === 'cancelled') {
            return back()
                ->with('error', 'Không thể cập nhật đơn hàng đã hủy.');
        }

        return redirect()->route('admin.donhang.index', $request->query())
            ->with('success', 'Cập nhật đơn hàng thành công!');
    }


    public function inHoaDon($id)
    {
        $donHang = DonHang::with('lichSuThanhToan')->findOrFail($id);

        $ctDonHang = CtDonHang::join('san_pham', 'ct_don_hang.id_san_pham', '=', 'san_pham.id')
            ->where('ct_don_hang.id_don_hang', $id)
            ->select(
                'ct_don_hang.*',
                'san_pham.ten as ten_san_pham',
                'san_pham.don_vi'
            )
            ->get();

        return view('admin.donhang.in_hoa_don', compact('donHang', 'ctDonHang'));
    }

    public function destroy(Request $request, $id)
    {
        $donHang = DonHang::findOrFail($id);
        
        if ($donHang->trang_thai !== 'Đã hủy') {
            return redirect()->route('admin.donhang.index', $request->query())
                ->with('error', 'Chỉ có thể xóa đơn hàng đã bị hủy!');
        }
        DB::transaction(function () use ($id, $donHang) {
            CtDonHang::where('id_don_hang', $id)->delete();
            $donHang->delete();
        });

        return redirect()->route('admin.donhang.index', $request->query())
            ->with('success', 'Xóa đơn hàng #' . $id . ' thành công!');
    }

    public function showXuLyTraHang(Request $request, $id)
    {
        $donHang = DonHang::with('lichSuThanhToan')->findOrFail($id);

        if ($donHang->trang_thai !== 'Yêu cầu trả hàng') {
            return redirect()->route('admin.donhang.show', ['id' => $id] + $request->query())
                ->with('error', 'Đơn hàng này không có yêu cầu trả hàng!');
        }

        $ctDonHang = CtDonHang::join('san_pham', 'ct_don_hang.id_san_pham', '=', 'san_pham.id')
            ->where('ct_don_hang.id_don_hang', $id)
            ->select(
                'ct_don_hang.*', 
                'san_pham.ten as ten_san_pham', 
                'san_pham.anh as anh_san_pham')
            ->get();

        return view('admin.donhang.xuLyTraHang', compact('donHang', 'ctDonHang'));
    }

    public function xuLyTraHang(Request $request, $id)
    {
        $donHang = DonHang::findOrFail($id);

        if ($donHang->trang_thai !== 'Yêu cầu trả hàng') {
            return redirect()->route('admin.donhang.show', ['id' => $id] + $request->query())
                ->with('error', 'Đơn hàng này không ở trạng thái yêu cầu trả hàng!');
        }
        $hanhDong = $request->input('hanh_dong');
        if ($hanhDong === 'duyệt') {
            $approved = DB::transaction(function () use ($id) {
                $donHang = DonHang::whereKey($id)->lockForUpdate()->firstOrFail();
                if ($donHang->trang_thai !== 'Yêu cầu trả hàng') {
                    return false;
                }
                
                $this->refundStockAndPromotion($donHang);
                $donHang->update([
                    'trang_thai' => 'Đã trả hàng',
                    'ly_do_tu_choi_tra' => null,
                ]);
                return true;
            });

            if (!$approved) {
                return redirect()->route('admin.donhang.show', ['id' => $id] + $request->query())
                    ->with('error', 'Đơn hàng này không còn ở trạng thái yêu cầu trả hàng!');
            }

            return redirect()->route('admin.donhang.show', ['id' => $id] + $request->query())
                ->with('success', "Đã duyệt trả hàng đơn #{$id}. Tồn kho đã được hoàn trả chính xác về các lô!");

        } else {
            $request->validate([
                'ly_do_tu_choi' => 'required|string|min:15|max:500',
            ], [
                'ly_do_tu_choi.required' => 'Vui lòng nhập lý do từ chối.',
                'ly_do_tu_choi.min' => 'Lý do từ chối phải có ít nhất 15 ký tự.',
                'ly_do_tu_choi.max' => 'Lý do từ chối không được vượt quá 500 ký tự.'
            ]);

            $rejected = DB::transaction(function () use ($id, $request) {
                $donHang = DonHang::whereKey($id)->lockForUpdate()->firstOrFail();
                if ($donHang->trang_thai !== 'Yêu cầu trả hàng') {
                    return false;
                }

                $donHang->update([
                    'trang_thai' => 'Từ chối trả hàng',
                    'ly_do_tu_choi_tra' => $request->input('ly_do_tu_choi'),
                ]);

                return true;
            });

            if (!$rejected) {
                return redirect()->route('admin.donhang.show', ['id' => $id] + $request->query())
                    ->with('error', 'Đơn hàng này không còn ở trạng thái yêu cầu trả hàng!');
            }

            return redirect()->route('admin.donhang.show', ['id' => $id] + $request->query())
                ->with('success', "Đã từ chối yêu cầu trả hàng đơn #{$id}!");
        }
    }
}