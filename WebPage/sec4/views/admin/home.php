<?php
// ---------- Helpers ----------
$typeLabels = [
    'replace_member' => 'Request switch member',
    'add_member' => 'Request add member',
    'extend_stay' => 'Request stay extension',
];

// Filter by request type (if chosen from the dropdown at the top right)
$onlyType = $_GET['type'] ?? '';
if (isset($typeLabels[$onlyType])) {
    $typeLabels = [$onlyType => $typeLabels[$onlyType]];
}

function rf_total(array $tree): int
{
    $n = 0;
    foreach ($tree as $country) {
        foreach ($country as $rows) {
            $n += count($rows);
        }
    }
    return $n;
}

function rf_date(?string $d): string
{
    return $d ? date('d/m/Y', strtotime($d)) : '-';
}
?>

<!-- ===================== Title + filters ===================== -->
<div class="flex flex-col gap-3 items-center justify-center">
    <div class="w-full max-w-4xl"><?php sec4_flash(); ?></div>
    <div class="flex flex-col w-full max-w-[900px] rounded-2xl bg-white items-center justify-center">
        <div
            class="w-full text-white h-20 bg-blue-600 px-5 rounded-t-2xl flex flex-row items-center justify-between gap-4">

            <h1 class="font-bold text-3xl whitespace-nowrap">Admin</h1>

            <!-- Right side: 3 filters -->
            <form action="index.php" method="get" class="flex flex-row gap-2 h-full items-center justify-end flex-wrap">
                <input type="hidden" name="controller" value="admin">
                <input type="hidden" name="action" value="home">

                <select name="type" onchange="this.form.submit()"
                    class="rounded-full px-4 h-2/3 bg-white text-gray-500 text-base focus:outline-none cursor-pointer">
                    <option value="">requestForm</option>
                    <option value="replace_member" <?= (($_GET['type'] ?? '') === 'replace_member') ? 'selected' : '' ?>>
                        Request switch member</option>
                    <option value="add_member" <?= (($_GET['type'] ?? '') === 'add_member') ? 'selected' : '' ?>>Request
                        add member</option>
                    <option value="extend_stay" <?= (($_GET['type'] ?? '') === 'extend_stay') ? 'selected' : '' ?>>Request
                        stay extension</option>
                </select>

                <select name="country" onchange="this.form.submit()"
                    class="rounded-full w-36 px-6 h-2/3 bg-white text-gray-500 text-base focus:outline-none cursor-pointer">
                    <option value="">Country</option>
                    <?php foreach (($filters['countries'] ?? []) as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (isset($_GET['country']) && $_GET['country'] == $c['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="sport" onchange="this.form.submit()"
                    class="rounded-full w-36 px-6 h-2/3 bg-white text-gray-500 text-base focus:outline-none cursor-pointer">
                    <option value="">Sport</option>
                    <?php foreach (($filters['sports'] ?? []) as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= (isset($_GET['sport']) && $_GET['sport'] == $s['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
    </div>
</div>

<!-- ===================== Request list (view only) ===================== -->
<div class="flex flex-col gap-4 w-full max-w-[900px] mx-auto p-4 bg-white rounded-b-2xl min-h-[350px]">

    <?php foreach ($typeLabels as $typeKey => $typeLabel):
        $tree = $grouped[$typeKey] ?? [];
        ?>
        <!-- ===== Level 1: Request type ===== -->
        <details class="group rounded-3xl overflow-hidden bg-gray-50 shadow">
            <summary
                class="list-none cursor-pointer bg-blue-700 text-white px-5 py-4 flex items-center justify-between [&::-webkit-details-marker]:hidden">
                <span class="text-2xl font-bold"><?= htmlspecialchars($typeLabel) ?></span>
                <span class="flex items-center gap-3">
                    <span class="text-sm bg-white/20 rounded-full px-3 py-1"><?= rf_total($tree) ?> requests</span>
                    <span class="transition-transform group-open:rotate-180">▼</span>
                </span>
            </summary>

            <div class="p-4 flex flex-col gap-3">
                <?php if (empty($tree)): ?>
                    <p class="text-gray-400 text-center py-6">No requests</p>
                <?php endif; ?>

                <?php foreach ($tree as $countryName => $sports):
                    $countryTotal = 0;
                    foreach ($sports as $rows) {
                        $countryTotal += count($rows);
                    }
                    ?>
                    <!-- ===== Level 2: Country ===== -->
                    <details class="group/c rounded-xl overflow-hidden">
                        <summary
                            class="list-none cursor-pointer bg-gradient-to-r from-blue-700 to-cyan-500 text-white px-4 py-2 flex items-center justify-between [&::-webkit-details-marker]:hidden">
                            <span class="text-xl font-bold"><?= htmlspecialchars($countryName) ?></span>
                            <span class="flex items-center gap-3 text-sm">
                                <?= $countryTotal ?> people
                                <span class="transition-transform group-open/c:rotate-180">▼</span>
                            </span>
                        </summary>

                        <?php foreach ($sports as $sportName => $rows): ?>
                            <!-- ===== Level 3: Sport ===== -->
                            <details class="group/s">
                                <summary
                                    class="list-none cursor-pointer bg-cyan-100 text-blue-700 px-4 py-1.5 flex items-center justify-between [&::-webkit-details-marker]:hidden">
                                    <span class="font-bold text-xl"><?= htmlspecialchars($sportName) ?></span>
                                    <span class="flex items-center gap-3 text-sm">
                                        <?= count($rows) ?> people
                                        <span class="transition-transform group-open/s:rotate-180">▼</span>
                                    </span>
                                </summary>

                                <div class="overflow-x-auto bg-white">
                                    <table class="w-full text-lg text-center">
                                        <thead>
                                            <tr class="text-blue-700 border-b">
                                                <th class="py-2 px-2">member</th>
                                                <th class="py-2 px-2">name</th>
                                                <th class="py-2 px-2">lastname</th>
                                                <th class="py-2 px-2">passportID</th>
                                                <th class="py-2 px-2">Date-in</th>
                                                <th class="py-2 px-2">Date-out</th>
                                                <th class="py-2 px-2">status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($rows as $r):
                                                // Data sent to the popup (read through data-r in JS)
                                                $payload = [
                                                    'id' => $r['id'] ?? null,
                                                    'type' => $typeKey,
                                                    'typeLabel' => $typeLabel,
                                                    'country' => $countryName,
                                                    'sport' => $sportName,
                                                    'member_type' => $r['member_type'] ?? null,
                                                    'fname' => $r['fname'] ?? '',
                                                    'lname' => $r['lname'] ?? '',
                                                    'old_fname' => $r['old_fname'] ?? null,
                                                    'old_lname' => $r['old_lname'] ?? null,
                                                    'passport_id' => $r['passport_id'] ?? null,
                                                    'date_in' => $r['date_in'] ?? null,
                                                    'date_out' => $r['date_out'] ?? null,
                                                    'status' => $r['status'] ?? 'pending',
                                                    'hotel' => $r['hotel'] ?? null,
                                                    'housing_note' => $r['housing_note'] ?? null,
                                                    'info' => $r['info'] ?? null,
                                                ];
                                                ?>
                                                <tr class="border-b last:border-0 cursor-pointer hover:bg-blue-50"
                                                    data-r="<?= htmlspecialchars(json_encode($payload, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>"
                                                    onclick="openRequestModal(this)">
                                                    <td class="py-2 px-2"><?= htmlspecialchars($r['member_type'] ?? '-') ?></td>
                                                    <td class="py-2 px-2">
                                                        <?= htmlspecialchars($r['fname']) ?>
                                                        <?php if (!empty($r['old_fname'])): ?>
                                                            <div class="text-xs text-gray-400 line-through">
                                                                <?= htmlspecialchars($r['old_fname']) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="py-2 px-2">
                                                        <?= htmlspecialchars($r['lname']) ?>
                                                        <?php if (!empty($r['old_lname'])): ?>
                                                            <div class="text-xs text-gray-400 line-through">
                                                                <?= htmlspecialchars($r['old_lname']) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="py-2 px-2"><?= htmlspecialchars($r['passport_id'] ?? '-') ?></td>
                                                    <td class="py-2 px-2"><?= rf_date($r['date_in'] ?? null) ?></td>
                                                    <td class="py-2 px-2"><?= rf_date($r['date_out'] ?? null) ?></td>
                                                    <td class="py-2 px-2">
                                                        <?php $stt = $r['status'] ?? 'pending'; ?>
<?php if ($stt === 'approved'): ?>
    <span class="bg-green-100 text-green-700 rounded-full px-3 py-0.5 text-lg underline">Approved</span>
<?php elseif ($stt === 'rejected'): ?>
    <span class="bg-red-100 text-red-700 rounded-full px-3 py-0.5 text-lg underline">Rejected</span>
<?php else: ?>
    <span class="bg-yellow-100 text-yellow-700 rounded-full px-3 py-0.5 text-lg underline">Pending</span>
<?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        <?php endforeach; ?>
                    </details>
                <?php endforeach; ?>
            </div>
        </details>
    <?php endforeach; ?>

</div>

<!-- ===================== Details popup + Approve ===================== -->
<div id="requestDetailModal"
    class="hidden fixed inset-0 bg-black/40 backdrop-blur-sm items-center justify-center z-50 p-4">
    <div class="bg-white rounded-3xl shadow-2xl w-2/3 max-w-[420px] overflow-hidden flex flex-col">

        <div class="bg-blue-600 text-white px-6 py-4 flex items-center justify-between gap-3">
            <h2 id="rdTitle" class="text-4xl font-bold"></h2>
            <span id="rdStatus" class="text-xs rounded-full px-3 py-1 whitespace-nowrap"></span>
        </div>

        <dl class="p-6 grid grid-cols-3 gap-y-2 text-xl">
            <dt class="text-gray-400">Country</dt>
            <dd id="rdCountry" class="col-span-2"></dd>
            <dt class="text-gray-400">Sport</dt>
            <dd id="rdSport" class="col-span-2"></dd>
            <dt class="text-gray-400">Member</dt>
            <dd id="rdMember" class="col-span-2"></dd>
            <dt class="text-gray-400">Name</dt>
            <dd id="rdName" class="col-span-2"></dd>
            <dt class="text-gray-400">Passport ID</dt>
            <dd id="rdPassport" class="col-span-2"></dd>
            <dt class="text-gray-400">Date-in</dt>
            <dd id="rdIn" class="col-span-2"></dd>
            <dt id="rdOutLabel" class="text-gray-400">Date-out</dt>
            <dd id="rdOut" class="col-span-2"></dd>
            <dt class="text-gray-400">Hotel</dt>
            <dd id="rdHotel" class="col-span-2"></dd>
        </dl>

        <!-- Housing info to help with approval (team size / current hotel / what will happen) -->
        <div id="rdInfoBox" class="hidden mx-6 mb-4 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
            <div class="font-semibold mb-1" id="rdInfoTitle">Housing info</div>
            <ul id="rdInfo" class="flex flex-col gap-1"></ul>
        </div>

        <form action="index.php?controller=admin&action=approve" method="post"
            class="bg-gray-100 px-6 py-4 flex flex-col gap-3 border-t border-gray-100">
            <input type="hidden" name="id" id="rdId">
            <input type="hidden" name="type" value="<?= htmlspecialchars($_GET['type'] ?? '') ?>">
            <input type="hidden" name="country" value="<?= htmlspecialchars($_GET['country'] ?? '') ?>">
            <input type="hidden" name="sport" value="<?= htmlspecialchars($_GET['sport'] ?? '') ?>">

            <select name="admin_id" id="rdAdmin" required
                class="w-full border border-gray-300 rounded-xl p-2.5 text-gray-700 text-xl focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
                <option value="">select admin</option>
                <?php if (empty($admins)): ?>
                    <option value="" disabled>No admins found in the database</option>
                <?php endif; ?>
                <?php foreach (($admins ?? []) as $a): ?>
                    <option value="<?= (int) $a['id'] ?>"><?= htmlspecialchars($a['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <!-- Choose the hotel to stay at: shows free spots in the requested dates (current hotel → same zone → other zones) -->
            <div id="rdHotelWrap" class="hidden flex flex-col gap-1">
                <label id="rdHotelLabel" class="text-sm text-gray-600">Hotel to stay at (the number is the fewest free spots during the requested dates)</label>
                <select name="accommodation_id" id="rdHotelSel" onchange="showHotelHint()"
                    class="w-full border border-gray-300 rounded-xl p-2.5 text-gray-700 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
                </select>
                <span id="rdHotelHint" class="text-xs text-gray-500"></span>
            </div>
            <div class="flex items-center justify-end gap-4">
                <!-- Pending only: delete (posts the same form to the delete action, skipping validation) -->
                <button type="submit" id="rdReject" formaction="index.php?controller=admin&action=reject" formnovalidate
    onclick="return confirmReject()"
    class="mr-auto bg-red-600 hover:bg-red-700 text-white font-medium px-5 py-2.5 rounded-xl shadow-md transition cursor-pointer text-lg">
    Reject
</button>
                <button type="button" id="rdEdit" onclick="openEditModal()"
                    class="bg-amber-500 hover:bg-amber-600 text-white font-medium px-5 py-2.5 rounded-xl shadow-md transition cursor-pointer text-lg">
                    Edit
                </button>
                <button type="button" onclick="closeRequestModal()"
                    class="text-gray-800 font-medium text-lg hover:underline cursor-pointer">Close</button>
                <button type="submit" id="rdApprove"
                    class="bg-green-600 hover:bg-green-700 text-white font-medium px-8 py-2.5 rounded-xl shadow-md transition cursor-pointer text-lg">
                    Approve
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ===================== Edit popup ===================== -->
<div id="requestEditModal"
    class="hidden fixed inset-0 bg-black/40 backdrop-blur-sm items-center justify-center z-[60] p-4">
    <div class="bg-white rounded-3xl shadow-2xl w-2/3 max-w-[420px] overflow-hidden flex flex-col">

        <div class="bg-amber-500 text-white px-6 py-4">
            <h2 id="reTitle" class="text-3xl font-bold">Edit request</h2>
        </div>

        <form action="index.php?controller=admin&action=edit" method="post" class="flex flex-col">
            <input type="hidden" name="id" id="reId">
            <input type="hidden" name="type" value="<?= htmlspecialchars($_GET['type'] ?? '') ?>">
            <input type="hidden" name="country" value="<?= htmlspecialchars($_GET['country'] ?? '') ?>">
            <input type="hidden" name="sport" value="<?= htmlspecialchars($_GET['sport'] ?? '') ?>">

            <div class="p-6 grid grid-cols-3 gap-y-3 gap-x-2 text-xl items-center">
                <label class="text-gray-400 reName">Name</label>
                <input type="text" name="fname" id="reFname" class="reName col-span-2 border border-gray-300 rounded-xl p-2 text-lg focus:outline-none focus:ring-2 focus:ring-amber-500">
                <label class="text-gray-400 reName">Lastname</label>
                <input type="text" name="lname" id="reLname" class="reName col-span-2 border border-gray-300 rounded-xl p-2 text-lg focus:outline-none focus:ring-2 focus:ring-amber-500">
                <label class="text-gray-400 reName">Passport ID</label>
                <input type="text" name="passport_id" id="rePassport" class="reName col-span-2 border border-gray-300 rounded-xl p-2 text-lg focus:outline-none focus:ring-2 focus:ring-amber-500">
                <label class="text-gray-400 reRole">Role</label>
                <input type="text" name="role" id="reRole" class="reRole col-span-2 border border-gray-300 rounded-xl p-2 text-lg focus:outline-none focus:ring-2 focus:ring-amber-500">
                <label class="text-gray-400 reDateIn">Date-in</label>
                <input type="date" name="date_in" id="reIn" class="reDateIn col-span-2 border border-gray-300 rounded-xl p-2 text-lg focus:outline-none focus:ring-2 focus:ring-amber-500">
                <label id="reOutLabel" class="text-gray-400">Date-out</label>
                <input type="date" name="date_out" id="reOut" class="col-span-2 border border-gray-300 rounded-xl p-2 text-lg focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>

            <div class="bg-gray-100 px-6 py-4 flex items-center justify-end gap-4 border-t border-gray-100">
                <button type="button" onclick="closeEditModal()"
                    class="text-gray-800 font-medium text-lg hover:underline cursor-pointer">Cancel</button>
                <button type="submit"
                    class="bg-amber-500 hover:bg-amber-600 text-white font-medium px-8 py-2.5 rounded-xl shadow-md transition cursor-pointer text-lg">
                    Save
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const rdModal = document.getElementById('requestDetailModal');
    const reModal = document.getElementById('requestEditModal');
    let currentReq = null; // request currently shown in the details popup
    const fmtDate = d => d ? d.split('-').reverse().join('/') : '-';
    const setText = (id, v) => {
        document.getElementById(id).textContent = (v === null || v === undefined || v === '') ? '-' : v;
    };

    function openRequestModal(tr) {
        const r = JSON.parse(tr.dataset.r);
        currentReq = r;

        setText('rdTitle', r.typeLabel);
        setText('rdCountry', r.country);
        setText('rdSport', r.sport);
        setText('rdMember', r.member_type);
        setText('rdPassport', r.passport_id);
        setText('rdIn', fmtDate(r.date_in));
        setText('rdOut', fmtDate(r.date_out));
        document.getElementById('rdOutLabel').textContent =
            r.type === 'extend_stay' ? 'New Date-out' : 'Date-out';

        // New name (and the old name if this is a member switch)
        let name = (r.fname || '') + ' ' + (r.lname || '');
        if (r.old_fname || r.old_lname) {
            name += '  (old: ' + (r.old_fname || '') + ' ' + (r.old_lname || '') + ')';
        }
        setText('rdName', name.trim());

        const st = r.status || 'pending';
const approved = st === 'approved';
const pending = st === 'pending';
const badge = document.getElementById('rdStatus');
badge.textContent = approved ? 'Approved' : (st === 'rejected' ? 'Rejected' : 'Pending');
badge.className = 'text-lg rounded-full px-3 py-1 whitespace-nowrap ' +
    (approved ? 'bg-green-100 text-green-700' : st === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700');

        document.getElementById('rdId').value = r.id;
        document.getElementById('rdApprove').classList.toggle('hidden', !pending);
document.getElementById('rdEdit').classList.toggle('hidden', !pending);
document.getElementById('rdReject').classList.toggle('hidden', !pending);
        // Already approved: no need to pick an admin again / Pending: always start empty
        const adminSel = document.getElementById('rdAdmin');
        adminSel.value = '';
        adminSel.classList.toggle('hidden', !pending);
adminSel.required = pending;

        setText('rdHotel', r.hotel);

        // Housing info: Pending = what will happen, Approved = what the system already changed
        const box = document.getElementById('rdInfoBox');
        const list = document.getElementById('rdInfo');
        list.innerHTML = '';
        let lines = [];
        if (approved && r.housing_note) {
            document.getElementById('rdInfoTitle').textContent = 'The system has updated the names/housing';
            lines = r.housing_note.split('\n');
        } else if (pending && r.info) {
            document.getElementById('rdInfoTitle').textContent = 'Housing info before approving';
            lines = r.info.lines || [];
        }
        lines.forEach(t => { const li = document.createElement('li'); li.textContent = '• ' + t; list.appendChild(li); });
        box.classList.toggle('hidden', lines.length === 0);

        // Hotel choices (stay extension / add member)
        const wrap = document.getElementById('rdHotelWrap');
        const hotelSel = document.getElementById('rdHotelSel');
        hotelSel.innerHTML = '';
const needHotel = pending && r.info && r.info.need_hotel;        wrap.classList.toggle('hidden', !needHotel);
        hotelSel.required = !!needHotel;
        if (needHotel) {
            document.getElementById('rdHotelLabel').textContent = r.type === 'add_member'
                ? 'Choose the hotel for the new person (you must choose · the number is the fewest free spots during those dates)'
                : 'Choose the hotel for the extended stay (you must choose · the number is the fewest free spots during those dates)';
            // The admin must always choose (nothing is pre-selected) — the system only shows free spots and marks the recommended one
            hotelSel.appendChild(new Option('-- Select hotel --', ''));
            const rec = r.info.hotels.find(h => h.id === r.info.default_hotel && h.free >= r.info.need + (h.team_here || 0))
                     || r.info.hotels.find(h => h.free >= r.info.need + (h.team_here || 0));
            let group = null, groupKey = null;
            r.info.hotels.forEach(h => {
                const key = h.current ? "Team's current hotel" : (h.same_zone ? 'Same zone (' + h.zone + ') — free/capacity' : 'Other zones');
                if (key !== groupKey) { group = document.createElement('optgroup'); group.label = key; hotelSel.appendChild(group); groupKey = key; }
                const need = r.info.need + (h.team_here || 0);
                const opt = new Option(h.name + (h.current ? '' : ' (' + h.zone + ')') + ' — free ' + h.free + '/' + h.capacity + ' people'
                    + (h.team_here ? ' · ' + h.team_here + ' from this team already staying here' : '') + (h.free < need ? ' · not enough room' : '')
                    + (rec && rec.id === h.id ? '  ★ Recommended' : ''), h.id);
                opt.disabled = h.free < need;
                opt.dataset.free = h.free; opt.dataset.tight = h.tight || ''; opt.dataset.here = h.team_here || 0;
                group.appendChild(opt);
            });
            hotelSel.value = '';
            showHotelHint();
        }
        
        rdModal.classList.remove('hidden');
        rdModal.classList.add('flex');
    }

    function showHotelHint() {
        const sel = document.getElementById('rdHotelSel');
        const o = sel.options[sel.selectedIndex];
        document.getElementById('rdHotelHint').textContent = (o && !o.value)
            ? (sel.options.length > 1 ? 'No hotel selected — choose one before clicking Approve' : 'No hotels to choose from')
            : o
            ? 'Fewest free spots: ' + o.dataset.free + ' people' + (o.dataset.tight ? ' (on night of ' + o.dataset.tight + ')' : '')
              + (o.dataset.here > 0 ? ' · will add to ' + o.dataset.here + ' team members already staying here' : '')
            : 'No hotel has enough room — reserve more buffer in sec2 first';
    }

        function confirmReject() {
        const sel = document.getElementById('rdAdmin');
        if (!sel.value) { alert('Please select the admin who is rejecting this request.'); sel.focus(); return false; }
        return confirm('Reject this request?');
    }

    function closeRequestModal() {
        rdModal.classList.add('hidden');
        rdModal.classList.remove('flex');
    }

    // ----- Edit popup -----
    function openEditModal() {
        const r = currentReq;
        if (!r || r.status !== 'pending') return;

        const isExtend = r.type === 'extend_stay';
        const isAdd = r.type === 'add_member';

        document.getElementById('reTitle').textContent = 'Edit: ' + r.typeLabel;
        document.getElementById('reId').value = r.id;
        document.getElementById('reFname').value = r.fname || '';
        document.getElementById('reLname').value = r.lname || '';
        document.getElementById('rePassport').value = r.passport_id || '';
        document.getElementById('reRole').value = isAdd ? (r.member_type || '') : '';
        document.getElementById('reIn').value = r.date_in || '';
        document.getElementById('reOut').value = r.date_out || '';
        document.getElementById('reOutLabel').textContent = isExtend ? 'New Date-out' : 'Date-out';

        // Stay extension: only the new date-out can be changed (the name comes from the selected member)
        const show = (cls, on) => document.querySelectorAll('.' + cls).forEach(el => {
            el.classList.toggle('hidden', !on);
            if (el.tagName === 'INPUT') el.disabled = !on;
        });
        show('reName', !isExtend);
        show('reDateIn', !isExtend);
        show('reRole', isAdd);
        document.getElementById('reFname').required = !isExtend;
        document.getElementById('reLname').required = !isExtend;
        document.getElementById('reRole').required = isAdd;
        document.getElementById('reOut').required = isExtend;

        closeRequestModal();
        reModal.classList.remove('hidden');
        reModal.classList.add('flex');
    }

    function closeEditModal() {
        reModal.classList.add('hidden');
        reModal.classList.remove('flex');
    }

    // Close the popups when clicking outside the box, or pressing Esc
    rdModal.addEventListener('click', e => { if (e.target === rdModal) closeRequestModal(); });
    reModal.addEventListener('click', e => { if (e.target === reModal) closeEditModal(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeRequestModal(); closeEditModal(); } });
</script>