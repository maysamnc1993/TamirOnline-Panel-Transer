<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('call_room_rules', function(Blueprint $t){
            $t->string('code',3)->primary();
            $t->string('mode',4);
            $t->unsignedBigInteger('actor');
            $t->timestamps();
        });
        Schema::create('call_room_releases', function(Blueprint $t){
            $t->id();
            $t->string('version',32)->unique();
            $t->text('manifest');
            $t->string('notes',800);
            $t->unsignedBigInteger('actor');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_room_releases');
        Schema::dropIfExists('call_room_rules');
    }
};