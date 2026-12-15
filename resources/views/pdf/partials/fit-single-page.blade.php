@props([
    'selector',
    'maxHeightMm' => 282,
])
<script>
    (function () {
        function fitSheetsToSinglePage() {
            var probe = document.createElement('div');
            probe.style.position = 'absolute';
            probe.style.visibility = 'hidden';
            probe.style.height = '{{ $maxHeightMm }}mm';
            document.body.appendChild(probe);
            var maxInnerHeight = probe.getBoundingClientRect().height || 1050;
            probe.remove();

            document.querySelectorAll(@json($selector)).forEach(function (sheet) {
                var inner = sheet.querySelector('.sheet-inner');
                if (!inner) {
                    return;
                }
                inner.style.zoom = '1';
                var naturalHeight = inner.scrollHeight;
                if (naturalHeight > maxInnerHeight) {
                    var scale = Math.max(0.58, (maxInnerHeight - 6) / naturalHeight);
                    inner.style.zoom = scale.toFixed(4);
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fitSheetsToSinglePage);
        } else {
            fitSheetsToSinglePage();
        }
        window.addEventListener('load', fitSheetsToSinglePage);
        window.addEventListener('beforeprint', fitSheetsToSinglePage);
    })();
</script>
