
<?php
$t = $summary['total'];
$stageLabel = [
    'wait_rooms'  => ['Waiting for Hotel Confirmation', 'bg-gray-100 text-gray-600'],
    'deposit_due' => ['Deposit Due', 'bg-amber-100 text-amber-800'],
    'staying'     => ['Deposit Paid · Currently Staying', 'bg-blue-100 text-blue-800'],
    'final_due'   => ['Final Payment Due', 'bg-red-100 text-red-700'],
    'done'        => ['Fully Paid', 'bg-green-100 text-green-800'],
];
$yen = fn($v) => ($v < 0 ? '-' : '') . '¥' . number_format(abs((float)$v));
?>
<div class="flex flex-col gap-5 items-center p-4">
    <div class="flex flex-col gap-4 w-full max-w-7xl rounded-2xl bg-white shadow-md pb-6">
        <div class="w-full text-white bg-blue-600 px-6 py-4 rounded-t-2xl">
            <h1 class="font-bold text-4xl">Payment</h1>
        </div>

        <div class="px-6 flex flex-col gap-3">
            <?php sec4_flash(); ?>
            <form action="index.php" method="get" class="flex flex-row flex-wrap items-center gap-3 text-sm">
                <input type="hidden" name="controller" value="payment">
                <input type="hidden" name="action" value="home">
                <label class="font-semibold text-lg text-black">Calculate as of</label>
                <input type="date" name="as_of" value="<?php echo h($as_of); ?>" onchange="this.form.submit()" class="h-10 px-3 rounded-lg bg-white border border-gray-300">
                <label class="font-semibold text-black text-lg ml-3">Zone</label>
                <select name="zone" onchange="this.form.submit()" class="h-10 px-3 rounded-lg bg-white border border-gray-300">
                    <option value="0">All Zones</option>
                    <?php foreach ($zones as $z): ?><option value="<?php echo (int)$z['id']; ?>" <?php echo (int)$z['id'] === $zone_id ? 'selected' : ''; ?>><?php echo h($z['name']); ?></option><?php endforeach; ?>
                </select>
                <label class="font-semibold text-black text-lg ml-3">Payment Status</label>
                <select name="stage" onchange="this.form.submit()" class="h-10 px-3 rounded-lg bg-white border border-gray-300">
                    <option value="">All</option>
                    <?php foreach ($stageLabel as $k => [$l]): ?><option value="<?php echo $k; ?>" <?php echo $stage === $k ? 'selected' : ''; ?>><?php echo $l; ?></option><?php endforeach; ?>
                </select>
            </form>
        </div>

        <form id="payForm" action="index.php?controller=payment&action=pay" method="post" class="px-6 flex flex-col gap-3">
            <input type="hidden" name="as_of" value="<?php echo h($as_of); ?>">
            <input type="hidden" name="zone" value="<?php echo (int)$zone_id; ?>">
            <input type="hidden" name="stage" value="<?php echo h($stage); ?>">
            <input type="hidden" name="open_acc" id="openAcc" value="<?php echo (int)$open_acc; ?>">
            <input type="hidden" name="slot_date_id" id="paySd">
            <input type="hidden" name="type" id="payType">
            <input type="hidden" name="acc_id" id="payAcc">

            <div class="flex flex-row flex-wrap items-center justify-between gap-3 text-sm">
                <div class="flex flex-row items-center gap-3">
                    <span class="font-semibold text-lg text-black">Recorded by Admin</span>
                    <select name="admin_id" class="h-10 px-3 rounded-lg bg-white border border-gray-300">
                        <option value="">-- Select Admin --</option>
                        <?php foreach ($admins as $a): ?><option value="<?php echo (int)$a['id']; ?>"><?php echo h($a['name']); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="text-gray-700">Total Due Now
                    <b class="text-lg"><?php echo $yen(array_sum(array_column($hotels, 'outstanding'))); ?></b>
                    from <?php echo count(array_filter($hotels, fn($x) => $x['outstanding'] != 0)); ?> hotels
                </div>
            </div>

            <div class="overflow-x-auto border rounded-xl">
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-200 text-black text-left">
                        <th class="p-2">Accommodation</th><th class="p-2">Bank Account</th>
                        <th class="p-2 text-right">Deposit Due</th><th class="p-2 text-right">Final Payment Due</th>
                        <th class="p-2 text-right">Total Due Now</th><th class="p-2 text-right">Paid</th><th class="p-2 text-right">Actual Cost</th><th class="p-2"></th>
                    </tr></thead>
                    <?php if (!$hotels): ?><tbody><tr><td colspan="8" class="p-6 text-center text-gray-400">No records found</td></tr></tbody><?php endif; ?>
                    <?php foreach ($hotels as $hh): $aid = (int)$hh['acc_id']; ?>
                        <tbody>
                        <tr class="border-t <?php echo $hh['outstanding'] != 0 ? 'bg-amber-50' : ''; ?>">
                            <td class="p-2 cursor-pointer" onclick="toggleHotel(<?php echo $aid; ?>)">
                                <span id="arrow-<?php echo $aid; ?>" style="display:inline-block;width:1em">▸</span>
                                <b><?php echo h($hh['name']); ?></b>
                                <div class="text-xs text-gray-500" style="padding-left:1em"><?php echo h($hh['zone']); ?> · <?php echo (int)$hh['bookings']; ?> bookings
                                    <?php if ($hh['n_wait']): ?> · <span class="text-gray-600">Waiting for room confirmation: <?php echo (int)$hh['n_wait']; ?></span><?php endif; ?>
                                    <?php if ($hh['n_done']): ?> · <span class="text-green-700">Fully paid: <?php echo (int)$hh['n_done']; ?></span><?php endif; ?></div>
                            </td>
                            <td class="p-2 text-xs"><?php echo h($hh['bank'] ?: '-'); ?><br><?php echo h($hh['account_name'] ?? ''); ?></td>
                            <td class="p-2 text-right"><?php echo $hh['n_deposit'] ? $yen($hh['deposit_now']) . '<div class="text-xs text-gray-500">' . (int)$hh['n_deposit'] . ' bookings</div>' : '-'; ?></td>
                            <td class="p-2 text-right"><?php echo $hh['n_final'] ? $yen($hh['final_now']) . '<div class="text-xs text-gray-500">' . (int)$hh['n_final'] . ' bookings</div>' : '-'; ?></td>
                            <td class="p-2 text-right font-bold text-base <?php echo $hh['outstanding'] < 0 ? 'text-green-700' : ''; ?>"><?php echo $hh['outstanding'] != 0 ? $yen($hh['outstanding']) : '-'; ?></td>
                            <td class="p-2 text-right"><?php echo $yen($hh['paid']); ?></td>
                            <td class="p-2 text-right"><?php echo $yen($hh['actual']); ?></td>
                            <td class="p-2 whitespace-nowrap text-right">
                                <?php if ($hh['n_deposit'] + $hh['n_final'] > 0): ?>
                                    <button type="button" onclick="payHotel(<?php echo $aid; ?>, '<?php echo h(addslashes($hh['name'])); ?>', '<?php echo $yen($hh['outstanding']); ?>')"
                                            class="h-9 px-3 rounded-lg bg-blue-600 text-white cursor-pointer">Pay All Due</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        </tbody>
                        <!-- Hotel booking details -->
                        <tbody id="hotel-<?php echo $aid; ?>" style="display:none">
                        <tr><td colspan="8" class="p-0">
                            <table class="w-full text-xs bg-gray-50">
                                <thead><tr class="text-gray-500 text-left">
                                    <th class="p-2" style="padding-left:2rem">For</th><th class="p-2 text-center">Rooms</th><th class="p-2 text-right">Price/Night</th>
                                    <th class="p-2 text-center">Nights (Planned → Actual)</th><th class="p-2 text-right">30% Deposit</th><th class="p-2 text-right">Actual Cost</th>
                                    <th class="p-2 text-right">Balance</th><th class="p-2">Status</th><th class="p-2"></th>
                                </tr></thead>
                                <tbody>
                                <?php foreach ($byHotel[$aid] as $b):
                                    [$sl, $sc] = $stageLabel[$b['stage']];
                                    $for = $b['is_buffer'] ? 'Shared Buffer' : ($b['sport_name'] . ' ' . $b['category_name'] . ' · ' . $b['stage_name'] . ' #' . $b['seat_no'] . ' (' . ($b['country_name'] ?? 'Unknown Team') . ')'); ?>
                                    <tr class="border-t align-top">
                                        <td class="p-2" style="padding-left:2rem"><?php echo h($for); ?>
                                            <div class="text-gray-500"><?php echo h($b['checkin_date']); ?> → <?php echo h($b['real_end']); ?><?php echo $b['hold_end'] !== $b['real_end'] ? ' (Held until ' . h($b['hold_end']) . ')' : ''; ?></div>
                                            <?php if ($b['payer'] === 'team'): ?><span class="text-amber-700">Team pays directly</span><?php endif; ?>
                                            <?php if ($b['result_missing'] && $b['ended']): ?><div class="text-red-600">Competition result not recorded — full reserved period is charged</div><?php endif; ?>
                                        </td>
                                        <td class="p-2 text-center"><?php echo (int)$b['rooms'] ?: '<span class="text-gray-400">Waiting</span>'; ?></td>
                                        <td class="p-2 text-right"><?php echo $yen($b['price']); ?></td>
                                        <td class="p-2 text-center whitespace-nowrap"><?php echo (int)$b['planned_nights']; ?> → <b><?php echo (int)$b['actual_nights']; ?></b></td>
                                        <td class="p-2 text-right"><?php echo $yen($b['deposit_due']); ?><?php if ($b['deposit_paid'] !== null): ?><div class="text-green-700">Paid</div><?php endif; ?></td>
                                        <td class="p-2 text-right"><?php echo $yen($b['actual_cost']); ?></td>
                                        <td class="p-2 text-right font-semibold <?php echo $b['balance'] < 0 ? 'text-green-700' : ''; ?>"><?php echo $b['stage'] === 'done' ? '-' : ($b['balance'] < 0 ? 'Refund ' . $yen(-$b['balance']) : $yen($b['balance'])); ?></td>
                                        <td class="p-2"><span class="px-2 py-0.5 rounded-full whitespace-nowrap <?php echo $sc; ?>"><?php echo $sl; ?></span></td>
                                        <td class="p-2 whitespace-nowrap">
                                            <?php if ($b['stage'] === 'deposit_due'): ?>
                                                <button type="button" onclick="pay(<?php echo (int)$b['slot_date_id']; ?>, 'deposit', <?php echo $aid; ?>)" class="h-8 px-3 rounded-lg bg-amber-500 text-white cursor-pointer">Pay Deposit <?php echo $yen($b['deposit_due']); ?></button>
                                            <?php elseif ($b['stage'] === 'final_due'): ?>
                                                <button type="button" onclick="pay(<?php echo (int)$b['slot_date_id']; ?>, 'remaining_balance', <?php echo $aid; ?>)" class="h-8 px-3 rounded-lg bg-red-500 text-white cursor-pointer"><?php echo $b['balance'] < 0 ? 'Receive Refund ' . $yen(-$b['balance']) : 'Pay Final Amount ' . $yen($b['balance']); ?></button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </td></tr>
                        </tbody>
                    <?php endforeach; ?>
                </table>
            </div>
        </form>
    </div>
</div>

<script>
    if (window.history.replaceState) window.history.replaceState(null, null, window.location.href);
    function toggleHotel(id, show) {
        const body = document.getElementById('hotel-' + id);
        if (!body) return;
        if (show === undefined) show = body.style.display === 'none';
        body.style.display = show ? '' : 'none';
        document.getElementById('arrow-' + id).textContent = show ? '▾' : '▸';
    }
    function needAdmin(f) {
        if (f.admin_id.value) return true;
        alert('Please select the admin who recorded the payment first.'); f.admin_id.focus(); return false;
    }
    function pay(sd, type, acc) {
        const f = document.getElementById('payForm');
        if (!needAdmin(f)) return;
        if (!confirm(type === 'deposit' ? 'Record the deposit payment for this booking?' : 'Record the final payment (after deducting the deposit) for this booking?')) return;
        f.action = 'index.php?controller=payment&action=pay';
        document.getElementById('paySd').value = sd;
        document.getElementById('payType').value = type;
        document.getElementById('openAcc').value = acc;
        f.submit();
    }
    function payHotel(acc, name, amount) {
        const f = document.getElementById('payForm');
        if (!needAdmin(f)) return;
        if (!confirm('Record all payments due for ' + name + ', total ' + amount + ' ?')) return;
        f.action = 'index.php?controller=payment&action=payHotel';
        document.getElementById('payAcc').value = acc;
        document.getElementById('openAcc').value = acc;
        f.submit();
    }
    <?php if ($open_acc): ?>toggleHotel(<?php echo (int)$open_acc; ?>, true);<?php endif; ?>
</script>
```