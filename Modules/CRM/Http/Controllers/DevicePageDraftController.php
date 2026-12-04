<?php

namespace Modules\CRM\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Modules\CRM\Models\Device;

class DevicePageDraftController extends Controller
{
    public function edit(Device $device)
    {
        $draft = $this->drafts()->where('device_id', $device->id)->first();
        $content = $draft ? json_decode($draft->content, true, flags: JSON_THROW_ON_ERROR) : [
            'banner_description' => $device->description,
            'issues_intro' => '',
            'issues' => collect($device->issues ?? [])->filter(fn ($issue) => ! empty($issue['title']) && ! empty($issue['description']))->take(20)->map(fn ($issue) => [
                'title' => $issue['title'] ?? '',
                'description' => $issue['description'] ?? '',
            ])->all(),
            'pricing_intro' => '',
            'features' => [],
        ];

        return response()->view('crm::devices.draft', [
            'device' => $device,
            'content' => $content,
            'revision' => (int) ($draft->revision ?? 0),
            'prices' => $this->prices($device),
            'deviceLabel' => $device->short_name ?: $device->name,
            'bannerImage' => data_get($device->hero_image, 'desktop_left.url') ?: $device->thumbnail,
            'mobileBannerImage' => data_get($device->hero_image, 'mobile.url'),
            'headline' => $device->service_name ?: 'تعمیر '.($device->short_name ?: $device->name),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, Device $device)
    {
        $content = $request->validate([
            'revision' => 'required|integer|min:0',
            'banner_description' => 'nullable|string|max:2000',
            'issues_intro' => 'nullable|string|max:1000',
            'pricing_intro' => 'nullable|string|max:1000',
            'issues' => 'sometimes|array|max:20',
            'issues.*' => 'required|array:title,description',
            'issues.*.title' => 'required|string|max:160',
            'issues.*.description' => 'required|string|max:1000',
            'features' => 'sometimes|array|max:20',
            'features.*' => 'required|array:title,description',
            'features.*.title' => 'required|string|max:160',
            'features.*.description' => 'required|string|max:1000',
        ]);

        $revision = (int) $content['revision'];
        unset($content['revision']);
        $content['issues'] = array_values($content['issues'] ?? []);
        $content['features'] = array_values($content['features'] ?? []);

        DB::transaction(function () use ($device, $content, $revision) {
            Device::query()->whereKey($device->id)->lockForUpdate()->firstOrFail();
            $draft = $this->drafts()->where('device_id', $device->id);
            $current = $draft->first();

            if ((int) ($current->revision ?? 0) !== $revision) {
                throw ValidationException::withMessages([
                    'revision' => 'همکار دیگری این پیش‌نویس را ذخیره کرده است. قبل از تلاش دوباره، متن خود را کپی و آخرین نسخه را باز کنید.',
                ]);
            }

            $values = [
                'content' => json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'revision' => $revision + 1,
                'updated_at' => now(),
            ];

            if ($current) {
                $draft->update($values);
            } else {
                $draft->insert($values + ['device_id' => $device->id, 'created_at' => now()]);
            }
        });

        return redirect()->route('crm.devices.draft.edit', $device)->with('draft_saved', true);
    }

    private function drafts()
    {
        return DB::table('crm_device_page_drafts');
    }

    private function prices(Device $device): ?array
    {
        // Same catalog endpoint and display labels used by DevicePricing on the website.
        $url = rtrim(config('app.url'), '/').'/v1/catalog/devices/'.rawurlencode($device->slug).'/prices';

        try {
            $response = Http::acceptJson()->withoutRedirecting()->connectTimeout(2)->timeout(6)->get($url);
        } catch (ConnectionException) {
            return null;
        }

        $items = $response->successful() ? $response->json('data.items') : null;

        return is_array($items) ? $items : null;
    }
}
