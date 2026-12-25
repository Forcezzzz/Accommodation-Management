<?php
$t = $summary['total'];
$yen = fn($v) => ($v < 0 ? '-' : '') . '¥' . number_format(abs((float)$v));
$pct = fn($a, $b) => $b > 0 ? min(100, (int)round($a * 100 / $b)) : 0;
$paidAll = $t['deposit_paid'] + $t['final_paid'];
$hotels = $summary['hotels'];
$nowDue = array_sum(array_column($hotels, 'outstanding'));
usort($hotels, fn($a, $b) => $b['outstanding'] <=> $a['outstanding']);
$teamTotal = array_sum(array_column($summary['teams'], 'amount'));
$card = function ($label, $value, $sub, $cls) {
    echo '<div class="border rounded-xl p-4 ' . $cls . '"><div class="text-lg text-black">' . h($label) . '</div>'
       . '<div class="text-2xl font-bold">' . $value . '</div><div class="text-xs text-gray-500">' . $sub . '</div></div>';
};
$bar = fn($p, $color) => '<div style="height:8px;background:#e5e7eb;border-radius:4px;overflow:hidden"><div style="height:8px;width:' . $p . '%;background:' . $color . '"></div></div>';
?>
<div class="flex flex-col items-center p-4">
    <div class="flex flex-col gap-5 w-full max-w-6xl rounded-2xl bg-white shadow-md pb-6">
        <div class="w-full text-white bg-blue-600 px-6 py-4 rounded-t-2xl flex flex-row flex-wrap justify-between items-center gap-3">
            <div>
                <h1 class="font-bold text-4xl">Payment Overview</h1>
            </div>
            <form action="index.php" method="get" class="flex flex-row items-center gap-2 text-sm">
                <input type="hidden" name="controller" value="pages"><input type="hidden" name="action" value="home">
                <span class="text-blue-100">As of</span>
                <input type="date" name="as_of" value="<?php echo h($as_of); ?>" onchange="this.form.submit()" class="h-9 px-2 rounded-lg bg-white text-gray-800">
            </form>
        </div>

        <div class="px-6 grid grid-cols-4 gap-3">
            <?php
            $card('Total Actual Accommodation Cost', $yen($t['actual']), '', 'bg-blue-200 border-blue-400');
            $card('Paid', $yen($paidAll), '', 'bg-blue-100 border-blue-200');
            $card('Due Now', $yen($nowDue), '', 'bg-blue-200 border-blue-400');
            $card('Remaining Until End of Event', $yen($t['actual'] - $paidAll), '', 'bg-blue-100 border-blue-200');
            ?>
        </div>

        <!-- Progress -->
        <div class="px-6 grid grid-cols-2 gap-4 text-lg">
            <div class="border rounded-xl p-4 flex flex-col gap-2">
                <div class="flex justify-between"><b>Round 1: 30% Deposit</b><span><?php echo $yen($t['deposit_paid']); ?> / <?php echo $yen($t['deposit_target']); ?></span></div>
                <?php echo $bar($pct($t['deposit_paid'], $t['deposit_target']), '#f59e0b'); ?>
            </div>
            <div class="border rounded-xl p-4 flex flex-col gap-2">
                <div class="flex justify-between"><b>Paid vs. Total Actual Cost</b><span><?php echo $pct($paidAll, $t['actual']); ?>%</span></div>
                <?php echo $bar($pct($paidAll, $t['actual']), '#16a34a'); ?>
            </div>
        </div>

        <div class="px-6 grid grid-cols-3 gap-4">
            <!-- Per hotel -->
            <div class="col-span-2 flex flex-col gap-2">
                <h2 class="font-bold text-2xl text-black">Accommodation List</h2>
                <div class="overflow-x-auto border rounded-xl">
                    <table class="w-full text-sm">
                        <thead><tr class="bg-gray-200 text-black text-left">
                            <th class="p-2 text-lg">Accommodation</th><th class="p-2 text-right text-lg">Actual Cost</th><th class="p-2 text-right text-lg">Paid</th>
                            <th class="p-2 text-lg" style="width:110px"></th><th class="p-2 text-right text-lg whitespace-nowrap">Due Now</th>
                        </tr></thead>
                        <tbody>
                        <?php if (!$hotels): ?><tr><td colspan="5" class="p-4 text-center text-gray-400">No bookings yet</td></tr><?php endif; ?>
                        <?php foreach ($hotels as $hh): ?>
                            <tr class="border-t">
                                <td class="p-2"><?php echo h($hh['name']); ?>
                                    <span class="text-gray-400 text-xs"><?php echo h($hh['zone']); ?></span></td>
                                <td class="p-2 text-right"><?php echo $yen($hh['actual']); ?></td>
                                <td class="p-2 text-right"><?php echo $yen($hh['paid']); ?></td>
                                <td class="p-2"><?php echo $bar($pct($hh['paid'], $hh['actual']), '#16a34a'); ?></td>
                                <td class="p-2 text-right font-semibold <?php echo $hh['outstanding'] < 0 ? 'text-green-700' : ''; ?>"><?php echo $hh['outstanding'] != 0 ? $yen($hh['outstanding']) : '-'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex flex-col gap-2">
                <h2 class="font-bold text-lg text-gray-800">Billed to Teams (self-paid)</h2>
                <div class="border rounded-xl text-sm">
                    <?php if (!$summary['teams']): ?><div class="px-3 py-2 text-gray-400">None</div><?php endif; ?>
                    <?php foreach ($summary['teams'] as $name => $tm): ?>
                        <div class="flex justify-between px-3 py-2 border-b"><span><?php echo h($name); ?> <span class="text-xs text-gray-400"><?php echo (int)$tm['nights']; ?> nights</span></span><b><?php echo $yen($tm['amount']); ?></b></div>
                    <?php endforeach; ?>
                    <?php if ($summary['teams']): ?><div class="flex justify-between px-3 py-2 bg-gray-50"><span>Total</span><b><?php echo $yen($teamTotal); ?></b></div><?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>