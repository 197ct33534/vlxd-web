<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function indexes(): array
    {
        $indexes = [
            'invoices' => ['project_id', 'invoice_date'],
            'payments' => ['project_id', 'payment_date'],
        ];

        // SQLite không tự tạo chỉ mục ở phía tham chiếu của khóa ngoại.
        if (DB::getDriverName() === 'sqlite') {
            $indexes += [
                'projects' => ['customer_id'],
                'invoice_items' => ['invoice_id'],
                'payment_allocations' => ['payment_id'],
                'order_items' => ['order_id'],
            ];
        }

        return $indexes;
    }

    public function up(): void
    {
        foreach ($this->indexes() as $table => $columns) {
            $covered = collect(Schema::getIndexes($table))->contains(
                fn ($index) => array_slice($index['columns'], 0, count($columns)) === $columns
            );
            if (!$covered) {
                Schema::table($table, fn (Blueprint $t) => $t->index($columns, $table.'_history_lookup'));
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes() as $table => $columns) {
            $name = $table.'_history_lookup';
            if (!Schema::hasIndex($table, $name)) {
                continue;
            }

            // InnoDB có thể đã bỏ chỉ mục khóa ngoại cũ khi tạo chỉ mục ghép.
            if (DB::getDriverName() === 'mysql' && !collect(Schema::getIndexes($table))->contains(
                fn ($index) => $index['name'] !== $name && ($index['columns'][0] ?? null) === $columns[0]
            )) {
                Schema::table($table, fn (Blueprint $t) => $t->index($columns[0]));
            }
            Schema::table($table, fn (Blueprint $t) => $t->dropIndex($name));
        }
    }
};
