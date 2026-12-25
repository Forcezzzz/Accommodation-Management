<?php

class Cube {
    public static $precubes = [];
    public static $cubes = [];

    public function __construct(
        public int $zone_id,
        public int $sport_category_id,
        public string $date,
        public int $accommodation_id,
        public int $count_people,
        public int $moveto_zoneid  //เพื่อเอาเลขนี้ไปรวมกับcube zone อื่นเฉพาะตอนนับ

    ) {
        self::$precubes[$this->zone_id][$this->accommodation_id][$this->sport_category_id][$this->date] = $this;
    }
}

// 1. สร้าง Object (ส่ง 5 พารามิเตอร์: zone_id, sport_category_id, date, accommodation_id, count_people)
// new Cube(1, 1, '2026-10-15', 101, 25);
// new Cube(1, 1, '2026-10-15', 102, 10);
// new Cube(2, 2, '2026-10-16', 101, 40);

// // 2. ดึงจำนวนคนของ Zone 'zone-A', กีฬา ID 1, วันที่ 2026-10-15, ที่พัก 101
// $people = Cube::$cubes[1][1]['2026-10-15'][101]->count_people; // ได้ 25

// // 3. ตัวอย่างการดึงค่าแบบปลอดภัย (ป้องกัน Error กรณีไม่มีข้อมูลในพิกัดนั้น)
// $targetCube = Cube::$cubes[1][1]['2026-10-15'][101] ?? null;
// $count = $targetCube?->count_people ?? 0;