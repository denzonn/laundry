<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /** Web → Blade view; /api/* (aplikasi Android) → JSON dengan data yang sama. */
    protected function tampil(string $view, array $data = [])
    {
        return request()->is('api/*') ? response()->json($data) : view($view, $data);
    }

    /** Web → kembali + toast; /api/* → JSON { message }. */
    protected function sukses(string $message)
    {
        return request()->is('api/*') ? response()->json(['message' => $message]) : back()->with('success', $message);
    }
}
