@props([
    'selector',
    'maxHeightMm' => 286,
    'densitySteps' => [],
])
<script>
    (function () {
        var densitySteps = @json($densitySteps);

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
                inner.style.width = '100%';

                if (densitySteps.length > 0) {
                    densitySteps.forEach(function (cls) {
                        sheet.classList.remove(cls);
                    });

                    if (inner.scrollHeight > maxInnerHeight) {
                        for (var i = 0; i < densitySteps.length; i++) {
                            var stepClass = densitySteps[i];
                            sheet.classList.add(stepClass);
                            if (inner.scrollHeight <= maxInnerHeight || i === densitySteps.length - 1) {
                                break;
                            }
                            sheet.classList.remove(stepClass);
                        }
                    }
                }

                var naturalHeight = inner.scrollHeight;
                if (naturalHeight > maxInnerHeight) {
                    var scale = Math.max(0.76, (maxInnerHeight - 4) / naturalHeight);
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
