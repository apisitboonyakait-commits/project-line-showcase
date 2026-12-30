<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    /**
     * ชื่อตาราง (ระบบเติม prefix tbl_ อัตโนมัติเป็น tbl_admin)
     */
    protected $table = 'admin';

    /**
     * ใช้ create_datetime แทน created_at และไม่ใช้ updated_at
     */
    public const CREATED_AT = 'create_datetime';

    public const UPDATED_AT = null;

    /**
     * ฟิลด์ที่อนุญาตให้บันทึกผ่าน Mass Assignment
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'password',
    ];

    /**
     * ฟิลด์ที่ซ่อนจากการ Serialize
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * แปลงชนิดข้อมูลและ Hash รหัสผ่านอัตโนมัติ
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'create_datetime' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
