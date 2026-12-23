<?php

use App\Models\User;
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
        Schema::table('deals', function (Blueprint $table) {
            $table->foreignIdFor(User::class, 'owner_id')->nullable()->after('author_id')->constrained('users')->nullOnDelete();
            $table->index(['vault_id', 'owner_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            $table->dropForeign(['owner_id']);
            $table->dropIndex(['vault_id', 'owner_id']);
            $table->dropColumn('owner_id');
        });
    }
};
