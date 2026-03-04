<?php
use Illuminate\Database\Migrations\Migration;
use App\Models\NotificationType;

return new class extends Migration {
    public function up(): void
    {
        NotificationType::firstOrCreate(
            ['code' => 'task_delegated'],
            ['name' => 'Задача делегирована']
        );
    }
    public function down(): void
    {
        NotificationType::where('code', 'task_delegated')->delete();
    }
};
