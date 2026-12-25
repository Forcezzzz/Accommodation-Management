<?php
// ตัวช่วย (ใส่ function_exists กันชนกับ member.php)
if (!function_exists('hm_date')) {
    function hm_date(?string $d): string { return $d ? date('d/m/Y', strtotime($d)) : '-'; }
}
if (!function_exists('hm_total')) {
    function hm_total(array $tree): int { $n = 0; foreach ($tree as $rows) { $n += count($rows); } return $n; }
}
if (!function_exists('hm_has')) {
    // true ถ้า $text มีคำค้นอยู่ (ไม่สนตัวพิมพ์เล็ก/ใหญ่ รองรับภาษาไทย)
    function hm_has($text, string $q): bool { return mb_stripos((string) $text, $q) !== false; }
}

// ===== ค่าที่ส่งมาจากแถบค้นหา =====
$q        = trim($_GET['name'] ?? '');
$fCountry = $_GET['country'] ?? '';
$fSport   = $_GET['sport'] ?? '';
$isFilter = ($q !== '' || $fCountry !== '' || $fSport !== '');

// ===== ตัวเลือก dropdown (ทำก่อนกรอง) =====
$countryOptions = array_keys($grouped);
sort($countryOptions);

// รายชื่อกีฬาทั้งหมดจากตาราง sports (ถ้าดึงไม่ได้ ใช้จากข้อมูลสมาชิกแทน)
$sportOptions = [];
foreach (member::getFilters()['sports'] as $s) { $sportOptions[] = $s['name']; }
if (empty($sportOptions)) {
    foreach ($grouped as $sports) { foreach (array_keys($sports) as $sn) { $sportOptions[$sn] = $sn; } }
    $sportOptions = array_values($sportOptions);
}

// ===== กรอง MEMBER (ประเทศ + ประเภท + ข้อความ) =====
if ($isFilter) {
    $filtered = [];
    foreach ($grouped as $countryName => $sports) {
        if ($fCountry !== '' && $countryName !== $fCountry) continue;

        foreach ($sports as $sportName => $rows) {
            if ($fSport !== '' && $sportName !== $fSport) continue;

            foreach ($rows as $r) {
                $type = $r['type'] ?? '-';

                if ($q !== '') {
                    $hay = [$countryName, $sportName, $type, $r['fname'] ?? '', $r['lname'] ?? '',
                            $r['passport_id'] ?? '', $r['gender'] ?? ''];
                    $hit = false;
                    foreach ($hay as $h) { if (hm_has($h, $q)) { $hit = true; break; } }
                    if (!$hit) continue;
                }
                $filtered[$countryName][$sportName][] = $r;
            }
        }
    }
    $grouped = $filtered;
}

// ===== กรอง ZONE/ARENA (ใช้เฉพาะข้อความ) =====
if ($q !== '') {
    $zf = [];
    foreach ($zoneTree as $z) {
        if (hm_has($z['name'], $q) || hm_has($z['detail'] ?? '', $q)) {
            $zf[] = $z; // ชื่อ zone ตรง → โชว์ arena ทั้งหมด
            continue;
        }
        $z['arenas'] = array_values(array_filter($z['arenas'], function ($a) use ($q) {
            return hm_has($a['name'], $q) || hm_has($a['detail'], $q)
                || hm_has($a['lng'], $q) || hm_has($a['lat'], $q);
        }));
        if (!empty($z['arenas'])) $zf[] = $z;
    }
    $zoneTree = $zf;
}

// กล่องที่ต้องกางอัตโนมัติ
$openZone   = ($q !== '') ? 'open' : '';
$openMember = $isFilter ? 'open' : '';
?>

<div class="w-full bg-white rounded-3xl flex flex-col justify-between items-center overflow-hidden">

    <!-- ===================== หัวข้อ + ค้นหา ===================== -->
    <div class="w-full h-20 p-4 bg-blue-600 rounded-t-3xl flex flex-row gap-4 text-white items-center">
        <h1 class="text-4xl font-bold">HOME</h1>

        <form action="index.php" method="get" class="w-3/4 gap-2 h-full flex items-center justify-center">
            <input type="hidden" name="controller" value="pages">
            <input type="hidden" name="action" value="home">

            <input type="text" name="name" value="<?= htmlspecialchars($q) ?>"
                class="rounded-full px-5 h-2/3 w-full bg-white text-black" placeholder="Search">

            <select name="country" class="rounded-full px-4 h-2/3 bg-white text-black">
                <option value="">country</option>
                <?php foreach ($countryOptions as $c): ?>
                    <option value="<?= htmlspecialchars($c) ?>" <?= $fCountry === $c ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="sport" class="rounded-full px-4 h-2/3 bg-white text-black">
                <option value="">sport</option>
                <?php foreach ($sportOptions as $sp): ?>
                    <option value="<?= htmlspecialchars($sp) ?>" <?= $fSport === $sp ? 'selected' : '' ?>>
                        <?= htmlspecialchars($sp) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <div class="flex flex-row h-2/3 px-3 justify-center items-center rounded-full bg-blue-400">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                    stroke="currentColor" class="size-6">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                <input type="submit" value=" search" class="cursor-pointer">
            </div>
        </form>
    </div>

    <div class="w-full px-6 py-6 bg-white flex-grow overflow-x-auto flex flex-col gap-4 min-h-[350px]">

        <!-- ===== ตัวเลขรวมทั้ง 3 หน้า ===== -->
        <div class="grid grid-cols-3 gap-4">
            <div class="rounded-3xl bg-blue-700 text-white px-5 py-4 shadow">
                <p class="text-sm opacity-80">ZONE</p>
                <p class="text-4xl font-bold"><?= (int) $zoneTotal ?></p>
            </div>
            <div class="rounded-3xl bg-gradient-to-r from-blue-700 to-cyan-500 text-white px-5 py-4 shadow">
                <p class="text-sm opacity-80">ARENA</p>
                <p class="text-4xl font-bold"><?= (int) $arenaTotal ?></p>
            </div>
            <div class="rounded-3xl bg-blue-600 text-white px-5 py-4 shadow">
                <p class="text-sm opacity-80">MEMBER</p>
                <p class="text-4xl font-bold"><?= (int) $memberTotal ?></p>
            </div>
        </div>

        <!-- ===================== ZONE → ARENA ===================== -->
        <h2 class="text-2xl font-bold text-blue-900 mt-2">Zone &amp; Arena</h2>

        <?php if (empty($zoneTree)): ?>
            <p class="text-gray-500 text-base text-center py-6"><?= $q !== '' ? 'No results found' : 'No zone data yet' ?></p>
        <?php endif; ?>

        <?php foreach ($zoneTree as $z): ?>
            <!-- ชั้น 1: Zone -->
            <details <?= $openZone ?> class="group rounded-3xl overflow-hidden bg-gray-50 shadow">
                <summary
                    class="list-none cursor-pointer bg-blue-700 text-white px-5 py-4 flex items-center justify-between [&::-webkit-details-marker]:hidden">
                    <span class="text-2xl font-bold"><?= htmlspecialchars($z['name']) ?></span>
                    <span class="flex items-center gap-3">
                        <span class="text-sm bg-white/20 rounded-full px-3 py-1"><?= count($z['arenas']) ?> arena(s)</span>
                        <span class="transition-transform group-open:rotate-180">▼</span>
                    </span>
                </summary>

                <div class="p-4 flex flex-col gap-3">
                    <?php if (!empty($z['detail'])): ?>
                        <p class="text-gray-600 text-base px-2"><?= htmlspecialchars($z['detail']) ?></p>
                    <?php endif; ?>

                    <?php if (empty($z['arenas'])): ?>
                        <p class="text-gray-500 text-base text-center py-3">No arenas in this zone yet</p>
                    <?php else: ?>
                        <div class="overflow-x-auto bg-white rounded-xl">
                            <table class="w-full border-collapse">
                                <thead>
                                    <tr class="bg-blue-100 text-blue-900 text-center">
                                        <th class="py-3 px-6 font-semibold text-lg">name</th>
                                        <th class="py-3 px-6 font-semibold text-lg">detail</th>
                                        <th class="py-3 px-6 font-semibold text-lg">lng</th>
                                        <th class="py-3 px-6 font-semibold text-lg">lat</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 text-center">
                                    <?php foreach ($z['arenas'] as $a): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="py-3 px-6 text-gray-700 text-base font-medium"><?= htmlspecialchars($a['name']) ?></td>
                                            <td class="py-3 px-6 text-gray-700 text-base"><?= htmlspecialchars($a['detail']) ?></td>
                                            <td class="py-3 px-6 text-gray-700 text-base"><?= htmlspecialchars($a['lng']) ?></td>
                                            <td class="py-3 px-6 text-gray-700 text-base"><?= htmlspecialchars($a['lat']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </details>
        <?php endforeach; ?>

        <!-- ===================== MEMBER (ประเทศ → กีฬา) ===================== -->
        <h2 class="text-2xl font-bold text-blue-900 mt-4">Member</h2>

        <?php if (empty($grouped)): ?>
            <p class="text-gray-500 text-base text-center py-6">No members found</p>
        <?php endif; ?>

        <?php foreach ($grouped as $countryName => $sports): ?>
            <!-- ชั้น 1: ประเทศ -->
            <details <?= $openMember ?> class="group rounded-3xl overflow-hidden bg-gray-50 shadow">
                <summary
                    class="list-none cursor-pointer bg-blue-700 text-white px-5 py-4 flex items-center justify-between [&::-webkit-details-marker]:hidden">
                    <span class="text-2xl font-bold"><?= htmlspecialchars($countryName) ?></span>
                    <span class="flex items-center gap-3">
                        <span class="text-sm bg-white/20 rounded-full px-3 py-1"><?= hm_total($sports) ?> member(s)</span>
                        <span class="transition-transform group-open:rotate-180">▼</span>
                    </span>
                </summary>

                <div class="p-4 flex flex-col gap-3">
                    <?php foreach ($sports as $sportName => $rows): ?>
                        <!-- ชั้น 2: กีฬา -->
                        <details <?= $openMember ?> class="group/s rounded-xl overflow-hidden">
                            <summary
                                class="list-none cursor-pointer bg-gradient-to-r from-blue-700 to-cyan-500 text-white px-4 py-2 flex items-center justify-between [&::-webkit-details-marker]:hidden">
                                <span class="text-xl font-bold"><?= htmlspecialchars($sportName) ?></span>
                                <span class="flex items-center gap-3 text-sm">
                                    <?= count($rows) ?> member(s)
                                    <span class="transition-transform group-open/s:rotate-180">▼</span>
                                </span>
                            </summary>

                            <div class="overflow-x-auto bg-white">
                                <table class="w-full border-collapse">
                                    <thead>
                                        <tr class="bg-blue-100 text-blue-900 text-center">
                                            <th class="py-3 px-6 font-semibold text-lg">role</th>
                                            <th class="py-3 px-6 font-semibold text-lg">name</th>
                                            <th class="py-3 px-6 font-semibold text-lg">lastname</th>
                                            <th class="py-3 px-6 font-semibold text-lg">passportID</th>
                                            <th class="py-3 px-6 font-semibold text-lg">gender</th>
                                            <th class="py-3 px-6 font-semibold text-lg">Date-in</th>
                                            <th class="py-3 px-6 font-semibold text-lg">Date-out</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 text-center">
                                        <?php foreach ($rows as $r): ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="py-3 px-6 text-gray-700 text-base"><?= htmlspecialchars($r['type'] ?? '-') ?></td>
                                                <td class="py-3 px-6 text-gray-700 text-base"><?= htmlspecialchars($r['fname']) ?></td>
                                                <td class="py-3 px-6 text-gray-700 text-base"><?= htmlspecialchars($r['lname']) ?></td>
                                                <td class="py-3 px-6 text-gray-700 text-base"><?= htmlspecialchars($r['passport_id']) ?></td>
                                                <td class="py-3 px-6 text-gray-700 text-base"><?= htmlspecialchars($r['gender']) ?></td>
                                                <td class="py-3 px-6 text-gray-700 text-base"><?= hm_date($r['date_in'] ?? null) ?></td>
                                                <td class="py-3 px-6 text-gray-700 text-base"><?= hm_date($r['date_out'] ?? null) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php endforeach; ?>

    </div>

    <div class="w-full h-16 p-4 bg-blue-600 rounded-b-3xl text-white"></div>
</div>