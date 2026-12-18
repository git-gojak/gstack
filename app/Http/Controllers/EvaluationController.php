<?php

namespace App\Http\Controllers;

use App\Services\EvaluationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Throwable;

class EvaluationController extends Controller
{
    public function komputer(Request $request, EvaluationService $evaluasi): View
    {
        return $this->tampilkan($request, $evaluasi, 'komputer');
    }

    public function printer(Request $request, EvaluationService $evaluasi): View
    {
        return $this->tampilkan($request, $evaluasi, 'printer');
    }

    private function tampilkan(Request $request, EvaluationService $evaluasi, string $jenis): View
    {
        $admin = $request->user() !== null;

        $data = [
            'jenis' => $jenis,
            'admin' => $admin,
            'galat' => false,
            'daftar' => collect(),
            'ringkasan' => ['layak' => 0, 'perhatikan' => 0, 'ganti' => 0],
        ];

        try {
            $daftar = $jenis === 'komputer' ? $evaluasi->komputer($admin) : $evaluasi->printer($admin);

            $ringkasan = ['layak' => 0, 'perhatikan' => 0, 'ganti' => 0];
            foreach ($daftar as $baris) {
                $ringkasan[$baris['status']]++;
            }

            return view('evaluasi.index', [...$data, 'daftar' => $daftar, 'ringkasan' => $ringkasan]);
        } catch (Throwable $e) {
            report($e);

            return view('evaluasi.index', [...$data, 'galat' => true]);
        }
    }
}
