<?php
// ช่องพิมพ์ค้นหาสำหรับ dropdown: พิมพ์แล้วขึ้นรายการที่ตรง กดเลือก = ตั้งค่า dropdown แล้วส่งฟอร์ม
// ใช้: require("views/_select_search.php"); แล้ว selectSearch('ช่องพิมพ์', 'dropdown', 'กล่องรายการ')
if (!defined('SEC2_SELECT_SEARCH')):
    define('SEC2_SELECT_SEARCH', 1); ?>
<script>
function selectSearch(inputId, selectId, listId) {
    const box = document.getElementById(inputId), sel = document.getElementById(selectId), list = document.getElementById(listId);
    if (!box || !sel || !list) return;
    const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const opts = () => Array.from(sel.options).filter(o => o.value !== '');
    function pick(v) { sel.value = v; list.style.display = 'none'; sel.form.submit(); }
    function render() {
        const q = box.value.trim().toLowerCase();
        if (!q) { list.style.display = 'none'; return; }
        const hits = opts().filter(o => (o.text + ' ' + (o.parentNode.label || '')).toLowerCase().includes(q)).slice(0, 30);
        list.innerHTML = hits.length
            ? hits.map(o => '<div data-v="' + esc(o.value) + '" class="px-3 py-2 border-b cursor-pointer hover:bg-blue-50">' + esc(o.text.trim())
                + (o.parentNode.label ? ' <span class="text-xs text-gray-400">' + esc(o.parentNode.label) + '</span>' : '') + '</div>').join('')
            : '<div class="px-3 py-2 text-gray-400">Not found</div>';
        list.style.display = '';
    }
    box.addEventListener('input', render);
    box.addEventListener('focus', render);
    box.addEventListener('keydown', e => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const first = list.querySelector('[data-v]');
        if (first) pick(first.dataset.v);
    });
    list.addEventListener('mousedown', e => { const d = e.target.closest('[data-v]'); if (d) { e.preventDefault(); pick(d.dataset.v); } });
    box.addEventListener('blur', () => setTimeout(() => list.style.display = 'none', 150));
}
</script>
<?php endif; ?>
