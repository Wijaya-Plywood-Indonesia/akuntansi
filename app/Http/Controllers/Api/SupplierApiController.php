<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierApiController extends Controller
{
    /**
     * Memeriksa API KEY dari header X-API-KEY.
     */
    protected function authenticate(Request $request): bool
    {
        $expectedKey = (string) config('services.erp.key');
        $givenKey = (string) $request->header('X-API-KEY');

        return $expectedKey !== '' && hash_equals($expectedKey, $givenKey);
    }

    /**
     * Mengambil daftar supplier aktif dari Akuntansi.
     * GET /api/supplier/list
     */
    public function list(Request $request): JsonResponse
    {
        if (!$this->authenticate($request)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized: Invalid API Key',
            ], 401);
        }

        $query = Supplier::query()->where('is_active', true)->orderBy('nama');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('nama', 'like', "%{$search}%");
        }

        $suppliers = $query->get([
            'id',
            'nama',
            'telepon',
            'alamat',
            'email',
            'npwp',
            'keterangan_tambahan',
            'is_active',
        ]);

        return response()->json([
            'status' => 'success',
            'data' => $suppliers,
        ]);
    }

    /**
     * Mencari atau membuat master supplier secara langsung dari ERP.
     * POST /api/supplier/resolve-or-create
     */
    public function resolveOrCreate(Request $request): JsonResponse
    {
        if (!$this->authenticate($request)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized: Invalid API Key',
            ], 401);
        }

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'alamat' => 'nullable|string',
            'npwp' => 'nullable|string|max:100',
            'telepon' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'keterangan_tambahan' => 'nullable|string',
        ]);

        $nama = trim($validated['nama']);
        if ($nama === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Nama supplier tidak boleh kosong',
            ], 422);
        }

        $supplier = Supplier::whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower($nama)])->first();

        if ($supplier) {
            $updated = false;
            foreach (['alamat', 'npwp', 'telepon', 'email', 'keterangan_tambahan'] as $field) {
                if (!empty($validated[$field]) && empty($supplier->{$field})) {
                    $supplier->{$field} = $validated[$field];
                    $updated = true;
                }
            }
            if ($updated) {
                $supplier->save();
            }

            return response()->json([
                'status' => 'success',
                'action' => 'found',
                'data' => $supplier,
            ]);
        }

        $supplier = Supplier::create([
            'nama' => $nama,
            'alamat' => $validated['alamat'] ?? null,
            'npwp' => $validated['npwp'] ?? null,
            'telepon' => $validated['telepon'] ?? null,
            'email' => $validated['email'] ?? null,
            'keterangan_tambahan' => $validated['keterangan_tambahan'] ?? null,
            'is_active' => true,
        ]);

        return response()->json([
            'status' => 'success',
            'action' => 'created',
            'data' => $supplier,
        ], 201);
    }

    /**
     * Mengupdate data supplier di Akuntansi dari ERP.
     * PUT /api/supplier/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        if (!$this->authenticate($request)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized: Invalid API Key',
            ], 401);
        }

        $supplier = Supplier::find($id);
        if (!$supplier) {
            return response()->json([
                'status' => 'error',
                'message' => 'Supplier tidak ditemukan',
            ], 404);
        }

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'alamat' => 'nullable|string',
            'telepon' => 'nullable|string|max:50',
        ]);

        $supplier->update([
            'nama' => trim($validated['nama']),
            'alamat' => $validated['alamat'] ?? null,
            'telepon' => $validated['telepon'] ?? null,
        ]);

        return response()->json([
            'status' => 'success',
            'action' => 'updated',
            'data' => $supplier,
        ]);
    }
}
