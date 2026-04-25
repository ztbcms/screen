<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>数据大屏</title>
    <link rel="stylesheet" href="/statics/extra/screen/css/screen.css">
    <script src="/statics/extra/screen/js/screen-renderer.js"></script>
</head>
<body class="screen-viewer-page">
<div id="screenWrap" class="screen-stage-wrap">
    <div id="screenLoading" class="screen-empty">正在加载数据大屏...</div>
</div>

<script>
    (function () {
        var reportCode = '<?php echo htmlspecialchars($report_code ?? 'demo', ENT_QUOTES); ?>';
        var wrap = document.getElementById('screenWrap');
        var report = null;
        var timers = {};

        function request(url, callback) {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', url, true);
            xhr.onreadystatechange = function () {
                if (xhr.readyState !== 4) {
                    return;
                }
                try {
                    callback(JSON.parse(xhr.responseText));
                } catch (e) {
                    callback({status: false, msg: '数据解析失败'});
                }
            };
            xhr.send();
        }

        function render() {
            if (!report) {
                return;
            }
            window.ScreenRenderer.renderAll(wrap, report);
        }

        function refreshSource(component) {
            if (!component.source_code) {
                return;
            }
            request('/screen/viewer/data?source_code=' + encodeURIComponent(component.source_code), function (res) {
                if (res.status) {
                    component.data = res.data || {};
                    render();
                }
            });
        }

        function startRealtime() {
            Object.keys(timers).forEach(function (key) {
                clearInterval(timers[key]);
            });
            timers = {};
            (report.config.components || []).forEach(function (component) {
                if (!component.source_code) {
                    return;
                }
                refreshSource(component);
                var seconds = Math.max(5, Number(component.refresh_seconds || 30));
                timers[component.id] = setInterval(function () {
                    refreshSource(component);
                }, seconds * 1000);
            });
        }

        request('/screen/viewer/report?code=' + encodeURIComponent(reportCode), function (res) {
            if (!res.status) {
                wrap.innerHTML = '<div class="screen-empty">' + window.ScreenRenderer.escapeHtml(res.msg || '大屏不存在') + '</div>';
                return;
            }
            report = res.data;
            render();
            startRealtime();
        });

        window.addEventListener('resize', render);
        document.addEventListener('keydown', function (event) {
            if (event.key === 'F11') {
                return;
            }
            if (event.key === 'f' || event.key === 'F') {
                var el = document.documentElement;
                if (el.requestFullscreen) {
                    el.requestFullscreen();
                }
            }
        });
    })();
</script>
</body>
</html>
