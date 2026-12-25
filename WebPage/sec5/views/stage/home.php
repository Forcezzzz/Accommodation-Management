
<style>
  .sport-chevron {
    transition: transform .2s ease;
  }

  details[open]>summary .sport-chevron {
    transform: rotate(180deg);
  }
</style>

<div class="flex flex-col gap-3 items-center justify-center">
  <div class="flex flex-col w-full max-w-[700px] rounded-2xl bg-white items-center justify-center">

    <!-- header + search -->
    <div class="w-full text-white h-20 bg-blue-600 px-5 rounded-t-2xl flex flex-row items-center justify-between">
      <h1 class="w-1/4 font-bold text-4xl">Stage</h1>
      <form action="index.php" method="get" class="w-2/4 gap-2 h-full flex items-center justify-center">
        <input type="hidden" name="controller" value="stage">
        <input type="hidden" name="action" value="search">
        <input type="text" name="name" value="<?= htmlspecialchars($_GET['name'] ?? '') ?>"
          class="rounded-full px-5 h-2/3 w-full bg-white text-black" placeholder="Search sport / category / stage">
        <div class="flex flex-row h-2/3 px-3 justify-center items-center rounded-full bg-blue-400">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
            stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round"
              d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
          </svg>
          <input type="submit" value=" search" class="text-2xl cursor-pointer ">
        </div>

      </form>
    </div>

    <?php if (($_GET['error'] ?? '') === 'in_use'): ?>
      <div class="w-full px-4 pt-4">
        <div class="bg-red-100 text-red-700 rounded-xl p-3">Cannot delete because other records still reference this stage.</div>
      </div>
    <?php endif; ?>

    <?php if (($_GET['error'] ?? '') === 'save_failed'): ?>
      <div class="w-full px-4 pt-4">
        <div class="bg-red-100 text-red-700 rounded-xl p-3">Failed to save. Please try again.</div>
      </div>
    <?php endif; ?>

    <div class="p-4 w-full space-y-3">
      <?php foreach ($sports as $sport): ?>
        <!-- Level 1: Sport -->
        <details class="group bg-white rounded-xl shadow border border-gray-200 overflow-hidden">
          <summary class="flex items-center gap-4 p-4 cursor-pointer list-none hover:bg-gray-50">
            <img src="image/<?= htmlspecialchars(strtolower($sport['image_path'])) ?>.png"
              alt="<?= htmlspecialchars($sport['image_path']) ?>" class="w-10 h-10 object-contain">
            <h3 class="flex-1 text-xl font-semibold"><?= htmlspecialchars($sport['name']) ?></h3>
            <svg class="sport-chevron w-5 h-5 text-gray-500 shrink-0" fill="none" stroke="currentColor"
              viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
          </summary>

          <div class="border-t border-gray-200 bg-gray-50 p-3 space-y-2">
            <?php if (empty($sport['categories'])): ?>
              <p class="text-gray-400 text-sm">No categories available yet.</p>
            <?php endif; ?>

            <?php foreach ($sport['categories'] as $cat): ?>
              <!-- Level 2: Category -->
              <details class="bg-white rounded-lg border border-gray-200 overflow-hidden">
                <summary class="flex items-center gap-3 px-3 py-3 cursor-pointer list-none hover:bg-gray-50">
                  <span class="flex-1 font-medium text-gray-700">
                    <?= htmlspecialchars(ucwords(str_replace('_', ' ', $cat['name']))) ?>
                    <span class="text-lg text-gray-400">(<?= count($cat['stages']) ?>)</span>
                  </span>
                  <a onclick='event.preventDefault(); event.stopPropagation(); openAddStageModal(<?= (int) $cat["id"] ?>, <?= htmlspecialchars(json_encode(ucwords(str_replace("_", " ", $cat["name"]))), ENT_QUOTES) ?>)'
                    class="bg-blue-500 text-white rounded-full px-6 py-2 text-lg cursor-pointer">+ Add</a>
                  <svg class="sport-chevron w-4 h-4 text-gray-500 shrink-0" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                  </svg>
                </summary>

                <div class="border-t border-gray-200 bg-gray-50 p-3">
                  <?php if (empty($cat['stages'])): ?>
                    <p class="text-gray-400 text-sm">No stages available yet.</p>
                  <?php else: ?>
                    <ul class="space-y-2">
                      <?php foreach ($cat['stages'] as $st): ?>
                        <!-- Level 3: Stage -->
                        <li
                          class="px-3 py-2 rounded-lg bg-white border border-gray-200 text-gray-700 flex flex-row items-center justify-between gap-3">
                          <div class="flex-1">
                            <p class="font-semibold"><?= htmlspecialchars($st['name']) ?></p>
                            <p class="text-sm text-gray-500">
                              <?php if ($st['start_date']): ?>
                                <?= date('d M Y', strtotime($st['start_date'])) ?>
                                <?php if ($st['end_date'] && $st['end_date'] !== $st['start_date']): ?>
                                  – <?= date('d M Y', strtotime($st['end_date'])) ?>
                                <?php endif; ?>
                              <?php else: ?>
                                Date not yet scheduled
                              <?php endif; ?>
                              · <?= $st['count_team'] ?> teams
                            </p>

                            <p class="text-sm text-gray-500 flex flex-row items-start gap-1 mt-0.5">
                              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                stroke="currentColor" class="size-4 mt-0.5 shrink-0">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                              </svg>
                              <?php if (empty($st['arenas'])): ?>
                                <span class="text-gray-400">No arenas assigned yet.</span>
                              <?php else: ?>
                                <span>
                                  <?= htmlspecialchars(implode(' / ', $st['arenas'])) ?>
                                </span>
                              <?php endif; ?>
                            </p>
                            </p>
                          </div>
                          <div class="flex flex-row items-center gap-3">
                            <a class="text-yellow-700 cursor-pointer"
                              onclick='openEditStageModal(<?= (int) $st["id"] ?>, <?= htmlspecialchars(json_encode($st["name"]), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($st["start_date"] ?? ""), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($st["end_date"] ?? ""), ENT_QUOTES) ?>, <?= (int) $st["count_team"] ?>, <?= htmlspecialchars(json_encode($st["arena_ids"] ?? []), ENT_QUOTES) ?>)'>
                              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                stroke="currentColor" class="size-6">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                  d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                              </svg>
                            </a>
                            <a class="text-red-700 cursor-pointer"
                              onclick='openDeleteStageModal(<?= (int) $st["id"] ?>, <?= htmlspecialchars(json_encode($st["name"]), ENT_QUOTES) ?>, <?= (int) $st["slot_count"] ?>, <?= (int) $st["team_in_slot"] ?>, <?= (int) $st["related_count"] ?>, <?= count($st["arena_ids"] ?? []) ?>)'>
                              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                stroke="currentColor" class="size-6">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                  d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                              </svg>
                            </a>
                          </div>
                        </li>
                      <?php endforeach; ?>
                    </ul>
                  <?php endif; ?>
                </div>
              </details>
            <?php endforeach; ?>
          </div>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Add / Edit modal (uses the same form; JavaScript changes the action) -->
<div id="stageModal" class="hidden fixed inset-0 bg-black/50 items-center justify-center z-50">
  <div class="bg-gray-100 rounded-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
    <form id="stageForm" method="post" class="flex flex-col items-center justify-center">
      <input type="hidden" name="id" id="stageId">
      <input type="hidden" name="category_id" id="stageCategoryId">

      <div class="bg-blue-600 w-full h-20 rounded-t-2xl flex items-center justify-center">
        <p id="stageTitle" class="font-bold text-4xl text-white">Add Stage</p>
      </div>

      <div class="w-full p-8 space-y-3">
        <p id="stageCategoryLabel" class="text-gray-500"></p>
        <input type="text" name="name" id="stageName" required placeholder="Stage name"
          class="rounded-full px-6 h-14 w-full bg-white text-black">
        <div class="flex flex-row gap-3">
          <div class="w-1/2">
            <p class="px-2 text-sm">Start date</p>
            <input type="date" name="start_date" id="stageStart"
              class="rounded-full px-5 h-14 w-full bg-white text-black">
          </div>
          <div class="w-1/2">
            <p class="px-2 text-sm">End date</p>
            <input type="date" name="end_date" id="stageEnd" class="rounded-full px-5 h-14 w-full bg-white text-black">
          </div>
        </div>
        <div>
          <p class="px-2 text-sm">Teams</p>
          <input type="number" name="count_team" id="stageCount" min="0" value="0" required
            class="rounded-full px-6 h-14 w-full bg-white text-black">
        </div>
        <div>
          <p class="px-2 text-sm">Arenas (select multiple)</p>
          <div class="max-h-48 overflow-y-auto bg-white rounded-2xl p-3 space-y-1">
            <?php if (empty($arenas)): ?>
              <p class="text-gray-400 text-sm">No arenas available yet.</p>
            <?php endif; ?>
            <?php foreach ($arenas as $a): ?>
              <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="arena_ids[]" value="<?= (int) $a['id'] ?>" class="stage-arena-cb">
                <span><?= htmlspecialchars($a['name']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="bg-gray-200 flex flex-row p-4 w-full rounded-b-2xl items-center justify-end gap-2">
        <button type="button" onclick="closeModal('stageModal')" class="px-3 h-14 rounded-2xl">Cancel</button>
        <input type="submit" value="Save"
          class="bg-blue-600 px-3 h-14 w-32 rounded-2xl text-2xl text-white cursor-pointer">
      </div>
    </form>
  </div>
</div>

<!-- Delete modal -->
<div id="deleteStageModal" class="hidden fixed inset-0 bg-black/50 items-center justify-center z-50">
  <div class="bg-gray-100 rounded-2xl w-full max-w-lg">
    <form action="index.php?controller=stage&action=deleteStage" method="post"
      class="flex flex-col items-center justify-center">
      <input type="hidden" name="id" id="deleteStageId">
      <div class="bg-red-500 w-full h-20 rounded-t-2xl flex items-center justify-center">
        <p class="font-bold text-4xl text-white">Delete</p>
      </div>
      <div class="w-full px-6 py-4">
        <p class="text-2xl font-bold">Are you sure you want to delete?</p>
        <input type="text" id="deleteStageName" readonly class="mt-4 rounded-full px-6 h-14 w-full bg-white text-black">
        <p id="deleteStageWarn" class="hidden mt-3 bg-red-100 text-black rounded-xl p-3"></p>
      </div>
      <div class="bg-gray-200 flex flex-row p-4 w-full rounded-b-2xl items-center justify-end gap-2">
        <button type="button" onclick="closeModal('deleteStageModal')" class="px-3 h-14 rounded-2xl">Cancel</button>
        <input type="submit" value="Confirm!"
          class="bg-red-500 px-3 h-14 w-32 rounded-2xl text-2xl text-white cursor-pointer">
      </div>
    </form>
  </div>
</div>

<script>
  function openModal(id) { const m = document.getElementById(id); m.classList.remove('hidden'); m.classList.add('flex'); }
  function closeModal(id) { const m = document.getElementById(id); m.classList.add('hidden'); m.classList.remove('flex'); }

  function setStageArenas(ids) {
    const selected = new Set((ids || []).map(String));
    document.querySelectorAll('.stage-arena-cb').forEach(cb => { cb.checked = selected.has(cb.value); });
  }

  function openAddStageModal(categoryId, categoryName) {
    document.getElementById('stageForm').action = 'index.php?controller=stage&action=newStage';
    document.getElementById('stageTitle').textContent = 'Add Stage';
    document.getElementById('stageCategoryId').value = categoryId;
    document.getElementById('stageCategoryLabel').textContent = 'Category: ' + categoryName;
    document.getElementById('stageId').value = '';
    document.getElementById('stageName').value = '';
    document.getElementById('stageStart').value = '';
    document.getElementById('stageEnd').value = '';
    document.getElementById('stageCount').value = 0;
    setStageArenas([]);
    openModal('stageModal');
  }

  function openEditStageModal(id, name, start, end, count, arenaIds) {
    document.getElementById('stageForm').action = 'index.php?controller=stage&action=editStage';
    document.getElementById('stageTitle').textContent = 'Edit Stage';
    document.getElementById('stageCategoryId').value = '';
    document.getElementById('stageCategoryLabel').textContent = '';
    document.getElementById('stageId').value = id;
    document.getElementById('stageName').value = name;
    document.getElementById('stageStart').value = start;
    document.getElementById('stageEnd').value = end;
    document.getElementById('stageCount').value = count;
    setStageArenas(arenaIds);
    openModal('stageModal');
  }

  function openDeleteStageModal(id, name, slotCount, teamCount, relatedCount, arenaCount) {
    document.getElementById('deleteStageId').value = id;
    document.getElementById('deleteStageName').value = name;
    const warn = document.getElementById('deleteStageWarn');
    const parts = [];
    if (slotCount > 0) {
      let t = slotCount + ' slots (with ' + teamCount + ' teams assigned)';
      if (relatedCount > 0) t += ' and ' + relatedCount + ' related accommodation/payment records';
      parts.push(t);
    }
    if (arenaCount > 0) {
      parts.push(arenaCount + ' assigned arenas (only the association with this stage will be removed; the arenas themselves will not be deleted)');
    }
    if (parts.length > 0) {
      warn.textContent = 'Deleting this stage will also delete its associated data.';
      warn.classList.remove('hidden');
    } else {
      warn.textContent = '';
      warn.classList.add('hidden');
    }
    openModal('deleteStageModal');
  }
</script>
