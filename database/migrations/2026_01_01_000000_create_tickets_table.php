<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('subject');
            $table->text('body');
            $table->string('customer_email');

            // Filled in by the TriageTicket job.
            $table->string('category')->nullable();
            $table->string('priority')->nullable();
            $table->string('ai_summary')->nullable();
            $table->timestamp('triaged_at')->nullable();

            // Set when the AI could not triage the ticket and a person has to.
            $table->boolean('needs_review')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
