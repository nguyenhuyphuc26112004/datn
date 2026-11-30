<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\CtGioHang;
use App\Models\GioHang;
use App\Models\SanPham;
use Illuminate\Http\Request;
use Carbon\Carbon;

class CartController extends Controller
{
    public function addToCart(Request $request)
    {
        if (!session()->has('idNguoiDung')) {
            return redirect()->route('client.dangNhap')->with('errorLogin', 'Vui lòng đăng nhập để thực hiện thao tác!');
        }

        $request->validate([
            'so_luong' => 'required|integer|min:1',
        ], [
            'so_luong.required' => 'Vui lòng nhập số lượng sản phẩm.',
            'so_luong.integer' => 'Số lượng sản phẩm phải là số nguyên.',
            'so_luong.min' => 'Số lượng sản phẩm tối thiểu là 1.',
        ]);

        $idNguoiDung = session('idNguoiDung');
        $idSanPham = $request->input('id_san_pham');
        $soLuong = $request->input('so_luong');
        $action = $request->input('action', 'add');
        
        $sanPham = SanPham::findOrFail($idSanPham);
    
        if ($action === 'buy') {
            if ($soLuong > $sanPham->so_luong) {
                return back()->with('error', "Số lượng đặt vượt quá tồn kho! Sản phẩm '{$sanPham->ten}' chỉ còn lại {$sanPham->so_luong} sản phẩm.");
            }
            session()->put('buy_now', [
                $idSanPham => [
                    'so_luong' => $soLuong,
                ]
            ]);

            return redirect()->route('client.trangDatHang', ['type' => 'buy_now']);
        }
        
        $gioHang = GioHang::where('id_nguoi_dung', $idNguoiDung)->first();
        if ($gioHang) {
            $idGioHang = $gioHang->id;
            $cTGioHang = CtGioHang::where('id_gio_hang', $idGioHang)
                ->where('id_san_pham', $idSanPham)
                ->first();

            $currentQuantity = $soLuong;
            if ($cTGioHang) {
                $currentQuantity = $cTGioHang->so_luong + $soLuong;
            }

            if ($currentQuantity > $sanPham->so_luong) {
                return back()->with('error', "Số lượng trong giỏ sau khi thêm ({$currentQuantity}) vượt quá tồn kho! Sản phẩm '{$sanPham->ten}' chỉ còn lại {$sanPham->so_luong} sản phẩm.");
            }

            if ($cTGioHang) {
                $cTGioHang->update([
                    'so_luong' => $currentQuantity
                ]);
            } else {
                CtGioHang::create([
                    'id_gio_hang' => $idGioHang,
                    'id_san_pham' => $idSanPham,
                    'so_luong' => $soLuong,
                ]);
                $gioHang->increment('so_luong_sp');
            }
        } else {
            if ($soLuong > $sanPham->so_luong) {
                return back()->with('errorCart', "Số lượng trong giỏ sau khi thêm ({$soLuong}) vượt quá tồn kho! Sản phẩm '{$sanPham->ten}' chỉ còn lại {$sanPham->so_luong} sản phẩm.");
            }

            $gioHang = GioHang::create([
                'id_nguoi_dung' => $idNguoiDung,
                'so_luong_sp' => 1,
            ]);

            CtGioHang::create([
                'id_gio_hang' => $gioHang->id,
                'id_san_pham' => $idSanPham,
                'so_luong' => $soLuong,
            ]);
        }

        return redirect()->route('client.gioHang')->with('successCart', 'Đã thêm sản phẩm vào giỏ hàng!');
    }

    public function index()
    {
        if (!session()->has('idNguoiDung')) {
            return redirect()->route('client.dangNhap')->with('errorLogin', 'Vui lòng đăng nhập để xem giỏ hàng!');
        }
        $idNguoiDung = session('idNguoiDung');
        $gioHang = GioHang::where('id_nguoi_dung', $idNguoiDung)->first();
        $cTGioHangs = [];
        if ($gioHang) {
            $cTGioHangs = CtGioHang::join('san_pham', 'ct_gio_hang.id_san_pham', '=', 'san_pham.id')
                ->where('ct_gio_hang.id_gio_hang', $gioHang->id)
                ->select(
                    'ct_gio_hang.*',
                    'san_pham.ten as ten_san_pham',
                    'san_pham.anh as anh_san_pham',
                    'san_pham.gia as gia_san_pham',
                )
                ->get();
        }
        return view('client.cart', compact('gioHang', 'cTGioHangs'));
    }

    public function update(Request $request)
    {
        if (!session()->has('idNguoiDung')) {
            return redirect()->route('client.dangNhap')->with('errorLogin', 'Vui lòng đăng nhập!');
        }
        $request->validate([
            'so_luong' => 'required|integer|min:1',
        ], [
            'so_luong.required' => 'Vui lòng nhập số lượng sản phẩm.',
            'so_luong.integer' => 'Số lượng sản phẩm phải là số nguyên.',
            'so_luong.min' => 'Số lượng sản phẩm tối thiểu là 1.',
        ]);
        $soLuong = $request->input('so_luong');

        $gioHang = GioHang::where('id_nguoi_dung', session('idNguoiDung'))->firstOrFail();

        $idSanPham = $request->input('id_san_pham');
        $sanPham = SanPham::findOrFail($idSanPham);

        $cTGioHang = CtGioHang::where('id_gio_hang', $gioHang->id)
            ->where('id_san_pham', $idSanPham)
            ->firstOrFail();

        if (
            $soLuong > $cTGioHang->so_luong &&
            (
                $sanPham->trang_thai != 1 ||
                !$sanPham->ngay_het_han ||
                Carbon::parse($sanPham->ngay_het_han)->lt(Carbon::today())
            )
        ) {
            return back()->with('errorCart', "Sản phẩm '{$sanPham->ten}' đã ngừng kinh doanh hoặc hết hạn.");
        }

        if ($soLuong > $cTGioHang->so_luong && $soLuong > $sanPham->so_luong) {
            return back()->with('errorCart', "Số lượng đặt vượt quá tồn kho! Sản phẩm '{$sanPham->ten}' chỉ còn lại {$sanPham->so_luong} sản phẩm.");
        }
        
        $cTGioHang->update(['so_luong' => $soLuong]);
        return back();
    }

    public function remove(Request $request)
    {
        if (!session()->has('idNguoiDung')) {
            return redirect()->route('client.dangNhap')->with('errorLogin', 'Vui lòng đăng nhập!');
        }

        $gioHang = GioHang::where('id_nguoi_dung', session('idNguoiDung'))->first();
        if (!$gioHang) {
            return redirect()->route('client.gioHang')
            ->with('errorCart', 'Giỏ hàng không tồn tại.');
        }

        $idSanPham = $request->input('id_san_pham');
        $delete = CtGioHang::where('id_gio_hang', $gioHang->id)
            ->where('id_san_pham', $idSanPham)
            ->delete();
        if ($delete) {
            $gioHang->decrement('so_luong_sp');
        }
        return redirect()->back()->with('successCart', 'Đã xóa sản phẩm khỏi giỏ hàng!');
    }
}