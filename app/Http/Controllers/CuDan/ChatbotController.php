<?php

namespace App\Http\Controllers\CuDan;

use App\Http\Controllers\Controller;
use App\Services\TroLyAo;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    private const KHOA_LICH_SU = 'chatbot.lichsu';
    private const SO_LUOT_NHO = 12; // số tin nhắn gần nhất giữ lại để AI hiểu ngữ cảnh

    /** Lời chào khi mở khung chat */
    public function batDau(Request $request)
    {
        return response()->json((new TroLyAo($request->user()))->loiChao());
    }

    public function hoi(Request $request)
    {
        $data = $request->validate([
            'cauhoi' => 'required|string|max:500',
        ]);

        $cauHoi = trim($data['cauhoi']);
        $lichSu = $request->session()->get(self::KHOA_LICH_SU, []);

        $traLoi = (new TroLyAo($request->user()))->traLoi($cauHoi, $lichSu);

        $lichSu[] = ['role' => 'user', 'content' => $cauHoi];
        $lichSu[] = ['role' => 'assistant', 'content' => $traLoi['text']];
        $request->session()->put(self::KHOA_LICH_SU, array_slice($lichSu, -self::SO_LUOT_NHO));

        return response()->json($traLoi);
    }

    public function xoa(Request $request)
    {
        $request->session()->forget(self::KHOA_LICH_SU);

        return response()->json(['ok' => true]);
    }
}
