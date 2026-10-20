<?php

/**
 * HealthController – reports whether the API and the PostgreSQL database are up.
 *
 * Used by the React home page to show a "connected" status, and by every member
 * to check their local setup works: GET http://127.0.0.1:8000/api/health
 *
 * Author: Syed Muhammad Haidar
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    /** Return the API status and test the database connection. */
    public function __invoke(): JsonResponse
    {
        $database = $this->checkDatabase();

        return response()->json([
            'app'       => config('app.name'),
            'status'    => 'ok',
            'laravel'   => app()->version(),
            'database'  => $database,
            'timestamp' => now()->toIso8601String(),
        ], $database['connected'] ? 200 : 503);
    }

    /** Try a simple query; return the driver name and whether it worked. */
    private function checkDatabase(): array
    {
        try {
            DB::select('select 1');

            return [
                'connected' => true,
                'driver'    => DB::connection()->getDriverName(),
                'name'      => DB::connection()->getDatabaseName(),
            ];
        } catch (Throwable $exception) {
            return [
                'connected' => false,
                'driver'    => config('database.default'),
                'message'   => 'Database connection failed. Check DB_* settings in backend/.env.',
            ];
        }
    }
}
