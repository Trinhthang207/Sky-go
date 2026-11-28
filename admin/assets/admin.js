// Xác nhận trước khi xoá / thao tác nguy hiểm; mở-đóng sidebar trên mobile
document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
});
var burger = document.getElementById('burger');
if (burger) burger.addEventListener('click', function () {
    document.getElementById('sidebar').classList.toggle('open');
});
