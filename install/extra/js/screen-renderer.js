(function (window) {
    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function numberValue(value) {
        var n = Number(value);
        return isNaN(n) ? 0 : n;
    }

    function getItems(data) {
        if (!data) {
            return [];
        }
        if (Array.isArray(data)) {
            return data;
        }
        if (Array.isArray(data.items)) {
            return data.items;
        }
        return [];
    }

    function getTextValue(component) {
        var data = component.data || {};
        return data.text || component.title || '文本';
    }

    function formatDate(date, format) {
        var pad = function (value) {
            return value > 9 ? String(value) : '0' + value;
        };
        return (format || 'YYYY-MM-DD HH:mm:ss')
            .replace('YYYY', date.getFullYear())
            .replace('MM', pad(date.getMonth() + 1))
            .replace('DD', pad(date.getDate()))
            .replace('HH', pad(date.getHours()))
            .replace('mm', pad(date.getMinutes()))
            .replace('ss', pad(date.getSeconds()));
    }

    function clearComponentTimer(el) {
        if (el.__screenTimer) {
            clearInterval(el.__screenTimer);
            el.__screenTimer = null;
        }
    }

    function normalizeCanvas(canvas) {
        var rect = canvas.getBoundingClientRect();
        var ratio = window.devicePixelRatio || 1;
        canvas.width = Math.max(1, Math.floor(rect.width * ratio));
        canvas.height = Math.max(1, Math.floor(rect.height * ratio));
        var ctx = canvas.getContext('2d');
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        return { ctx: ctx, width: rect.width, height: rect.height };
    }

    function clearCanvas(ctx, width, height) {
        ctx.clearRect(0, 0, width, height);
    }

    function drawGrid(ctx, width, height) {
        ctx.strokeStyle = 'rgba(255,255,255,.06)';
        ctx.lineWidth = 1;
        for (var y = 12; y < height; y += 36) {
            ctx.beginPath();
            ctx.moveTo(0, y);
            ctx.lineTo(width, y);
            ctx.stroke();
        }
    }

    function drawBar(canvas, data, color) {
        var box = normalizeCanvas(canvas);
        var ctx = box.ctx;
        var width = box.width;
        var height = box.height;
        var items = getItems(data);
        var max = Math.max.apply(null, items.map(function (item) { return numberValue(item.value); }).concat([1]));
        clearCanvas(ctx, width, height);
        drawGrid(ctx, width, height);
        var gap = 18;
        var barWidth = Math.max(16, (width - gap * (items.length + 1)) / Math.max(1, items.length));
        items.forEach(function (item, index) {
            var value = numberValue(item.value);
            var h = (height - 54) * value / max;
            var x = gap + index * (barWidth + gap);
            var y = height - h - 30;
            var gradient = ctx.createLinearGradient(0, y, 0, height - 30);
            gradient.addColorStop(0, color || '#36d4ff');
            gradient.addColorStop(1, 'rgba(54,212,255,.18)');
            ctx.fillStyle = gradient;
            ctx.fillRect(x, y, barWidth, h);
            ctx.fillStyle = 'rgba(232,248,255,.92)';
            ctx.font = '12px Microsoft YaHei';
            ctx.textAlign = 'center';
            ctx.fillText(value, x + barWidth / 2, y - 8);
            ctx.fillStyle = 'rgba(232,248,255,.66)';
            ctx.fillText(String(item.name || ''), x + barWidth / 2, height - 10);
        });
    }

    function drawLine(canvas, data, color) {
        var box = normalizeCanvas(canvas);
        var ctx = box.ctx;
        var width = box.width;
        var height = box.height;
        var items = getItems(data);
        var max = Math.max.apply(null, items.map(function (item) { return numberValue(item.value); }).concat([1]));
        clearCanvas(ctx, width, height);
        drawGrid(ctx, width, height);
        if (items.length === 0) {
            return;
        }
        var points = items.map(function (item, index) {
            return {
                x: 24 + (width - 48) * index / Math.max(1, items.length - 1),
                y: height - 34 - (height - 58) * numberValue(item.value) / max,
                label: item.name,
                value: item.value
            };
        });
        ctx.beginPath();
        points.forEach(function (point, index) {
            if (index === 0) {
                ctx.moveTo(point.x, point.y);
            } else {
                ctx.lineTo(point.x, point.y);
            }
        });
        ctx.strokeStyle = color || '#f8c14a';
        ctx.lineWidth = 3;
        ctx.stroke();
        ctx.lineTo(points[points.length - 1].x, height - 28);
        ctx.lineTo(points[0].x, height - 28);
        ctx.closePath();
        var gradient = ctx.createLinearGradient(0, 0, 0, height);
        gradient.addColorStop(0, 'rgba(248,193,74,.28)');
        gradient.addColorStop(1, 'rgba(248,193,74,0)');
        ctx.fillStyle = gradient;
        ctx.fill();
        points.forEach(function (point) {
            ctx.beginPath();
            ctx.arc(point.x, point.y, 4, 0, Math.PI * 2);
            ctx.fillStyle = '#ffffff';
            ctx.fill();
            ctx.fillStyle = 'rgba(232,248,255,.66)';
            ctx.font = '12px Microsoft YaHei';
            ctx.textAlign = 'center';
            ctx.fillText(String(point.label || ''), point.x, height - 10);
        });
    }

    function drawPie(canvas, data) {
        var box = normalizeCanvas(canvas);
        var ctx = box.ctx;
        var width = box.width;
        var height = box.height;
        var items = getItems(data);
        var total = items.reduce(function (sum, item) { return sum + numberValue(item.value); }, 0) || 1;
        var colors = ['#36d4ff', '#30d7a2', '#f8c14a', '#ff7a59', '#9fa8ff', '#f067b4'];
        var radius = Math.max(24, Math.min(width, height) * 0.32);
        var cx = width * 0.34;
        var cy = height * 0.52;
        var start = -Math.PI / 2;
        clearCanvas(ctx, width, height);
        items.forEach(function (item, index) {
            var angle = Math.PI * 2 * numberValue(item.value) / total;
            ctx.beginPath();
            ctx.moveTo(cx, cy);
            ctx.arc(cx, cy, radius, start, start + angle);
            ctx.closePath();
            ctx.fillStyle = colors[index % colors.length];
            ctx.globalAlpha = .9;
            ctx.fill();
            start += angle;
        });
        ctx.globalAlpha = 1;
        ctx.beginPath();
        ctx.arc(cx, cy, radius * .52, 0, Math.PI * 2);
        ctx.fillStyle = '#07111f';
        ctx.fill();
        ctx.fillStyle = '#ffffff';
        ctx.font = '700 22px Microsoft YaHei';
        ctx.textAlign = 'center';
        ctx.fillText(String(total), cx, cy + 8);
        items.forEach(function (item, index) {
            var x = width * .62;
            var y = 34 + index * 28;
            ctx.fillStyle = colors[index % colors.length];
            ctx.fillRect(x, y - 10, 10, 10);
            ctx.fillStyle = 'rgba(232,248,255,.82)';
            ctx.font = '13px Microsoft YaHei';
            ctx.textAlign = 'left';
            ctx.fillText(String(item.name || '') + '  ' + item.value, x + 18, y);
        });
    }

    function drawGauge(canvas, data, color) {
        var box = normalizeCanvas(canvas);
        var ctx = box.ctx;
        var width = box.width;
        var height = box.height;
        var value = Math.max(0, Math.min(100, numberValue(data && data.value)));
        var radius = Math.min(width, height) * .36;
        var cx = width / 2;
        var cy = height * .62;
        clearCanvas(ctx, width, height);
        ctx.lineWidth = 18;
        ctx.lineCap = 'round';
        ctx.beginPath();
        ctx.arc(cx, cy, radius, Math.PI * .78, Math.PI * 2.22);
        ctx.strokeStyle = 'rgba(255,255,255,.12)';
        ctx.stroke();
        ctx.beginPath();
        ctx.arc(cx, cy, radius, Math.PI * .78, Math.PI * (.78 + 1.44 * value / 100));
        ctx.strokeStyle = color || '#30d7a2';
        ctx.stroke();
        ctx.fillStyle = '#ffffff';
        ctx.font = '700 38px Microsoft YaHei';
        ctx.textAlign = 'center';
        ctx.fillText(value + '%', cx, cy + 10);
    }

    function renderTable(data) {
        var columns = (data && data.columns) || ['名称', '数值'];
        var rows = (data && data.rows) || getItems(data).map(function (item) { return [item.name, item.value]; });
        var html = '<table class="screen-table"><thead><tr>';
        columns.forEach(function (column) {
            html += '<th>' + escapeHtml(column) + '</th>';
        });
        html += '</tr></thead><tbody>';
        rows.forEach(function (row) {
            html += '<tr>';
            row.forEach(function (cell) {
                html += '<td>' + escapeHtml(cell) + '</td>';
            });
            html += '</tr>';
        });
        return html + '</tbody></table>';
    }

    function renderComponentContent(el, component) {
        clearComponentTimer(el);
        var type = component.type || 'text';
        var data = component.data || {};
        var style = component.style || {};
        var color = style.color || '#36d4ff';
        if (type === 'text') {
            var mode = component.textMode || data.mode || 'normal';
            var textStyle = 'font-size:' + (style.fontSize || 32) + 'px;color:' + escapeHtml(style.color || '#e8f8ff') + ';justify-content:' + (style.align === 'left' ? 'flex-start' : style.align === 'right' ? 'flex-end' : 'center') + ';';
            if (mode === 'scroll') {
                el.innerHTML = '<div class="screen-text screen-text-scroll" style="' + textStyle + '"><span>' + escapeHtml(getTextValue(component)) + '</span></div>';
                return;
            }
            if (mode === 'time') {
                el.innerHTML = '<div class="screen-text" style="' + textStyle + '"><span class="screen-time-text"></span></div>';
                var target = el.querySelector('.screen-time-text');
                var renderTime = function () {
                    target.innerHTML = escapeHtml(formatDate(new Date(), data.format || 'YYYY-MM-DD HH:mm:ss'));
                };
                renderTime();
                el.__screenTimer = setInterval(renderTime, 1000);
                return;
            }
            el.innerHTML = '<div class="screen-text" style="' + textStyle + '">' + escapeHtml(getTextValue(component)) + '</div>';
            return;
        }
        if (type === 'image') {
            var imageUrl = data.url || '';
            if (!imageUrl) {
                el.innerHTML = '<div class="screen-empty">请设置图片地址</div>';
                return;
            }
            el.innerHTML = '<img class="screen-media screen-image" src="' + escapeHtml(imageUrl) + '" alt="' + escapeHtml(component.title || '图片') + '">';
            return;
        }
        if (type === 'video') {
            var videoUrl = data.url || '';
            if (!videoUrl) {
                el.innerHTML = '<div class="screen-empty">请设置视频地址</div>';
                return;
            }
            el.innerHTML = '<video class="screen-media screen-video" src="' + escapeHtml(videoUrl) + '"' + (data.autoplay === false ? '' : ' autoplay') + (data.loop === false ? '' : ' loop') + (data.muted === false ? '' : ' muted') + (data.controls ? ' controls' : '') + ' playsinline></video>';
            return;
        }
        var title = '<div class="screen-title">' + escapeHtml(component.title || '') + '</div>';
        if (type === 'stat') {
            el.innerHTML = title + '<div class="screen-stat-value">' + escapeHtml(data.value || 0) + '<span class="screen-stat-unit">' + escapeHtml(data.unit || '') + '</span></div><div class="screen-stat-trend">' + escapeHtml(data.trend || '实时更新') + '</div>';
            return;
        }
        if (type === 'table') {
            el.innerHTML = title + renderTable(data);
            return;
        }
        el.innerHTML = title + '<canvas class="screen-chart"></canvas>';
        var canvas = el.querySelector('canvas');
        if (type === 'bar') {
            drawBar(canvas, data, color);
        } else if (type === 'line') {
            drawLine(canvas, data, color);
        } else if (type === 'pie') {
            drawPie(canvas, data);
        } else if (type === 'gauge') {
            drawGauge(canvas, data, color);
        } else {
            el.innerHTML = '<div class="screen-empty">暂不支持的组件</div>';
        }
    }

    function renderAll(container, report, options) {
        options = options || {};
        var config = report.config || report;
        var width = Number(config.width || 1920);
        var height = Number(config.height || 1080);
        var boxWidth = container.clientWidth || window.innerWidth;
        var boxHeight = container.clientHeight || window.innerHeight;
        var scale = options.scale || Math.min(boxWidth / width, boxHeight / height);
        var oldTargets = container.querySelectorAll ? container.querySelectorAll('.screen-content') : [];
        oldTargets.forEach(function (target) {
            clearComponentTimer(target);
        });
        container.innerHTML = '';
        var stage = document.createElement('div');
        stage.className = 'screen-stage';
        stage.style.width = width + 'px';
        stage.style.height = height + 'px';
        stage.style.backgroundColor = config.background || '#07111f';
        if (config.backgroundImage) {
            stage.style.backgroundImage = 'linear-gradient(rgba(255,255,255,.025) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.025) 1px, transparent 1px), url("' + String(config.backgroundImage).replace(/"/g, '\\"') + '")';
            stage.style.backgroundSize = '42px 42px, 42px 42px, ' + (config.backgroundSize || 'cover');
            stage.style.backgroundPosition = 'left top, left top, center center';
            stage.style.backgroundRepeat = 'repeat, repeat, no-repeat';
        }
        stage.style.transform = 'scale(' + scale + ')';
        stage.style.left = ((boxWidth - width * scale) / 2) + 'px';
        stage.style.top = ((boxHeight - height * scale) / 2) + 'px';
        container.appendChild(stage);
        (config.components || []).forEach(function (component) {
            var item = document.createElement('div');
            item.className = 'screen-component';
            item.style.left = Number(component.x || 0) + 'px';
            item.style.top = Number(component.y || 0) + 'px';
            item.style.width = Number(component.w || 320) + 'px';
            item.style.height = Number(component.h || 180) + 'px';
            var content = document.createElement('div');
            content.className = 'screen-content';
            item.appendChild(content);
            stage.appendChild(item);
            renderComponentContent(content, component);
        });
        return stage;
    }

    window.ScreenRenderer = {
        renderAll: renderAll,
        renderComponentContent: renderComponentContent,
        drawBar: drawBar,
        drawLine: drawLine,
        drawPie: drawPie,
        drawGauge: drawGauge,
        escapeHtml: escapeHtml
    };
})(window);
