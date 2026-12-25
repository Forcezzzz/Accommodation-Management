<?php
// Sport category picker, shared by multiple pages: requires $categories, $category_id, $picker_controller
$grouped = [];
foreach ($categories as $c) $grouped[$c['sport_name']][] = $c;
?>
<form action="index.php" method="get" class="flex flex-row items-center gap-3 w-full">
    <input type="hidden" name="controller" value="<?php echo h($picker_controller); ?>">
    <input type="hidden" name="action" value="<?php echo h($picker_action ?? 'index'); ?>">
    <label class="font-semibold text-black text-xl  whitespace-nowrap">Sport Category</label>
    <?php if (!empty($picker_search)): ?>
    <div style="position:relative">
        <input type="text" id="catSearch" placeholder="Search, e.g. volley, female..." autocomplete="off"
               class="h-11 px-4 rounded-xl bg-white border border-gray-300" style="width:260px">
        <div id="catSearchList" class="bg-white border border-gray-300 rounded-lg text-sm shadow-md"
             style="display:none;position:absolute;left:0;top:100%;margin-top:4px;z-index:40;width:360px;max-height:260px;overflow-y:auto;color:#1f2937"></div>
    </div>
    <?php endif; ?>
    <select name="cat" id="catSelect" onchange="this.form.submit()" class="flex-1 h-11 px-4 rounded-xl bg-white border border-gray-300">
        <option value="">-- Select Sport Category --</option>
        <?php foreach ($grouped as $sport => $cats): ?>
            <optgroup label="<?php echo h($sport); ?>">
                <?php foreach ($cats as $c): ?>
                    <option value="<?php echo (int)$c['category_id']; ?>" <?php echo (int)$c['category_id'] === (int)$category_id ? 'selected' : ''; ?>>
                        <?php echo h($c['sport_name'] . ' · ' . $c['category_name'] . ' (' . $c['stage_count'] . ' stages)'); ?>
                    </option>
                <?php endforeach; ?>
            </optgroup>
        <?php endforeach; ?>
    </select>
</form>
<?php if (!empty($picker_search)): ?>
<?php require("views/_select_search.php"); ?>
<script>selectSearch('catSearch', 'catSelect', 'catSearchList');</script>
<?php endif; ?>
