<?php
// รวมข้อมูลจาก ZoneModel / ArenaModel / MemberModel (ไม่ยิง SQL เอง ใช้ของเดิมทั้งหมด)
class HomeModel
{
    public static function getData()
    {
        $zones   = ZoneModel::getAll();                 // zone ทั้งหมด
        $arenas  = ArenaModel::getAll();                // arena + zone_name
        $grouped = member::getGrouped();                // [ประเทศ][กีฬา][] = สมาชิก

        // จัดกลุ่ม arena ตาม zone_id (zone ที่ไม่มี arena ก็ยังแสดงด้วยจำนวน 0)
        $arenaByZone = [];
        foreach ($arenas as $a) {
            $arenaByZone[$a['zone_id']][] = $a;
        }
        $zoneTree = [];
        foreach ($zones as $z) {
            $z['arenas'] = $arenaByZone[$z['id']] ?? [];
            $zoneTree[] = $z;
        }

        $memberTotal = 0;
        foreach ($grouped as $sports) {
            foreach ($sports as $rows) {
                $memberTotal += count($rows);
            }
        }

        return [
            'zoneTree'    => $zoneTree,
            'grouped'     => $grouped,
            'zoneTotal'   => count($zones),
            'arenaTotal'  => count($arenas),
            'memberTotal' => $memberTotal,
        ];
    }
}
?>