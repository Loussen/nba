<?php

namespace App\Services;

use App\Models\OrderHistory;
use App\Models\Orders;
use App\Models\User;

class OrderWorkflowService
{
    protected array $flow = [
        'Draft' => 'TeamLeadApproval',
        'TeamLeadApproval' => 'DepartmentApproval',
        'DepartmentApproval' => 'FinanceApproval',
        'FinanceApproval' => 'ProcurementApproval',
        'ProcurementApproval' => 'WarehouseApproval',
        'WarehouseApproval' => 'Closed',
    ];

    public function actionUser($user,$order): bool
    {
        $getOrderHistory = OrderHistory::where('order_id',$order->id)->where('user_id',$user->id)->find();

        $getUser = User::find($getOrderHistory->user_id);
        if($user->role == $getUser->role) return true;

        return false;
    }

    public function approve(Orders $order, User $user, ?string $note = null): Orders
    {
        if(!$this->actionUser($user,$order)) {
            return false;
        }

        $from = $order->current_step;
        $to = $this->flow[$from] ?? null;

        if (!$to) {
            throw new \Exception("Bu mərhələ təsdiqlənə bilməz.");
        }

        $order->update(['current_step' => $to]);

        OrderHistory::create([
            'order_id' => $order->id,
            'event_type' => $to === 'Closed' ? 'Closed' : 'Approved',
            'user_id' => $user->id,
            'from_step' => $from,
            'to_step' => $to,
            'note' => $note
        ]);

        return $order;
    }

    public function return(Orders $order, User $user, string $note, string $toStep): Orders
    {
        if(!$this->actionUser($user,$order)) {
            return false;
        }

        $from = $order->current_step;

        $order->update(['current_step' => $toStep]);

        OrderHistory::create([
            'order_id' => $order->id,
            'event_type' => 'Returned',
            'user_id' => $user->id,
            'from_step' => $from,
            'to_step' => $toStep,
            'note' => $note
        ]);

        return $order;
    }

    public function reject(Orders $order, User $user, string $note): Orders
    {
        if(!$this->actionUser($user,$order)) {
            return false;
        }

        $from = $order->current_step;

        $order->update(['current_step' => 'Rejected']);

        OrderHistory::create([
            'order_id' => $order->id,
            'event_type' => 'Rejected',
            'user_id' => $user->id,
            'from_step' => $from,
            'to_step' => 'Rejected',
            'note' => $note
        ]);

        return $order;
    }
}
