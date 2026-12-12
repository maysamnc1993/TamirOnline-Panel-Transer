<?php

namespace Modules\CRM\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Modules\CRM\Models\Customer;
use Modules\CRM\Models\Order;
use Modules\CRM\Models\OrderStatusLog;
use Modules\CRM\Support\VoicePhone;

final class VoiceDeskController extends Controller
{
    private function page(string $name, array $data = [])
    {
        return response()->view('crm::voice.'.$name, $data)->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')->header('X-Frame-Options', 'DENY');
    }

    public function desk()
    {
        return $this->page('desk');
    }

    private function matchPhone(string $value): array
    {
        $phone = VoicePhone::canonical($value);
        if (!$phone) throw ValidationException::withMessages(['phone' => 'شمارهٔ کامل موبایل یا تلفن با کد شهر را وارد کنید.']);
        $variants = VoicePhone::variants($phone);
        $matches = Customer::query()->where(function ($q) use ($variants) {
            $q->whereIn('mobile', $variants)->orWhereIn('phone', $variants);
        })->limit(2)->get();
        if ($matches->count() > 1) throw ValidationException::withMessages(['phone'=>'چند پرونده به این شماره وصل است. شمارهٔ موبایل اختصاصی مشتری را بپرسید.']);
        $customer = $matches->first();
        if ($customer && !$customer->isActive()) throw ValidationException::withMessages(['phone'=>'نیاز به بررسی دستی پرونده در پنل است.']);
        return [$phone, $customer];
    }

    public function lookup(Request $request)
    {
        $in = $request->validate(['phone'=>'required|string|max:48', 'ref'=>'required|uuid']);
        [$phone, $customer] = $this->matchPhone($in['phone']);
        $history = $customer ? Order::where('customer_id', $customer->id)
            ->with(['device:id,name','brand:id,name'])->latest('id')->limit(5)->get()
            ->map(fn ($o) => [
                'code'=>(string)$o->order_code,
                'kind'=>$o->is_lead ? 'لید' : 'سفارش',
                'device'=>trim(($o->device?->name ?? '').' '.($o->brand?->name ?? '')),
                'status'=>$o->is_lead ? 'ثبت لید' : ($o->status?->label() ?? 'نامشخص'),
                'url'=>route('crm.orders.show', $o),
            ])->values() : [];
        $ticket = bin2hex(random_bytes(24));
        Cache::put('voice-lookup:'.$ticket, ['uid'=>auth()->id(), 'ref'=>$in['ref'], 'phone'=>$phone, 'id'=>$customer?->id], now()->addMinutes(12));
        Log::info('crm.voice.lookup', ['actor'=>auth()->id(), 'customer_id'=>$customer?->id, 'ref'=>$in['ref']]);
        return response()->json([
            'ticket'=>$ticket, 'found'=>(bool)$customer, 'name'=>$customer?->display_name,
            'history'=>$history, 'mobile'=>str_starts_with($phone,'09'),
        ])->header('Cache-Control', 'private, no-store');
    }

    public static function saved(string $ref): ?Order
    {
        $id = OrderStatusLog::query()->where('note', 'چتربان / '.$ref)->value('order_id');
        return $id ? Order::find($id) : null;
    }

    public static function context(string $ref): array
    {
        $data = Cache::get('voice-draft:'.$ref);
        abort_unless($data && $data['uid'] === auth()->id(), 403, 'اعتبار فرم تمام شده است. از چتربان دوباره اقدام کنید.');
        return $data;
    }

    public function prepare(Request $request)
    {
        $data = $request->validate([
            'ticket'=>'required|string|size:48', 'ref'=>'required|uuid', 'mode'=>'required|in:order,lead',
            'summary'=>'nullable|string|max:600', 'confirmed'=>'accepted',
        ]);
        $ref = $data['ref'];
        $ticket = Cache::get('voice-lookup:'.$data['ticket']);
        abort_unless($ticket && $ticket['uid'] === auth()->id() && $ticket['ref'] === $ref, 403);
        [$phone,$customer] = $this->matchPhone($ticket['phone']);
        abort_unless($customer?->id === $ticket['id'], 409);
        if (!$customer && !str_starts_with($phone, '09')) {
            throw ValidationException::withMessages(['phone'=>'برای مشتری جدید، موبایل را بپرسید.']);
        }
        return Cache::lock('voice-write:'.$ref, 60)->block(4, function () use ($ref,$ticket,$data) {
            $old = Cache::get('voice-draft:'.$ref);
            abort_if($old && $old['uid'] !== auth()->id(), 403);
            if (self::saved($ref)) return redirect()->route('crm.voice.receipt', $ref);
            Cache::put('voice-draft:'.$ref, $ticket + ['mode'=>$data['mode'], 'summary'=>trim($data['summary'] ?? ''), 'token'=>bin2hex(random_bytes(16))], now()->addHour());
            return redirect()->route('crm.voice.draft', $ref);
        });
    }

    public function draft(string $ref)
    {
        $context = self::context($ref);
        if (self::saved($ref)) return redirect()->route('crm.voice.receipt', $ref);
        return $this->page('draft', compact('ref','context'));
    }

    public function receipt(string $ref)
    {
        $order = self::saved($ref);
        abort_unless($order && (int)$order->created_by === (int)auth()->id(), 404);
        return $this->page('receipt', compact('ref','order'));
    }
}
