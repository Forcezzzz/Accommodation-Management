<?php
$total_people = array_sum(array_map(fn($b) => (int)$b['people'], $bookings));
$pending = count(array_filter($bookings, fn($b) => (int)$b['rooms'] === 0));
$buffer_people = array_sum(array_map(fn($b) => !empty($b['ismanlock']) ? (int)$b['people'] : 0, $bookings));
$keep = function () use ($category_id, $stage_id, $filter_zone) {
    return '<input type="hidden" name="cat" value="' . (int)$category_id . '">'
         . '<input type="hidden" name="stage" value="' . (int)$stage_id . '">'
         . '<input type="hidden" name="zone" value="' . (int)$filter_zone . '">';
};
?>
<div class="flex flex-col gap-5 items-center p-4">
    <div class="flex flex-col gap-5 w-full max-w-6xl rounded-2xl bg-white shadow-md pb-6">

        <div class="w-full text-white bg-blue-600 px-6 py-4 rounded-t-2xl">
            <h1 class="font-bold text-4xl">Advance Booking</h1>
        </div>

        <div class="px-6"><?php sec2_flash(); ?></div>

        <!-- 1) Book for slots -->
        <div class="px-6 flex flex-col gap-3">
            <h2 class="font-bold text-xl text-gray-800">1. Book for a stage's slots</h2>
            <?php $picker_controller = 'booking'; $picker_action = 'home'; require("views/_category_picker.php"); ?>

            <?php if ($category && $stages): ?>
                <div class="flex flex-row flex-wrap gap-2">
                    <?php foreach ($stages as $s):
                        $active = (int)$s['stage_id'] === $stage_id;
                        $left = (int)$s['seats'] - (int)$s['seats_booked']; ?>
                        <a href="index.php?controller=booking&action=home&cat=<?php echo (int)$category_id; ?>&stage=<?php echo (int)$s['stage_id']; ?>"
                           class="px-3 py-2 rounded-xl border text-sm <?php echo $active ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-700 border-gray-300'; ?>">
                            <?php echo h($s['stage_name']); ?>
                            <span class="<?php echo $active ? 'text-blue-100' : ($left > 0 ? 'text-red-500' : 'text-gray-400'); ?>">
                                · <?php echo (int)$s['seats'] === 0 ? 'No slots yet' : ($left > 0 ? "$left not booked" : 'Fully booked'); ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($stage): ?>
                <div class="text-sm text-gray-600">
                    <b><?php echo h($stage['stage_name']); ?></b> competes <?php echo h($stage['start_date']); ?><?php echo $stage['end_date'] !== $stage['start_date'] ? ' to ' . h($stage['end_date']) : ''; ?>
                    · Zone <?php echo h(implode(', ', $stage['zones'])); ?>
                    <?php if ($stage['next_stage']): ?> · Next stage: <?php echo h($stage['next_stage']['stage_name']); ?>, starts <?php echo h($stage['next_stage']['start_date']); ?><?php endif; ?>
                </div>

                <?php if (!$seats): ?>
                    <div class="p-6 text-center bg-gray-50 rounded-xl border text-gray-500">
                        <?php echo (int)$stage['seats'] === 0
                            ? 'This stage has no slots yet — create them on the <a class="text-blue-600 underline" href="index.php?controller=manageslot&action=index&cat=' . (int)$category_id . '">Manage Slot</a> page'
                            : 'All slots for this stage are already booked'; ?>
                    </div>
                <?php else: ?>
                <form action="index.php?controller=booking&action=create" method="post" class="border border-gray-200 rounded-xl p-5 flex flex-col gap-4 bg-gray-50 text-sm">
                    <?php echo $keep(); ?>
                    <div>
                        <div class="flex flex-row items-center justify-between mb-2">
                            <label class="font-semibold text-gray-700">Unbooked slots (select multiple; must be in the same zone as the hotel)</label>
                            <label class="text-blue-600 cursor-pointer"><input type="checkbox" id="checkAll" onchange="toggleAllSeats(this.checked)"> Select all in the hotel's zone</label>
                        </div>
                        <div class="flex flex-row flex-wrap gap-2">
                            <?php foreach ($seats as $seat): ?>
                                <label class="slot-box flex items-center gap-2 bg-white border border-gray-300 rounded-lg px-3 py-2 cursor-pointer" data-zone="<?php echo (int)$seat['zone_id']; ?>">
                                    <input type="checkbox" name="slot_ids[]" value="<?php echo (int)$seat['slot_id']; ?>" onchange="updateTotal()">
                                    #<?php echo (int)$seat['seat_no']; ?>
                                    <span class="text-gray-400"><?php echo h($seat['zone_name']); ?></span>
                                    <?php if ($seat['country_name']): ?><span class="text-emerald-700"><?php echo h($seat['country_name']); ?></span><?php endif; ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if ($prev_hotels): ?>
                        <div class="text-indigo-800 bg-indigo-50 border border-indigo-200 rounded-lg px-3 py-2">
                            In the previous stage of this category, the same zone stayed at:
                            <?php echo h(implode(', ', array_map(fn($p) => $p['acc_name'] . ' (' . $p['slots'] . ' slots)', $prev_hotels))); ?>
                            — We recommend booking this stage's slots at the same hotel so the winning team doesn't have to move (marked with ★ in the list)
                        </div>
                    <?php endif; ?>
                    <div>
                        <label class="font-semibold text-gray-700 block mb-1">Hotel (minimum availability is calculated from the system-suggested period <?php echo h($stage['suggest_checkin']); ?> to <?php echo h($stage['suggest_lock_to']); ?>)</label>
                        <select name="accommodation_id" id="accSelect" required onchange="filterSeatsByHotel()" class="w-full h-11 px-4 rounded-xl bg-white border border-gray-300">
                            <option value="">-- Select Hotel --</option>
                            <?php foreach ($hotels as $a): ?>
                                <option value="<?php echo (int)$a['acc_id']; ?>" data-zone="<?php echo (int)$a['zone_id']; ?>" data-free="<?php echo (int)$a['min_free']; ?>">
                                    <?php echo h((isset($prev_hotels[(int)$a['acc_id']]) ? '★ ' : '') . $a['zone_name'] . ' · ' . $a['acc_name'] . ' — available ' . $a['min_free'] . '/' . $a['capacity'] . ' people'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="grid grid-cols-4 gap-3">
                        <div>
                            <label class="font-semibold text-gray-700 block mb-1">People per slot</label>
                            <input type="number" name="people" id="peopleInput" min="1" required value="<?php echo (int)$default_people; ?>" oninput="updateTotal()" class="w-full h-11 px-3 rounded-xl bg-white border border-gray-300">
                            <span class="text-gray-400 text-xs">Suggested from quota <?php echo (int)$category['quota']; ?> ÷ <?php echo (int)$category['category_count']; ?> categories</span>
                        </div>
                        <div>
                            <label class="font-semibold text-gray-700 block mb-1">Check-in</label>
                            <input type="date" name="checkin_date" required value="<?php echo h($stage['suggest_checkin']); ?>" class="w-full h-11 px-3 rounded-xl bg-white border border-gray-300">
                        </div>
                        <div>
                            <label class="font-semibold text-gray-700 block mb-1">Check-out (if eliminated)</label>
                            <input type="date" name="checkout_date" required value="<?php echo h($stage['suggest_checkout']); ?>" class="w-full h-11 px-3 rounded-xl bg-white border border-gray-300">
                        </div>
                        <div>
                            <label class="font-semibold text-gray-700 block mb-1">Lock rooms until (if winning)</label>
                            <input type="date" name="lock_to" value="<?php echo h($stage['suggest_lock_to']); ?>" class="w-full h-11 px-3 rounded-xl bg-white border border-gray-300">
                            <span class="text-gray-400 text-xs">System suggests = 1 day before the next stage's competition</span>
                        </div>
                    </div>

                    <div class="flex flex-row items-center justify-between">
                        <span id="totalText" class="text-gray-700">Selected 0 slots · Total 0 people</span>
                        <input type="submit" value="Save Booking" class="bg-blue-600 px-6 py-2.5 rounded-xl text-white font-semibold cursor-pointer">
                    </div>
                </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- 2) buffer -->
        <div class="px-6 flex flex-col gap-3">
            <h2 class="font-bold text-xl text-gray-800">2. Reserve a central buffer per zone</h2>
            <form action="index.php?controller=booking&action=buffer" method="post" class="border border-gray-200 rounded-xl p-5 grid grid-cols-4 gap-3 bg-gray-50 text-sm items-end">
                <?php echo $keep(); ?>
                <div class="col-span-2">
                    <label class="font-semibold text-black text-lg block mb-1">Hotel</label>
                    <select name="accommodation_id" required class="w-full h-11 px-3 rounded-xl bg-white border border-gray-300">
                        <option value="">-- Select Hotel --</option>
                        <?php $lastZone = null; foreach ($all_hotels as $a):
                            if ($lastZone !== $a['zone_id']) { if ($lastZone !== null) echo '</optgroup>'; echo '<optgroup label="' . h($a['zone_name']) . '">'; $lastZone = $a['zone_id']; } ?>
                            <option value="<?php echo (int)$a['acc_id']; ?>"><?php echo h($a['acc_name'] . ' (capacity ' . $a['capacity'] . ' people)'); ?></option>
                        <?php endforeach; if ($lastZone !== null) echo '</optgroup>'; ?>
                    </select>
                </div>
                <div>
                    <label class="font-semibold text-black text-lg block mb-1">Number of people</label>
                    <input type="number" name="people" min="1" required placeholder="e.g. 20" class="w-full h-11 px-3 rounded-xl bg-white border border-gray-300">
                </div>
                <div></div>
                <div>
                    <label class="font-semibold text-black text-lg block mb-1">Check-in</label>
                    <input type="date" name="checkin_date" required class="w-full h-11 px-3 rounded-xl bg-white border border-gray-300">
                </div>
                <div>
                    <label class="font-semibold text-black text-lg block mb-1">Check-out</label>
                    <input type="date" name="checkout_date" required class="w-full h-11 px-3 rounded-xl bg-white border border-gray-300">
                </div>
                <div class="h-12 col-span-2 flex justify-end">
                    <input type="submit" value="Reserve Buffer" class="bg-blue-600 px-6 py-2.5 rounded-xl text-lg text-white  cursor-pointer">
                </div>
            </form>
        </div>

        <!-- 3) Booking list -->
        <div class="px-6 flex flex-col gap-3">
            <div class="flex flex-row items-center justify-between gap-3">
                <h2 class="font-bold text-xl text-gray-800">3. All Bookings</h2>
                <form action="index.php" method="get" class="flex flex-row items-center gap-2 text-sm">
                    <input type="hidden" name="controller" value="booking">
                    <input type="hidden" name="action" value="home">
                    <input type="hidden" name="cat" value="<?php echo (int)$category_id; ?>">
                    <input type="hidden" name="stage" value="<?php echo (int)$stage_id; ?>">
                    <select name="zone" onchange="this.form.submit()" class="h-10 px-3 rounded-lg bg-white border border-gray-300">
                        <option value="0">All Zones</option>
                        <?php foreach ($zones as $z): ?>
                            <option value="<?php echo (int)$z['zone_id']; ?>" <?php echo (int)$z['zone_id'] === $filter_zone ? 'selected' : ''; ?>><?php echo h($z['zone_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <div class="grid grid-cols-4 gap-3">
                <div class="bg-blue-100 border border-blue-200 p-3 rounded-xl"><div class="text-black text-lg">Bookings</div><div class="text-2xl font-bold text-blue-900"><?php echo count($bookings); ?></div></div>
                <div class="bg-blue-200 border border-blue-300 p-3 rounded-xl"><div class="text-black text-lg">Total People</div><div class="text-2xl font-bold text-blue-900"><?php echo number_format($total_people); ?></div></div>
                <div class="bg-blue-100 border border-blue-200 p-3 rounded-xl"><div class="text-black text-lg">Buffer (people)</div><div class="text-2xl font-bold text-blue-900"><?php echo number_format($buffer_people); ?></div></div>
                <div class="bg-blue-200 border border-blue-300 p-3 rounded-xl"><div class="text-black text-lg">Awaiting hotel room confirmation</div><div class="text-2xl font-bold text-blue-900"><?php echo $pending; ?></div></div>
            </div>

            <div class="overflow-x-auto border rounded-xl">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-gray-200 text-gray-700">
                            <th class="p-3">Zone / Hotel</th>
                            <th class="p-3">For</th>
                            <th class="p-3 text-center">People</th>
                            <th class="p-3 text-center">Rooms</th>
                            <th class="p-3">In → Out</th>
                            <th class="p-3">Locked Until</th>
                            <th class="p-3 text-right">Cost</th>
                            <th class="p-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$bookings): ?>
                            <tr><td colspan="8" class="p-6 text-center text-gray-400">No bookings yet</td></tr>
                        <?php endif; ?>
                        <?php foreach ($bookings as $b): ?>
                            <tr class="border-t <?php echo !empty($b['ismanlock']) ? 'bg-gray-50' : ''; ?>">
                                <td class="p-3"><span class="text-gray-400"><?php echo h($b['zone_name']); ?></span><br><?php echo h($b['acc_name']); ?></td>
                                <td class="p-3">
                                    <?php echo h(BookingModel::label($b)); ?>
                                    <?php if (($b['match_status'] ?? '') === 'lose'): ?><span class="text-red-600 text-xs">Eliminated</span><?php endif; ?>
                                    <?php if (($b['match_status'] ?? '') === 'win'): ?><span class="text-green-600 text-xs">Won</span><?php endif; ?>
                                </td>
                                <td class="p-3 text-center"><?php echo (int)$b['people']; ?></td>
                                <td class="p-3 text-center"><?php echo (int)$b['rooms'] > 0 ? (int)$b['rooms'] : '<span class="text-amber-600">Pending</span>'; ?></td>
                                <td class="p-3 whitespace-nowrap"><?php echo h($b['checkin_date']); ?> → <?php echo h($b['checkout_date']); ?></td>
                                <td class="p-3 whitespace-nowrap"><?php echo $b['hold_end'] > $b['checkout_date'] ? '<span class="text-indigo-600">' . h($b['hold_end']) . '</span>' : '-'; ?></td>
                                <td class="p-3 text-right"><?php echo $b['cost'] !== null ? '¥' . number_format($b['cost']) : '<span class="text-gray-400">-</span>'; ?></td>
                                <td class="p-3">
                                    <form action="index.php?controller=booking&action=cancel" method="post" onsubmit="return confirm('Cancel this booking?');">
                                        <?php echo $keep(); ?>
                                        <input type="hidden" name="slot_date_id" value="<?php echo (int)$b['slot_date_id']; ?>">
                                        <input type="submit" value="Cancel" class="text-red-600 cursor-pointer">
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    // Prevent form resubmission when the page is refreshed
    if (window.history.replaceState) window.history.replaceState(null, null, window.location.href);

    // Only enable slots in the same zone as the selected hotel
    function filterSeatsByHotel() {
        const sel = document.getElementById('accSelect');
        if (!sel) return;
        const opt = sel.options[sel.selectedIndex];
        const zone = opt ? opt.getAttribute('data-zone') : null;
        document.querySelectorAll('.slot-box').forEach(box => {
            const ok = !zone || box.getAttribute('data-zone') === zone;
            box.style.opacity = ok ? '1' : '0.35';
            const cb = box.querySelector('input');
            cb.disabled = !ok;
            if (!ok) cb.checked = false;
        });
        updateTotal();
    }
    function toggleAllSeats(on) {
        document.querySelectorAll('.slot-box input').forEach(cb => { if (!cb.disabled) cb.checked = on; });
        updateTotal();
    }
    function updateTotal() {
        const n = document.querySelectorAll('.slot-box input:checked').length;
        const p = parseInt((document.getElementById('peopleInput') || {}).value || '0', 10) || 0;
        const el = document.getElementById('totalText');
        if (!el) return;
        let txt = 'Selected ' + n + ' slots · Total ' + (n * p) + ' people';
        const sel = document.getElementById('accSelect');
        const opt = sel && sel.options[sel.selectedIndex];
        if (opt && opt.getAttribute('data-free') !== null) {
            const free = parseInt(opt.getAttribute('data-free'), 10);
            txt += ' · Hotel available: ' + free + ' people';
            if (n * p > free) txt += ' (Not enough!)';
        }
        el.textContent = txt;
        el.style.color = (opt && n * p > parseInt(opt.getAttribute('data-free') || '0', 10)) ? '#dc2626' : '';
    }
</script>