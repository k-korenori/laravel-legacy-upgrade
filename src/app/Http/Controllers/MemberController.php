<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use App\User;

class MemberController extends Controller
{
    public function showRegister()
    {
        return view('member.register');
    }

    // 会員登録
    public function register(Request $request)
    {
        Log::info('会員登録', $request->all());

        $request->validate([
            'name' => 'required|max:50',
            'kana' => 'required|max:50',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'zip' => 'required|regex:/^\d{3}-?\d{4}$/',
            'address' => 'required|max:255',
            'tel' => 'required|max:20',
        ], [
            'email.unique' => 'このメールアドレスはすでに登録されています',
        ]);

        $user = new User();
        $user->name = $request->name;
        $user->kana = $request->kana;
        $user->email = $request->email;
        $user->password = Hash::make($request->password);
        $user->zip = $request->zip;
        $user->address = $request->address;
        $user->tel = $request->tel;
        $user->points = 0;
        $user->save();

        Auth::login($user);

        return redirect('/mypage')->with('message', '会員登録が完了しました');
    }

    public function showLogin()
    {
        return view('member.login');
    }

    // ログイン
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return back()->withInput()->with('error', 'このメールアドレスは登録されていません');
        }
        if (!Hash::check($request->password, $user->password)) {
            return back()->withInput()->with('error', 'パスワードが違います');
        }

        Auth::login($user, $request->has('remember'));

        return redirect()->intended('/mypage');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        return redirect('/');
    }
}
