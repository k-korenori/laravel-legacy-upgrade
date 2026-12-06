<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Product;

class ProductController extends Controller
{
    // 商品一覧（検索つき）
    public function index(Request $request)
    {
        $keyword = $request->input('keyword');
        $sort = $request->input('sort', 'new');

        $sql = "select * from products where is_public = 1";
        if ($keyword != '') {
            $sql .= " and (name like '%" . $keyword . "%' or description like '%" . $keyword . "%')";
        }
        if ($sort == 'price_asc') {
            $sql .= " order by price asc";
        } elseif ($sort == 'price_desc') {
            $sql .= " order by price desc";
        } else {
            $sql .= " order by id desc";
        }
        $products = DB::select($sql);

        return view('products.index', [
            'products' => $products,
            'keyword' => $keyword,
            'sort' => $sort,
        ]);
    }

    // 商品詳細
    public function show($id)
    {
        $product = Product::where('id', $id)->where('is_public', 1)->first();
        if (!$product) {
            abort(404);
        }
        // 2020/08 お試しセットを買ったことがあるか（画面で知らせる）
        $trialBought = false;
        if ($product->id == 4 && Auth::check()) {
            $bought = DB::select("select count(*) as cnt from order_items oi inner join orders o on o.id = oi.order_id where o.user_id = " . Auth::id() . " and oi.product_id = 4 and o.status <> 'canceled'");
            if ($bought[0]->cnt > 0) {
                $trialBought = true;
            }
        }

        return view('products.show', ['product' => $product, 'trialBought' => $trialBought]);
    }
}
