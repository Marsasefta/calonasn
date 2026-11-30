<!-- Themes Min JS -->
<script src="/build/assets/js/vendors.min.js"></script>
<script src="/build/assets/js/changelog.js"></script>
<!-- Theme JS -->
<script src="/build/assets/js/main.js"></script>
<script>
(function () {
    let lastRefresh = Date.now();
    const refreshCsrfToken = () => {
        if (Date.now() - lastRefresh < 60000) return;
        lastRefresh = Date.now();
        fetch('{{ route('csrf.refresh') }}', {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then((res) => (res.ok ? res.json() : null))
        .then((data) => {
            if (!data || !data.token) return;
            document.querySelectorAll('input[name="_token"]').forEach((el) => {
                el.value = data.token;
            });
            const meta = document.querySelector('meta[name="csrf-token"]');
            if (meta) meta.setAttribute('content', data.token);
        })
        .catch(() => {});
    };

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            refreshCsrfToken();
        }
    });
    window.addEventListener('focus', refreshCsrfToken);
})();
</script>

