<script>
(function () {
    var input = document.getElementById('waktu');
    var out = document.getElementById('hari-preview');
    if (!input || !out) return;
    var hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    function render() {
        var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(input.value);
        out.textContent = m ? hari[new Date(+m[1], +m[2] - 1, +m[3]).getDay()] : '-';
    }
    input.addEventListener('input', render);
    input.addEventListener('change', render);
    render();
})();
</script>
