<?php
$status_label = [
    'pending' => ['Pending result', 'bg-gray-100 text-gray-700'],
    'win'     => ['Won / Advanced', 'bg-green-100 text-green-800'],
    'lose'    => ['Eliminated (room released)', 'bg-red-100 text-red-700'],
];
$base_hidden = function () use ($category_id, $stage_id) {
    return '<input type="hidden" name="cat" value="' . (int)$category_id . '"><input type="hidden" name="stage" value="' . (int)$stage_id . '">';
};
?>
<div class="flex flex-col gap-5 items-center p-4">
    <div class="flex flex-col gap-4 w-full max-w-6xl rounded-2xl bg-white shadow-md pb-6">

        <div class="w-full text-white bg-blue-600 px-6 py-4 rounded-t-2xl">
            <h1 class="font-bold text-4xl">Manage Slot Teams</h1>
        </div>

        <div class="px-6 flex flex-col gap-3">
            <?php sec2_flash(); ?>
            <?php $picker_controller = 'slotteam'; $picker_search = true; require("views/_category_picker.php"); ?>
        </div>

        <?php if ($category && $stages): ?>
            <div class="px-6 flex flex-row flex-wrap gap-2">
                <?php foreach ($stages as $s):
                    $active = (int)$s['stage_id'] === $stage_id; ?>
                    <a href="index.php?controller=slotteam&action=index&cat=<?php echo (int)$category_id; ?>&stage=<?php echo (int)$s['stage_id']; ?>"
                       class="px-3 py-2 rounded-xl border text-sm <?php echo $active ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-100'; ?>">
                        <?php echo h($s['stage_name']); ?>
                        <span class="<?php echo $active ? 'text-blue-100' : 'text-gray-400'; ?>">· <?php echo h(sec2_short_date($s['start_date'])); ?> · <?php echo (int)$s['seats_team']; ?>/<?php echo (int)$s['seats']; ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php elseif ($category): ?>
            <div class="mx-6 p-8 text-center bg-gray-50 rounded-xl border text-gray-500">This category has no competition stages yet</div>
        <?php endif; ?>

        <?php if ($stage): ?>
            <div class="px-6 text-sm text-gray-600">
                <b><?php echo h($stage['stage_name']); ?></b> competes <?php echo h($stage['start_date']); ?><?php echo $stage['end_date'] !== $stage['start_date'] ? ' to ' . h($stage['end_date']) : ''; ?>
                · <?php echo (int)$stage['count_team']; ?> teams · Zone <?php echo h(implode(', ', $stage['zones'])); ?>
            </div>

            <?php if (!$seats): ?>
                <div class="mx-6 p-8 text-center bg-gray-50 rounded-xl border text-gray-500">
                    This stage has no slots yet — create them on the <a class="text-blue-600 underline" href="index.php?controller=manageslot&action=index&cat=<?php echo (int)$category_id; ?>">Manage Slot</a> page
                </div>
            <?php else: ?>
            <div class="px-6 flex flex-col gap-3">
                <?php foreach ($seats as $seat):
                    [$st_text, $st_cls] = $status_label[$seat['match_status']] ?? $status_label['pending'];
                    $has_team = $seat['team_id'] !== null;
                ?>
                <div class="border border-gray-200 rounded-xl px-5 py-4 flex flex-col gap-3">
                    <div class="flex flex-row flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-row flex-wrap items-center gap-3">
                            <span class="bg-gray-800 text-white text-sm font-bold px-3 py-1 rounded-full">slot #<?php echo (int)$seat['seat_no']; ?></span>
                            <span class="bg-blue-100 text-blue-800 text-xs px-2.5 py-1 rounded-full"><?php echo h($seat['zone_name'] ?? 'Unassigned zone'); ?></span>
                            <span class="font-semibold text-gray-800 text-lg"><?php echo $has_team ? h($seat['country_name']) : '<span class="text-gray-400">No team yet</span>'; ?></span>
                            <?php if ($has_team): ?><span class="text-xs px-2.5 py-1 rounded-full <?php echo $st_cls; ?>"><?php echo $st_text; ?></span><?php endif; ?>
                        </div>
                        <div class="text-sm text-gray-600 text-right">
                            <?php if ($seat['slot_date_id']): ?>
                                <b><?php echo h($seat['acc_name']); ?></b> · <?php echo (int)$seat['people']; ?> people ·
                                <?php echo (int)$seat['rooms'] > 0 ? (int)$seat['rooms'] . ' rooms' : '<span class="text-amber-600">Awaiting hotel room confirmation</span>'; ?><br>
                                <?php echo h($seat['checkin_date']); ?> → <?php echo h($seat['checkout_date']); ?>
                                <?php if ($seat['hold_end'] > $seat['checkout_date']): ?><span class="text-indigo-600">(locked until <?php echo h($seat['hold_end']); ?>)</span><?php endif; ?>
                                <?php if ((int)$seat['booking_count'] > 1): ?><span class="text-gray-400">+<?php echo (int)$seat['booking_count'] - 1; ?> follow-up bookings</span><?php endif; ?>
                            <?php else: ?>
                                <span class="text-red-600">No accommodation booked yet</span> —
                                <a class="text-blue-600 underline" href="index.php?controller=booking&action=home&cat=<?php echo (int)$category_id; ?>&stage=<?php echo (int)$stage_id; ?>">Go book</a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php $ph = $prev_hotels[(int)$seat['slot_id']] ?? null;
                    if ($ph && $seat['acc_id'] && (int)$ph['acc_id'] !== (int)$seat['acc_id']): ?>
                        <div class="flex flex-row flex-wrap items-center gap-3 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                            In the previous stage this team stayed at <b><?php echo h($ph['acc_name']); ?></b>, but this slot is booked at <b><?php echo h($seat['acc_name']); ?></b>
                            <form action="index.php?controller=slotteam&action=keepHotel" method="post">
                                <?php echo $base_hidden(); ?>
                                <input type="hidden" name="slot_id" value="<?php echo (int)$seat['slot_id']; ?>">
                                <input type="submit" value="Move booking to previous hotel" class="h-8 px-3 rounded-lg bg-amber-500 text-white cursor-pointer">
                            </form>
                        </div>
                    <?php elseif ($ph && $seat['acc_id']): ?>
                        <div class="text-sm text-green-700">Staying at the same hotel as the previous stage (<?php echo h($ph['acc_name']); ?>)</div>
                    <?php endif; ?>

                    <?php if ($seat['country_hotels']): ?>
                        <div class="text-sm text-indigo-700 bg-indigo-50 border border-indigo-200 rounded-lg px-3 py-2">
                            The same country is staying in this zone during the same period at: <b><?php echo h($seat['country_hotels']); ?></b> — if you want them together, swap with the slot booked at that hotel
                        </div>
                    <?php endif; ?>

                    <div class="flex flex-row flex-wrap items-end gap-3 text-sm">
                        <?php if (!$has_team): ?>
                            <form action="index.php?controller=slotteam&action=assign" method="post" class="flex flex-row items-end gap-2">
                                <?php echo $base_hidden(); ?>
                                <input type="hidden" name="slot_id" value="<?php echo (int)$seat['slot_id']; ?>">
                                <select name="team_id" required class="h-10 px-3 rounded-lg bg-white border border-gray-300" style="min-width:220px">
                                    <option value="">-- Select Team --</option>
                                    <?php foreach ($teams as $t): if ($t['in_stage']) continue; ?>
                                        <option value="<?php echo (int)$t['team_id']; ?>"><?php echo ($t['won_prev'] ? '★ ' : '') . h($t['country_name']) . ($t['won_prev'] ? ' (advanced)' : ''); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <label class="flex items-center gap-1 text-gray-600 h-10"><input type="checkbox" name="keep_hotel" value="1" checked> Keep the previous stage's hotel (if possible)</label>
                                <input type="submit" value="Assign Team" class="h-10 px-4 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold cursor-pointer">
                            </form>
                            <?php if (!$seat['slot_date_id']): ?>
                                <form action="index.php?controller=slotteam&action=deleteSeat" method="post">
                                    <?php echo $base_hidden(); ?>
                                    <input type="hidden" name="slot_id" value="<?php echo (int)$seat['slot_id']; ?>">
                                    <input type="submit" value="Delete slot" class="h-10 px-3 rounded-lg text-red-600 hover:bg-red-50 cursor-pointer">
                                </form>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php if ($seat['match_status'] !== 'win'): ?>
                            <form action="index.php?controller=slotteam&action=win" method="post">
                                <?php echo $base_hidden(); ?>
                                <input type="hidden" name="slot_id" value="<?php echo (int)$seat['slot_id']; ?>">
                                <input type="submit" value="✓ Win" class="h-10 px-4 rounded-lg bg-green-500 hover:bg-green-600 text-white font-semibold cursor-pointer">
                            </form>
                            <?php endif; ?>
                            <?php if ($seat['match_status'] !== 'lose'): ?>
                            <form action="index.php?controller=slotteam&action=lose" method="post" class="flex flex-row items-end gap-2"
                                  onsubmit="return confirm('Record as eliminated and cut the check-out date to the selected date?');">
                                <?php echo $base_hidden(); ?>
                                <input type="hidden" name="slot_id" value="<?php echo (int)$seat['slot_id']; ?>">
                                <div>
                                    <label class="block text-gray-500 text-xs mb-1">Check-out (eliminated)</label>
                                    <input type="date" name="checkout_date" value="<?php echo h($stage['suggest_checkout']); ?>" class="h-10 px-3 rounded-lg bg-white border border-gray-300">
                                </div>
                                <input type="submit" value="✗ Eliminated / Release room" class="h-10 px-4 rounded-lg bg-red-500 hover:bg-red-600 text-white font-semibold cursor-pointer">
                            </form>
                            <?php endif; ?>
                            <?php if ($seat['match_status'] === 'pending'): ?>
                            <form action="index.php?controller=slotteam&action=clear" method="post">
                                <?php echo $base_hidden(); ?>
                                <input type="hidden" name="slot_id" value="<?php echo (int)$seat['slot_id']; ?>">
                                <input type="submit" value="Remove team" class="h-10 px-3 rounded-lg text-gray-600 hover:bg-gray-100 cursor-pointer">
                            </form>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (count($seats) > 1): ?>
                        <form action="index.php?controller=slotteam&action=swap" method="post" class="flex flex-row items-end gap-2 ml-auto">
                            <?php echo $base_hidden(); ?>
                            <input type="hidden" name="slot_id" value="<?php echo (int)$seat['slot_id']; ?>">
                            <select name="other_slot_id" required class="h-10 px-3 rounded-lg bg-white border border-gray-300">
                                <option value="">Swap with slot...</option>
                                <?php foreach ($seats as $o): if ((int)$o['slot_id'] === (int)$seat['slot_id']) continue; ?>
                                    <option value="<?php echo (int)$o['slot_id']; ?>">
                                        #<?php echo (int)$o['seat_no']; ?> <?php echo h($o['country_name'] ?? '(empty)'); ?> · <?php echo h($o['acc_name'] ?? 'Not booked'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="submit" value="⇄ Swap" class="h-10 px-4 rounded-lg bg-gray-200 hover:bg-gray-300 font-semibold cursor-pointer">
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        <?php elseif ($category && $stages): ?>
            <div class="mx-6 p-8 text-center bg-gray-50 rounded-xl border text-gray-500">Select a competition stage above</div>
        <?php endif; ?>
    </div>
</div>