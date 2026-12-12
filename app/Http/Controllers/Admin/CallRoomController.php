<?php
namespace App\Http\Controllers\Admin;

use App\Support\CallRoom;
use App\Support\ChatravaRelease;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Modules\CRM\Models\Province;

final class CallRoomController
{
    private function guard(Request $request): void
    {
        abort_unless(CallRoom::allowed($request->user()),403);
    }

    private function ready(): bool
    {
        return \Illuminate\Support\Facades\Schema::hasTable('call_room_rules')
            && \Illuminate\Support\Facades\Schema::hasTable('call_room_releases');
    }

    public function index(Request $request)
    {
        $this->guard($request);
        $ready=$this->ready();
        $rows=CallRoom::coverage(Province::query()->get(['name','is_active']),
            $ready ? DB::table('call_room_rules')->pluck('mode','code')->all() : []);
        $releases=$ready ? DB::table('call_room_releases')->latest('id')->limit(10)->get() : collect();
        return response()->view('admin.command-room.index', compact('rows','releases','ready'))
            ->header('Cache-Control','private, no-store');
    }

    public function change(Request $request)
    {
        $this->guard($request);
        abort_unless($this->ready(),503);
        $data=$request->validate(['code'=>['required','string',Rule::in(array_keys(CallRoom::AREAS))],
            'mode'=>['required','string',Rule::in(['on','off','auto'])]]);
        DB::table('call_room_rules')->upsert([array_merge($data,[
            'actor'=>$request->user()->getAuthIdentifier(),'created_at'=>now(),'updated_at'=>now()
        ])],['code'],['actor','mode','updated_at']);
        return back()->with('room','وضعیت '.CallRoom::AREAS[$data['code']].' در مرکز تماس ذخیره شد.');
    }

    public function publish(Request $request)
    {
        $this->guard($request);
        abort_unless($this->ready(),503);
        $request->validate(['setup'=>'required|file|max:16384','manifest'=>'required|file|max:4',
            'notes'=>'required|string|max:800','confirm'=>'accepted']);
        $file=$request->file('setup');
        try {
            $m=ChatravaRelease::verify($request->file('manifest')->get(),$file->getRealPath());
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['manifest'=>'امضا، نسخه یا محتوای فایل تأیید نشد.']);
        }
        return \Illuminate\Support\Facades\Cache::lock('chatrava-publish',60)->block(5,function()use($request,$m,$file){
            $previous=DB::table('call_room_releases')->latest('id')->value('version');
            if(version_compare($m['version'],$previous??'1.5.13.15','<='))
                return back()->withErrors(['manifest'=>'نسخه باید از آخرین انتشار جدیدتر باشد.']);
            $path='chatrava/'.$m['sha256'].'.exe';
            abort_unless(Storage::disk('local')->putFileAs('chatrava',$file,basename($path)),500);
            DB::table('call_room_releases')->insert(['version'=>$m['version'],'manifest'=>json_encode($m),
                'notes'=>$request->input('notes'),'actor'=>$request->user()->getAuthIdentifier(),
                'created_at'=>now(),'updated_at'=>now()]);
            return back()->with('room','نسخهٔ امضاشده منتشر شد.');
        });
    }

    // Only signed distribution artifacts are exposed. Notes, rules and CRM data stay private.
    public function latest()
    {
        abort_unless($this->ready(),503);
        $json=DB::table('call_room_releases')->latest('id')->value('manifest');
        return response($json??'', $json?200:204,['Content-Type'=>'application/json','Cache-Control'=>'no-store']);
    }

    public function download(string $version)
    {
        abort_unless(preg_match(ChatravaRelease::VERSION,$version),404);
        abort_unless($this->ready(),503);
        $json=DB::table('call_room_releases')->where('version',$version)->value('manifest');
        abort_unless($json,404);
        $m=json_decode($json,true);
        $path='chatrava/'.$m['sha256'].'.exe';
        abort_unless(Storage::disk('local')->exists($path),404);
        return Storage::disk('local')->download($path,"ChatrAva-Setup-{$version}.exe",
            ['Content-Type'=>'application/octet-stream','X-Content-Type-Options'=>'nosniff']);
    }
}