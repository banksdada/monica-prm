<?php

use App\Models\Deal;
use App\Models\DealFieldDefinition;
use App\Models\Vault;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('deal_field_definitions', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Vault::class)->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type')->default('text');
            $table->json('options')->nullable();
            $table->integer('position')->default(0);
            $table->timestamps();

            $table->index(['vault_id', 'position']);
        });

        Schema::create('deal_field_values', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Deal::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(DealFieldDefinition::class)->constrained()->cascadeOnDelete();
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['deal_id', 'deal_field_definition_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deal_field_values');
        Schema::dropIfExists('deal_field_definitions');
    }
};
