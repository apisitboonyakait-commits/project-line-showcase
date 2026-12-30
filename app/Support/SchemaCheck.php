<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

class SchemaCheck
{
    /** @var array<string, true> */
    private static array $verifiedTables = [];

    /**
     * ตรวจการมีอยู่ของตารางในฐานข้อมูลแบบ Cache ผลบวกภายใน Process เพื่อลด Query ซ้ำทุก Request
     */
    public static function hasTable(string $table): bool
    {
        if (isset(self::$verifiedTables[$table])) {
            return true;
        }

        $exists = Schema::hasTable($table);
        if ($exists) {
            self::$verifiedTables[$table] = true;
        }

        return $exists;
    }

    public static function flush(): void
    {
        self::$verifiedTables = [];
    }
}
