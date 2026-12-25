<?php
// ---------- ตัวช่วย ----------
$msgLabels = [
    'added'   => ['Member added successfully', 'green'],
    'updated' => ['Member updated successfully', 'green'],
    'deleted' => ['Member deleted successfully', 'green'],
    'inuse'   => ['Cannot delete: this member is in use by other records', 'red'],
    'dup'     => ['This Passport ID already exists', 'red'],
    'noteam'  => ['No team found for the selected country and sport', 'red'],
    'invalid' => ['Please fill in all fields correctly', 'red'],
];

// ---------- สถานะการค้นหา/กรอง ----------
$q        = trim($_GET['name'] ?? '');
$isFilter = ($q !== '' || ($_GET['country'] ?? '') !== '' || ($_GET['sport'] ?? '') !== '');

function mb_total(array $tree): int
{
    $n = 0;
    foreach ($tree as $rows) {
        $n += count($rows);
    }
    return $n;
}

function mb_date(?string $d): string
{
    return $d ? date('d/m/Y', strtotime($d)) : '-';
}
?>

<!-- ===================== หัวข้อ + ตัวกรอง ===================== -->
<div class="w-full  bg-white rounded-3xl flex flex-col justify-between items-center overflow-hidden">

    <div class="w-full h-20 p-4 bg-blue-600 rounded-t-3xl flex flex-row gap-4 text-white items-center ">

        <h1 class="text-4xl font-bold shrink-0">MEMBER</h1>

        <!-- ช่องค้นหา + ตัวกรอง 2 ช่อง + ปุ่มค้นหา -->
        <form action="index.php" method="get" class="flex-1 min-w-0 gap-2 h-full flex items-center justify-center">
            <input type="hidden" name="controller" value="member">
            <input type="hidden" name="action" value="home">

            <input type="text" name="name" value="<?= htmlspecialchars($q) ?>"
                class="rounded-full px-5 h-2/3 w-full bg-white text-black" placeholder="Search">

            <select name="country" class="rounded-full px-5 h-2/3 w-full bg-white text-black cursor-pointer">
                <option value="">Country</option>
                <?php foreach (($filters['countries'] ?? []) as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= (isset($_GET['country']) && $_GET['country'] == $c['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="sport" class="rounded-full px-5 h-2/3 w-full bg-white text-black cursor-pointer">
                <option value="">Sport</option>
                <?php foreach (($filters['sports'] ?? []) as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= (isset($_GET['sport']) && $_GET['sport'] == $s['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($s['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <div class="flex flex-row h-2/3 px-3 justify-center items-center rounded-full bg-blue-400">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                    stroke="currentColor" class="size-6">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                <input type="submit" value=" search" class=" cursor-pointer ">
            </div>
        </form>

        <div class="flex flex-row gap-2 shrink-0 h-full items-center justify-end ">
            <a onclick="openMemberModal(null)"
                class="flex flex-row gap-2 bg-green-500 px-3 h-2/3 w-32 rounded-full cursor-pointer items-center justify-center text-2xl">
                <p>+ Add</p>
            </a>
        </div>

    </div>

<!-- ===================== รายการสมาชิก ===================== -->
<div class="w-full px-6 py-6 bg-white flex-grow overflow-x-auto flex flex-col gap-4 min-h-[350px]">

    <?php if (isset($msgLabels[$msg ?? ''])): [$text, $color] = $msgLabels[$msg]; ?>
        <div class="rounded-xl px-4 py-2 text-lg <?= $color === 'green' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
            <?= htmlspecialchars($text) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($grouped)): ?>
        <p class="text-gray-500 text-base text-center py-6">No members found</p>
    <?php endif; ?>

    <?php foreach ($grouped as $countryName => $sports):
        $countryTotal = mb_total($sports);
        ?>
        <!-- ===== ชั้น 1: ประเทศ ===== -->
        <details <?= $isFilter ? 'open' : '' ?> class="group rounded-3xl overflow-hidden bg-gray-50 shadow">
            <summary
                class="list-none cursor-pointer bg-blue-700 text-white px-5 py-4 flex items-center justify-between [&::-webkit-details-marker]:hidden">
                <span class="text-2xl font-bold"><?= htmlspecialchars($countryName) ?></span>
                <span class="flex items-center gap-3">
                    <span class="text-sm bg-white/20 rounded-full px-3 py-1"><?= $countryTotal ?> member(s)</span>
                    <span class="transition-transform group-open:rotate-180">▼</span>
                </span>
            </summary>

            <div class="p-4 flex flex-col gap-3">
                <?php foreach ($sports as $sportName => $rows): ?>
                    <!-- ===== ชั้น 2: กีฬา ===== -->
                    <details <?= $isFilter ? 'open' : '' ?> class="group/s rounded-xl overflow-hidden">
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
                                        <th class="py-4 px-6 font-semibold text-lg">role</th>
                                        <th class="py-4 px-6 font-semibold text-lg">name</th>
                                        <th class="py-4 px-6 font-semibold text-lg">lastname</th>
                                        <th class="py-4 px-6 font-semibold text-lg">passportID</th>
                                        <th class="py-4 px-6 font-semibold text-lg">gender</th>
                                        <th class="py-4 px-6 font-semibold text-lg">category</th>
                                        <th class="py-4 px-6 font-semibold text-lg">Date-in</th>
                                        <th class="py-4 px-6 font-semibold text-lg">Date-out</th>
                                        <th class="py-4 px-6 font-semibold text-lg"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 text-center">
                                    <?php foreach ($rows as $r):
                                        // ข้อมูลที่ส่งให้ popup (อ่านผ่าน data-r ใน JS)
                                        $payload = [
                                            'id' => $r['id'],
                                            'passport_id' => $r['passport_id'],
                                            'type' => $r['type'],
                                            'fname' => $r['fname'],
                                            'lname' => $r['lname'],
                                            'gender' => $r['gender'],
                                            'country_id' => $r['country_id'],
                                            'sport_id' => $r['sport_id'],
                                            'date_in' => $r['date_in'],
                                            'date_out' => $r['date_out'],
                                            'category_ids' => $r['category_ids'] ?? [],
                                        ];
                                        ?>
                                        <tr class="hover:bg-gray-50"
                                            data-r="<?= htmlspecialchars(json_encode($payload, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>">
                                            <td class="py-4 px-6 text-gray-700 text-base"><?= htmlspecialchars($r['type'] ?? '-') ?></td>
                                            <td class="py-4 px-6 text-gray-700 text-base"><?= htmlspecialchars($r['fname']) ?></td>
                                            <td class="py-4 px-6 text-gray-700 text-base"><?= htmlspecialchars($r['lname']) ?></td>
                                            <td class="py-4 px-6 text-gray-700 text-base"><?= htmlspecialchars($r['passport_id']) ?></td>
                                            <td class="py-4 px-6 text-gray-700 text-base"><?= htmlspecialchars($r['gender']) ?></td>
                                            <td class="py-4 px-6 text-gray-700 text-base"><?= htmlspecialchars($r['categories'] ?? '-') ?></td>
                                            <td class="py-4 px-6 text-gray-700 text-base"><?= mb_date($r['date_in'] ?? null) ?></td>
                                            <td class="py-4 px-6 text-gray-700 text-base"><?= mb_date($r['date_out'] ?? null) ?></td>
                                            <td class="py-4 px-6 text-gray-700 text-base">
                                                <div class="flex items-center justify-center gap-3">
                                                    <!-- แก้ไข -->
                                                    <a class="text-yellow-700 cursor-pointer"
                                                        onclick="openMemberModal(this.closest('tr'))">
                                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                            stroke-width="1.5" stroke="currentColor" class="size-6">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                                        </svg>
                                                    </a>
                                                    <!-- ลบ -->
                                                    <a class="text-red-700 cursor-pointer"
                                                        onclick="openDeleteModal(this.closest('tr'))">
                                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                            stroke-width="1.5" stroke="currentColor" class="size-6">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                        </svg>
                                                    </a>
                                                </div>
                                            </td>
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

    <div class="w-full h-16 p-4 bg-blue-600 rounded-b-3xl text-white ">
    </div>

</div>

<!-- ===================== Popup เพิ่ม / แก้ไข สมาชิก ===================== -->
<div id="memberModal"
    class="hidden fixed inset-0 bg-black/50 items-center justify-center z-50 p-4">
    <div class="bg-gray-100 rounded-2xl w-full max-w-md max-h-[95vh] overflow-y-auto flex flex-col">

        <div class="bg-blue-600 w-full h-14 rounded-t-2xl shrink-0">
            <p id="mbTitle" class="flex flex-row p-4 items-center justify-center font-bold text-2xl text-white"></p>
        </div>

        <form id="mbForm" action="index.php?controller=member&action=newMember" method="post"
            class="p-6 flex flex-col gap-3 text-base">
            <input type="hidden" name="id" id="mbId">
            <!-- ตัวกรองเดิม เพื่อกลับมาหน้าเดิมหลังบันทึก -->
            <input type="hidden" name="f_name" value="<?= htmlspecialchars($_GET['name'] ?? '') ?>">
            <input type="hidden" name="f_country" value="<?= htmlspecialchars($_GET['country'] ?? '') ?>">
            <input type="hidden" name="f_sport" value="<?= htmlspecialchars($_GET['sport'] ?? '') ?>">

            <select name="type" id="mbType" required
                class="rounded-full px-4 h-11 w-full bg-white text-black focus:outline-none cursor-pointer">
                <option value="">select member type</option>
                <option value="athlete">athlete</option>
                <option value="staff">staff</option>
                <option value="official">official</option>
            </select>

            <div class="grid grid-cols-2 gap-3">
                <input type="text" name="fname" id="mbFname" placeholder="name" required maxlength="100"
                    class="rounded-full px-4 h-11 w-full bg-white text-black focus:outline-none">
                <input type="text" name="lname" id="mbLname" placeholder="lastname" required maxlength="100"
                    class="rounded-full px-4 h-11 w-full bg-white text-black focus:outline-none">
            </div>

            <input type="text" name="passport_id" id="mbPassport" placeholder="passportID" required maxlength="50"
                class="rounded-full px-4 h-11 w-full bg-white text-black focus:outline-none">

            <select name="gender" id="mbGender" required
                class="rounded-full px-4 h-11 w-full bg-white text-black focus:outline-none cursor-pointer">
                <option value="">select gender</option>
                <option value="male">male</option>
                <option value="female">female</option>
            </select>

            <select name="country_id" id="mbCountry" required
                class="rounded-full px-4 h-11 w-full bg-white text-black focus:outline-none cursor-pointer">
                <option value="">select country</option>
                <?php foreach (($filters['countries'] ?? []) as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="sport_id" id="mbSport" required
                class="rounded-full px-4 h-11 w-full bg-white text-black focus:outline-none cursor-pointer">
                <option value="">select sport</option>
                <?php foreach (($filters['sports'] ?? []) as $s): ?>
                    <option value="<?= (int) $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                <?php endforeach; ?>
            </select>

            <!-- category ของกีฬาที่เลือก (เลือกได้หลายอัน) -->
            <div id="mbCategories" class="rounded-3xl px-4 py-2 w-full bg-white text-black flex flex-wrap gap-x-5 gap-y-2">
                <span id="mbCatHint" class="text-gray-500 text-base">select sport to choose category</span>
                <?php foreach (($filters['categories'] ?? []) as $cat): ?>
                    <label data-sport="<?= (int) $cat['sport_id'] ?>" class="hidden items-center gap-2 text-base cursor-pointer">
                        <input type="checkbox" name="category_ids[]" value="<?= (int) $cat['id'] ?>">
                        <?= htmlspecialchars($cat['name']) ?>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <label class="flex flex-col text-sm text-gray-500 gap-1 pl-3">Date-in
                    <input type="date" name="date_in" id="mbIn"
                        class="rounded-full px-4 h-11 w-full bg-white text-black focus:outline-none">
                </label>
                <label class="flex flex-col text-sm text-gray-500 gap-1 pl-3">Date-out
                    <input type="date" name="date_out" id="mbOut"
                        class="rounded-full px-4 h-11 w-full bg-white text-black focus:outline-none">
                </label>
            </div>

            <div class="bg-gray-200 -mx-6 -mb-6 mt-3 flex flex-row p-4 rounded-b-2xl items-center justify-end gap-2">
                <button type="button" onclick="closeMemberModal()" class="px-3 h-11 rounded-2xl cursor-pointer">Cancel</button>
                <input type="submit" id="mbSubmit" value="Add"
                    class="bg-blue-600 px-3 h-11 w-28 rounded-2xl text-lg text-white cursor-pointer" />
            </div>
        </form>

    </div>
</div>

<!-- ===================== Popup ลบสมาชิก ===================== -->
<div id="deleteModal" class="hidden fixed inset-0 bg-black/50 items-center justify-center z-50 p-4">
    <div class="bg-gray-100 rounded-2xl w-full max-w-lg">
        <form action="index.php?controller=member&action=deleteMember" method="post"
            class="flex flex-col items-center justify-center">
            <input type="hidden" name="id" id="deleteId">
            <input type="hidden" name="f_name" value="<?= htmlspecialchars($_GET['name'] ?? '') ?>">
            <input type="hidden" name="f_country" value="<?= htmlspecialchars($_GET['country'] ?? '') ?>">
            <input type="hidden" name="f_sport" value="<?= htmlspecialchars($_GET['sport'] ?? '') ?>">
            <div class="bg-red-500 w-full h-20 rounded-t-2xl">
                <p class="flex flex-row p-4 items-center justify-center font-bold text-4xl text-white">Delete</p>
            </div>
            <div class="w-full p-10">
                <p class="text-2xl font-bold">Are you sure you want to delete?</p>
                <p class="flex flex-row p-4 items-center justify-start w-full">Name</p>
                <input type="text" id="deleteName" readonly
                    class="rounded-full px-6 h-16 w-full bg-white text-black" placeholder="Name">
                <p class="flex flex-row p-4 items-center justify-start w-full">Passport ID</p>
                <input type="text" id="deletePassport" readonly
                    class="rounded-full px-6 h-16 w-full bg-white text-black" placeholder="Passport ID">
            </div>
            <div class="bg-gray-200 flex flex-row p-4 w-full rounded-b-2xl items-center justify-end gap-2">
                <button type="button" onclick="closeDeleteModal()" class="px-3 h-16 rounded-2xl cursor-pointer">Cancel</button>
                <input type="submit" value="Confirm ! "
                    class="bg-red-500 px-3 h-16 w-32 rounded-2xl text-2xl text-white cursor-pointer" />
            </div>
        </form>
    </div>
</div>

<script>
    const mbModal = document.getElementById('memberModal');
    const mbForm = document.getElementById('mbForm');
    const setVal = (id, v) => { document.getElementById(id).value = (v === null || v === undefined) ? '' : v; };

    // tr = แถวที่คลิก (แก้ไข) | null = เพิ่มใหม่
    function openMemberModal(tr) {
        const isEdit = !!tr;
        const r = isEdit ? JSON.parse(tr.dataset.r) : {};

        document.getElementById('mbTitle').textContent = isEdit ? 'Edit' : 'Add Member';
        document.getElementById('mbSubmit').value = isEdit ? 'Edit' : 'Add';
        mbForm.action = 'index.php?controller=member&action=' + (isEdit ? 'editMember' : 'newMember');

        setVal('mbId', r.id);
        setVal('mbType', r.type);
        setVal('mbFname', r.fname);
        setVal('mbLname', r.lname);
        setVal('mbPassport', r.passport_id);
        setVal('mbGender', r.gender);
        setVal('mbCountry', r.country_id);
        setVal('mbSport', r.sport_id);
        const ids = (r.category_ids || []).map(String);
        document.querySelectorAll('#mbCategories input').forEach(cb => { cb.checked = ids.includes(cb.value); });
        filterCategories();
        setVal('mbIn', r.date_in);
        setVal('mbOut', r.date_out);

        mbModal.classList.remove('hidden');
        mbModal.classList.add('flex');
    }

    // แสดงเฉพาะ category ของกีฬาที่เลือก
    function filterCategories() {
        const sport = document.getElementById('mbSport').value;
        let any = false;
        document.querySelectorAll('#mbCategories label').forEach(l => {
            const match = l.dataset.sport === sport;
            l.classList.toggle('hidden', !match);
            l.classList.toggle('flex', match);
            if (!match) l.querySelector('input').checked = false;
            if (match) any = true;
        });
        document.getElementById('mbCatHint').classList.toggle('hidden', any);
    }
    document.getElementById('mbSport').addEventListener('change', filterCategories);

    function closeMemberModal() {
        mbModal.classList.add('hidden');
        mbModal.classList.remove('flex');
    }

    // popup ลบ
    const delModal = document.getElementById('deleteModal');
    function openDeleteModal(tr) {
        const r = JSON.parse(tr.dataset.r);
        setVal('deleteId', r.id);
        setVal('deleteName', r.fname + ' ' + r.lname);
        setVal('deletePassport', r.passport_id);
        delModal.classList.remove('hidden');
        delModal.classList.add('flex');
    }
    function closeDeleteModal() {
        delModal.classList.add('hidden');
        delModal.classList.remove('flex');
    }

    // ปิด popup เมื่อคลิกนอกกล่อง หรือกด Esc
    mbModal.addEventListener('click', e => { if (e.target === mbModal) closeMemberModal(); });
    delModal.addEventListener('click', e => { if (e.target === delModal) closeDeleteModal(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeMemberModal(); closeDeleteModal(); } });
</script>