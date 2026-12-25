
<style>
  .sport-chevron {
    transition: transform .2s ease;
  }

  details[open]>summary .sport-chevron {
    transform: rotate(180deg);
  }
</style>

<div class="flex flex-col gap-3 items-center justify-center">
    <h1 class="text-2xl font-bold">
      Phattiyaphan Jongkulsthitchai 6720502239 Group 12
    </h1>

  <div class="flex flex-col w-full max-w-[700px] rounded-2xl bg-white items-center justify-center">

    <!-- header + search -->
    <div class="w-full text-white h-20 bg-blue-600 px-5 rounded-t-2xl flex flex-row items-center justify-between">
      <h1 class="w-1/3 font-bold text-4xl">Dashboard</h1>
      <form action="index.php" method="get" class="w-2/3 gap-2 h-full flex items-center justify-center">
        <input type="hidden" name="controller" value="pages">
        <input type="hidden" name="action" value="home">
        <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>"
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

    <!-- Summary cards -->
    <div class="w-full px-4 pt-4 grid grid-cols-3 gap-3">
      <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 text-center">
        <div class="text-gray-500 text-sm">Total Sports</div>
        <div class="text-4xl font-bold text-blue-600"><?= (int) $summary['total_sports'] ?></div>
      </div>
      <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 text-center">
        <div class="text-gray-500 text-sm">Total Categories</div>
        <div class="text-4xl font-bold text-green-600"><?= (int) $summary['total_categories'] ?></div>
      </div>
      <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 text-center">
        <div class="text-gray-500 text-sm">Total Stages</div>
        <div class="text-4xl font-bold text-orange-500"><?= (int) $summary['total_stages'] ?></div>
      </div>
    </div>

    <?php if ($keyword !== ''): ?>
      <div class="w-full px-4 pt-4">
        <div class="bg-blue-50 text-blue-700 rounded-xl p-3 flex flex-row items-center justify-between">
          <span>Search results for "<?= htmlspecialchars($keyword) ?>": <?= count($sports) ?> sports found</span>
          <a href="index.php?controller=pages&action=home" class="underline">Clear Search</a>
        </div>
      </div>
    <?php endif; ?>

    <div class="p-4 w-full space-y-3">
      <?php if (empty($sports)): ?>
        <p class="text-gray-400 text-center py-6">No data found.</p>
      <?php endif; ?>

      <?php foreach ($sports as $sport): ?>
        <!-- Level 1: Sport -->
        <details <?= $keyword !== '' ? 'open' : '' ?>
          class="group bg-white rounded-xl shadow border border-gray-200 overflow-hidden">
          <summary class="flex items-center gap-4 p-4 cursor-pointer list-none hover:bg-gray-50">
            <img src="image/<?= htmlspecialchars(strtolower($sport['image_path'])) ?>.png"
              alt="<?= htmlspecialchars($sport['image_path']) ?>" class="w-10 h-10 object-contain"
              onerror="this.style.display='none'">
            <h3 class="flex-1 text-xl font-semibold">
              <?= htmlspecialchars($sport['name']) ?>
              <span class="text-sm font-normal text-gray-400">
                (<?= count($sport['categories']) ?> categories · <?= (int) $sport['stage_total'] ?> stages)
              </span>
            </h3>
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
              <details <?= $keyword !== '' ? 'open' : '' ?> class="bg-white rounded-lg border border-gray-200 overflow-hidden">
                <summary class="flex items-center gap-3 px-3 py-3 cursor-pointer list-none hover:bg-gray-50">
                  <span class="flex-1 font-medium text-gray-700">
                    <?= htmlspecialchars(ucwords(str_replace('_', ' ', $cat['name']))) ?>
                    <span class="text-lg text-gray-400">(<?= count($cat['stages']) ?>)</span>
                  </span>
                  <svg class="sport-chevron w-4 h-4 text-gray-500 shrink-0" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                  </svg>
                </summary>

                <div class="border-t border-gray-200 bg-gray-50 p-3">
                  <?php if (empty($cat['stages'])): ?>
                    <p class="text-gray-400 text-sm">No stage available yet.</p>
                  <?php else: ?>
                    <ul class="space-y-2">
                      <?php foreach ($cat['stages'] as $st): ?>
                        <!-- Level 3: Competition Event (Stage) -->
                        <li class="px-3 py-2 rounded-lg bg-white border border-gray-200 text-gray-700">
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
                            · <?= (int) $st['count_team'] ?> teams
                          </p>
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
