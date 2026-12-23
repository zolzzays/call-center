<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// МАБ · Хөрөнгийн бүртгэл (мэдээллийн системийн техник, программ хангамжийн хөрөнгө)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_type', 100);          // Asset Type
            $table->string('vendor')->nullable();        // Vendor
            $table->string('purpose')->nullable();       // Role / Purpose
            $table->string('model')->nullable();         // Model
            $table->string('software')->nullable();      // Software / Application
            $table->string('version')->nullable();       // Version
            $table->string('hostname')->nullable();      // Asset Name / Hostname
            $table->string('location')->nullable();      // Location
            $table->string('public_ip', 45)->nullable(); // Public IP Address
            $table->string('private_ip', 45)->nullable(); // Private IP Address
            $table->string('owner')->nullable();         // Owner of Asset
            $table->boolean('siem')->nullable();         // Log File Location (SIEM - Yes/No)
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('asset_type');
            $table->index('location');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
