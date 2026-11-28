// main.js — tăng/giảm số lượng vé ở trang chi tiết
function stepQty(delta) {
    var el = document.getElementById('qty');
    if (!el) return;
    var v = parseInt(el.value, 10) + delta;
    var max = parseInt(el.max, 10) || 9;
    el.value = Math.min(Math.max(v, 1), max);
}
