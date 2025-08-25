<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderRequest;
use App\Models\Customers;
use App\Models\OrderHistory;
use App\Models\Orders;
use App\Models\Otp;
use App\Models\User;
use App\Services\OrderWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class MainController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:350',
            'email' => 'required|string|email|max:255',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => 'Validation error'],400);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json(['access_token' => $token, 'token_type' => 'Bearer'], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email|max:255',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => 'Validation error'],400);
        }

        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json(['error' => 'unauthorized'],401);
        }

        $user = User::where('email', $request->email)->firstOrFail();

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json(['access_token' => $token, 'token_type' => 'Bearer'], 201);
    }

    public function orderStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'required|numeric|min:1',
            'supplier_id'=> 'required|exists:suppliers,id',
            'note'       => 'nullable|string',
            'file'       => 'nullable|file|max:2048'
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => 'validation'],400);
        }

        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store('orders','public');
        }

        $user = $request->user();

        $data = [
            "product_id" => $request->product_id,
            "quantity" => $request->quantity,
            "supplier_id" => $request->supplier_id,
            "note" => $request->note,
            "file" => $request->file,
            "created_by" => $user->id
        ];

        $order = Orders::create($data);

        OrderHistory::create([
            'order_id' => $order->id,
            'event_type' => 'Created',
            'user_id' => $user->id,
            'from_step' => null,
            'to_step' => 'Draft',
            'note' => $request->note
        ]);

        return response()->json($order, 201);
    }

    public function changeStatus(Request $request, Orders $order, OrderWorkflowService $workflow): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'action' => 'required|in:approve,return,reject',
            'note'   => 'nullable|string',
            'to_step'=> 'nullable|string'
        ]);

        if ($data['action'] === 'approve') {
            $workflow->approve($order, $user, $data['note'] ?? null);
        } elseif ($data['action'] === 'return') {
            if (!$data['to_step']) {
                return response()->json(['error' => 'to_step required'],422);
            }
            $workflow->return($order, $user, $data['note'] ?? '', $data['to_step']);
        } elseif ($data['action'] === 'reject') {
            $workflow->reject($order, $user, $data['note'] ?? '');
        }

        return response()->json($order->fresh());
    }
}
