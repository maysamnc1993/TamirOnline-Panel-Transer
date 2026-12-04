<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_device_page_drafts', function (Blueprint $table) {
            $table->foreignId('device_id')->primary()->constrained('crm_devices')->cascadeOnDelete();
            $table->json('content');
            $table->unsignedInteger('revision');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_device_page_drafts');
    }
};
