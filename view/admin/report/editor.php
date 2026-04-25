<link rel="stylesheet" href="/statics/extra/screen/css/screen.css">
<script src="/statics/extra/screen/js/screen-renderer.js"></script>

<div id="app" class="screen-editor" v-cloak>
    <div class="editor-header">
        <div class="editor-title">
            <span>数据大屏设计器</span>
            <small>{{ form.report_code || '未保存' }}</small>
        </div>
        <div class="editor-actions">
            <el-input size="small" v-model="form.title" placeholder="大屏名称" style="width: 220px;"></el-input>
            <el-input size="small" v-model="form.report_code" placeholder="编码，可留空自动生成" style="width: 220px;"></el-input>
            <el-switch v-model="form.status" active-text="发布" inactive-text="草稿" :active-value="1" :inactive-value="0"></el-switch>
            <el-button size="small" type="primary" icon="el-icon-check" @click="save(false)">保存</el-button>
            <el-button size="small" icon="el-icon-view" @click="save(true)">保存并预览</el-button>
        </div>
    </div>

    <div class="editor-body">
        <aside class="editor-left">
            <div class="panel-title">组件库</div>
            <div
                v-for="item in palette"
                :key="item.type + '_' + (item.textMode || '')"
                class="palette-item"
                draggable="true"
                @dragstart="dragPalette(item, $event)">
                <i :class="item.icon"></i>
                <span>{{ item.label }}</span>
            </div>
            <div class="panel-title panel-gap">画布</div>
            <el-form label-position="top" size="mini">
                <el-form-item label="宽度">
                    <el-input-number v-model="config.width" :min="800" :step="20" controls-position="right"></el-input-number>
                </el-form-item>
                <el-form-item label="高度">
                    <el-input-number v-model="config.height" :min="450" :step="20" controls-position="right"></el-input-number>
                </el-form-item>
                <el-form-item label="背景">
                    <el-color-picker v-model="config.background"></el-color-picker>
                </el-form-item>
                <el-form-item label="背景图地址">
                    <el-input v-model="config.backgroundImage" placeholder="图片URL，可留空"></el-input>
                </el-form-item>
                <el-form-item label="背景图模式">
                    <el-select v-model="config.backgroundSize" placeholder="背景图模式">
                        <el-option label="覆盖画布" value="cover"></el-option>
                        <el-option label="完整显示" value="contain"></el-option>
                        <el-option label="原始尺寸" value="auto"></el-option>
                    </el-select>
                </el-form-item>
            </el-form>
        </aside>

        <main class="editor-center" @dragover.prevent @drop="dropComponent">
            <div class="canvas-scroll">
                <div class="canvas-shell" :style="{width: config.width * canvasScale + 'px', height: config.height * canvasScale + 'px'}">
                    <div
                        class="screen-stage editor-stage"
                        :style="stageStyle"
                        @mousedown.self="selectComponent(null)">
                        <div
                            v-for="component in config.components"
                            :key="component.id"
                            class="screen-component editor-item"
                            :class="{active: selected && selected.id === component.id}"
                            :style="componentStyle(component)"
                            @mousedown.stop="startMove(component, $event)"
                            @click.stop="selectComponent(component)">
                            <div class="screen-content screen-render-target" :data-id="component.id"></div>
                            <span class="resize-handle" @mousedown.stop="startResize(component, $event)"></span>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <aside class="editor-right">
            <template v-if="selected">
                <div class="panel-title">组件属性</div>
                <el-form label-position="top" size="mini">
                    <el-form-item label="标题">
                        <el-input v-model="selected.title"></el-input>
                    </el-form-item>
                    <div class="form-grid">
                        <el-form-item label="X"><el-input-number v-model="selected.x" controls-position="right"></el-input-number></el-form-item>
                        <el-form-item label="Y"><el-input-number v-model="selected.y" controls-position="right"></el-input-number></el-form-item>
                        <el-form-item label="宽"><el-input-number v-model="selected.w" :min="80" controls-position="right"></el-input-number></el-form-item>
                        <el-form-item label="高"><el-input-number v-model="selected.h" :min="60" controls-position="right"></el-input-number></el-form-item>
                    </div>
                    <el-form-item label="主色">
                        <el-color-picker v-model="selected.style.color"></el-color-picker>
                    </el-form-item>
                    <template v-if="selected.type === 'text'">
                        <el-form-item label="文本类型">
                            <el-radio-group v-model="selected.textMode">
                                <el-radio-button label="normal">纯文本</el-radio-button>
                                <el-radio-button label="scroll">滚动文本</el-radio-button>
                                <el-radio-button label="time">当前时间</el-radio-button>
                            </el-radio-group>
                        </el-form-item>
                        <el-form-item label="显示文本" v-if="selected.textMode !== 'time'">
                            <el-input v-model="selected.data.text" placeholder="请输入显示文本"></el-input>
                        </el-form-item>
                        <el-form-item label="时间格式" v-if="selected.textMode === 'time'">
                            <el-input v-model="selected.data.format" placeholder="YYYY-MM-DD HH:mm:ss"></el-input>
                        </el-form-item>
                        <el-form-item label="字号">
                            <el-input-number v-model="selected.style.fontSize" :min="12" controls-position="right"></el-input-number>
                        </el-form-item>
                        <el-form-item label="对齐">
                            <el-radio-group v-model="selected.style.align">
                                <el-radio-button label="left">左</el-radio-button>
                                <el-radio-button label="center">中</el-radio-button>
                                <el-radio-button label="right">右</el-radio-button>
                            </el-radio-group>
                        </el-form-item>
                    </template>
                    <template v-if="selected.type === 'image'">
                        <el-form-item label="图片地址">
                            <el-input v-model="selected.data.url" placeholder="请输入图片URL"></el-input>
                        </el-form-item>
                    </template>
                    <template v-if="selected.type === 'video'">
                        <el-form-item label="视频地址">
                            <el-input v-model="selected.data.url" placeholder="请输入视频URL"></el-input>
                        </el-form-item>
                        <el-form-item label="播放设置">
                            <el-checkbox v-model="selected.data.autoplay">自动播放</el-checkbox>
                            <el-checkbox v-model="selected.data.loop">循环</el-checkbox>
                            <el-checkbox v-model="selected.data.muted">静音</el-checkbox>
                            <el-checkbox v-model="selected.data.controls">显示控制条</el-checkbox>
                        </el-form-item>
                    </template>
                    <el-form-item label="绑定数据源" v-if="selected.type !== 'image' && selected.type !== 'video'">
                        <el-select v-model="selected.source_code" clearable placeholder="不绑定">
                            <el-option v-for="source in datasourceList" :key="source.source_code" :label="source.name + ' / ' + source.source_code" :value="source.source_code"></el-option>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="本地数据">
                        <el-input type="textarea" :rows="8" v-model="selectedDataText"></el-input>
                    </el-form-item>
                </el-form>
                <div class="right-actions">
                    <el-button size="mini" icon="el-icon-document-copy" @click="copyComponent">复制</el-button>
                    <el-button size="mini" type="danger" icon="el-icon-delete" @click="deleteComponent">删除</el-button>
                </div>
            </template>
            <template v-else>
                <div class="empty-panel">选择一个组件后可编辑属性</div>
            </template>
        </aside>
    </div>
</div>

<style>
    html, body {
        height: 100%;
    }
    body {
        overflow: hidden;
    }
    .screen-editor {
        height: 100vh;
        background: #0b111a;
        color: #dbefff;
        font-family: "Microsoft YaHei", "PingFang SC", sans-serif;
    }
    .editor-header {
        height: 56px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 14px;
        background: #121a25;
        border-bottom: 1px solid rgba(255, 255, 255, .08);
        box-sizing: border-box;
    }
    .editor-title {
        display: flex;
        flex-direction: column;
        gap: 2px;
        font-size: 17px;
        font-weight: 700;
    }
    .editor-title small {
        color: #7c8fa4;
        font-size: 12px;
        font-weight: 400;
    }
    .editor-actions {
        display: flex;
        gap: 10px;
        align-items: center;
    }
    .editor-body {
        height: calc(100vh - 56px);
        display: grid;
        grid-template-columns: 210px 1fr 320px;
    }
    .editor-left,
    .editor-right {
        background: #111923;
        border-right: 1px solid rgba(255, 255, 255, .08);
        padding: 14px;
        box-sizing: border-box;
        overflow-y: auto;
    }
    .editor-right {
        border-right: 0;
        border-left: 1px solid rgba(255, 255, 255, .08);
    }
    .panel-title {
        margin-bottom: 10px;
        color: #8fc8dc;
        font-size: 13px;
    }
    .panel-gap {
        margin-top: 24px;
    }
    .palette-item {
        height: 42px;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 0 12px;
        margin-bottom: 8px;
        cursor: grab;
        color: #e8f8ff;
        border: 1px solid rgba(54, 212, 255, .16);
        background: rgba(54, 212, 255, .06);
    }
    .palette-item:hover {
        border-color: rgba(54, 212, 255, .54);
        background: rgba(54, 212, 255, .12);
    }
    .editor-center {
        position: relative;
        overflow: hidden;
        background: #090e15;
    }
    .canvas-scroll {
        position: absolute;
        inset: 0;
        overflow: auto;
        padding: 36px;
        box-sizing: border-box;
    }
    .canvas-shell {
        position: relative;
        margin: 0 auto;
    }
    .editor-stage {
        left: 0 !important;
        top: 0 !important;
        transform-origin: left top;
        box-shadow: 0 24px 80px rgba(0, 0, 0, .38);
    }
    .editor-item {
        cursor: move;
    }
    .editor-item.active {
        outline: 2px solid #f8c14a;
        outline-offset: 2px;
    }
    .resize-handle {
        position: absolute;
        right: 0;
        bottom: 0;
        width: 14px;
        height: 14px;
        background: #f8c14a;
        cursor: nwse-resize;
        z-index: 2;
    }
    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
    }
    .right-actions {
        display: flex;
        gap: 8px;
        margin-top: 12px;
    }
    .empty-panel {
        height: 160px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #7c8fa4;
        border: 1px dashed rgba(255, 255, 255, .16);
    }
    .editor-left .el-form-item__label,
    .editor-right .el-form-item__label {
        color: #a9bfd0;
        padding-bottom: 4px;
    }
    .editor-left .el-input-number,
    .editor-right .el-input-number,
    .editor-right .el-select {
        width: 100%;
    }
</style>

<script>
    $(document).ready(function () {
        var REPORT_ID = <?php echo intval($report_id ?? 0); ?>;
        var DEFAULT_CONFIG = <?php echo $default_config; ?>;
        new Vue({
            el: '#app',
            data: {
                form: {
                    report_id: REPORT_ID,
                    title: '我的数据大屏',
                    report_code: '',
                    description: '',
                    status: 1,
                    sort: 0
                },
                config: DEFAULT_CONFIG,
                canvasScale: 0.56,
                selected: null,
                dragType: '',
                moveState: null,
                datasourceList: [],
                palette: [
                    {type: 'text', textMode: 'normal', label: '纯文本', icon: 'el-icon-edit-outline'},
                    {type: 'text', textMode: 'scroll', label: '滚动文本', icon: 'el-icon-d-arrow-right'},
                    {type: 'text', textMode: 'time', label: '当前时间', icon: 'el-icon-time'},
                    {type: 'image', label: '图片', icon: 'el-icon-picture-outline'},
                    {type: 'video', label: '视频', icon: 'el-icon-video-camera'},
                    {type: 'stat', label: '指标卡片', icon: 'el-icon-data-line'},
                    {type: 'bar', label: '柱状图', icon: 'el-icon-s-data'},
                    {type: 'line', label: '折线图', icon: 'el-icon-share'},
                    {type: 'pie', label: '占比图', icon: 'el-icon-pie-chart'},
                    {type: 'gauge', label: '仪表盘', icon: 'el-icon-odometer'},
                    {type: 'table', label: '数据表格', icon: 'el-icon-tickets'}
                ],
                renderTimer: null
            },
            computed: {
                stageStyle: function () {
                    var style = {
                        width: this.config.width + 'px',
                        height: this.config.height + 'px',
                        backgroundColor: this.config.background,
                        transform: 'scale(' + this.canvasScale + ')'
                    };
                    if (this.config.backgroundImage) {
                        style.backgroundImage = 'linear-gradient(rgba(255,255,255,.025) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.025) 1px, transparent 1px), url("' + String(this.config.backgroundImage).replace(/"/g, '\\"') + '")';
                        style.backgroundSize = '42px 42px, 42px 42px, ' + (this.config.backgroundSize || 'cover');
                        style.backgroundPosition = 'left top, left top, center center';
                        style.backgroundRepeat = 'repeat, repeat, no-repeat';
                    }
                    return style;
                },
                selectedDataText: {
                    get: function () {
                        if (!this.selected) {
                            return '';
                        }
                        return JSON.stringify(this.selected.data || {}, null, 2);
                    },
                    set: function (value) {
                        if (!this.selected) {
                            return;
                        }
                        try {
                            this.selected.data = JSON.parse(value || '{}');
                            this.scheduleRender();
                        } catch (e) {
                        }
                    }
                }
            },
            mounted: function () {
                this.config = this.normalizeConfig(this.config);
                this.bindDocumentEvents();
                this.getDatasourceList();
                if (REPORT_ID > 0) {
                    this.loadDetail();
                } else {
                    this.scheduleRender();
                }
            },
            updated: function () {
                this.scheduleRender();
            },
            methods: {
                bindDocumentEvents: function () {
                    var that = this;
                    document.addEventListener('mousemove', function (event) {
                        that.onDocumentMove(event);
                    });
                    document.addEventListener('mouseup', function () {
                        that.moveState = null;
                    });
                },
                loadDetail: function () {
                    var that = this;
                    that.httpGet("{:api_url('/screen/admin.Report/edit')}", {report_id: REPORT_ID, _action: 'getDetail'}, function (res) {
                        if (!res.status) {
                            that.$message.error(res.msg);
                            return;
                        }
                        that.form.report_id = res.data.report_id;
                        that.form.title = res.data.title;
                        that.form.report_code = res.data.report_code;
                        that.form.description = res.data.description || '';
                        that.form.status = Number(res.data.status);
                        that.form.sort = Number(res.data.sort || 0);
                        that.config = that.normalizeConfig(res.data.config || DEFAULT_CONFIG);
                        that.selected = null;
                        that.scheduleRender();
                    });
                },
                normalizeConfig: function (config) {
                    config = config || {};
                    config.width = Number(config.width || 1920);
                    config.height = Number(config.height || 1080);
                    config.background = config.background || '#07111f';
                    config.backgroundImage = config.backgroundImage || '';
                    config.backgroundSize = config.backgroundSize || 'cover';
                    config.components = Array.isArray(config.components) ? config.components : [];
                    config.components.forEach(this.normalizeComponent);
                    return config;
                },
                normalizeComponent: function (component) {
                    component.style = component.style || {};
                    component.data = component.data || {};
                    component.textMode = component.textMode || component.data.mode || 'normal';
                    if (!component.style.color) {
                        component.style.color = '#36d4ff';
                    }
                    if (component.type === 'text') {
                        component.style.fontSize = component.style.fontSize || 32;
                        component.style.align = component.style.align || 'center';
                        component.data.text = component.data.text || component.title || '文本';
                        component.data.format = component.data.format || 'YYYY-MM-DD HH:mm:ss';
                    }
                    if (component.type === 'image') {
                        component.data.url = component.data.url || '';
                    }
                    if (component.type === 'video') {
                        component.data.url = component.data.url || '';
                        if (typeof component.data.autoplay === 'undefined') component.data.autoplay = true;
                        if (typeof component.data.loop === 'undefined') component.data.loop = true;
                        if (typeof component.data.muted === 'undefined') component.data.muted = true;
                        if (typeof component.data.controls === 'undefined') component.data.controls = false;
                    }
                    return component;
                },
                getDatasourceList: function () {
                    var that = this;
                    that.httpGet("{:api_url('/screen/admin.Report/getDatasourceList')}", {}, function (res) {
                        if (res.status) {
                            that.datasourceList = res.data || [];
                        }
                    });
                },
                dragPalette: function (item, event) {
                    this.dragType = item;
                    event.dataTransfer.setData('payload', JSON.stringify(item));
                },
                dropComponent: function (event) {
                    var payload = this.dragType;
                    if (!payload) {
                        try {
                            payload = JSON.parse(event.dataTransfer.getData('payload') || '{}');
                        } catch (e) {
                            payload = {};
                        }
                    }
                    if (!payload.type) {
                        return;
                    }
                    var stage = this.$el.querySelector('.editor-stage');
                    var rect = stage.getBoundingClientRect();
                    var x = Math.round((event.clientX - rect.left) / this.canvasScale);
                    var y = Math.round((event.clientY - rect.top) / this.canvasScale);
                    var component = this.createComponent(payload.type, x, y, payload);
                    this.config.components.push(component);
                    this.selectComponent(component);
                    this.dragType = '';
                },
                createComponent: function (type, x, y, payload) {
                    payload = payload || {};
                    var sample = {
                        items: [
                            {name: 'A', value: 40},
                            {name: 'B', value: 68},
                            {name: 'C', value: 52},
                            {name: 'D', value: 84}
                        ]
                    };
                    var base = {
                        id: type + '_' + Date.now() + '_' + Math.floor(Math.random() * 1000),
                        type: type,
                        title: '新组件',
                        x: Math.max(0, x),
                        y: Math.max(0, y),
                        w: 360,
                        h: 220,
                        source_code: '',
                        textMode: payload.textMode || 'normal',
                        style: {color: '#36d4ff', fontSize: 32, align: 'center'},
                        data: sample
                    };
                    if (type === 'text') {
                        base.title = payload.textMode === 'time' ? '当前时间' : (payload.textMode === 'scroll' ? '滚动公告' : '数据大屏标题');
                        base.w = 460;
                        base.h = 80;
                        base.data = {
                            mode: base.textMode,
                            text: payload.textMode === 'scroll' ? '重要数据持续更新中，请关注最新业务动态' : '数据大屏标题',
                            format: 'YYYY-MM-DD HH:mm:ss'
                        };
                    } else if (type === 'image') {
                        base.title = '图片';
                        base.w = 420;
                        base.h = 240;
                        base.data = {'url': ''};
                    } else if (type === 'video') {
                        base.title = '视频';
                        base.w = 520;
                        base.h = 300;
                        base.data = {'url': '', autoplay: true, loop: true, muted: true, controls: false};
                    } else if (type === 'stat') {
                        base.title = '核心指标';
                        base.w = 320;
                        base.h = 150;
                        base.data = {value: 9862, unit: '次', trend: '+9.6%'};
                    } else if (type === 'table') {
                        base.title = '实时列表';
                        base.w = 560;
                        base.h = 300;
                        base.data = {columns: ['时间', '事件', '状态'], rows: [['09:30', '数据刷新', '正常'], ['10:00', '接口巡检', '正常']]};
                    } else if (type === 'gauge') {
                        base.title = '完成率';
                        base.data = {value: 76};
                    }
                    return base;
                },
                componentStyle: function (component) {
                    return {
                        left: component.x + 'px',
                        top: component.y + 'px',
                        width: component.w + 'px',
                        height: component.h + 'px'
                    };
                },
                selectComponent: function (component) {
                    if (component) {
                        this.normalizeComponent(component);
                    }
                    this.selected = component;
                },
                startMove: function (component, event) {
                    this.selectComponent(component);
                    this.moveState = {
                        mode: 'move',
                        component: component,
                        startX: event.clientX,
                        startY: event.clientY,
                        x: component.x,
                        y: component.y
                    };
                },
                startResize: function (component, event) {
                    this.selectComponent(component);
                    this.moveState = {
                        mode: 'resize',
                        component: component,
                        startX: event.clientX,
                        startY: event.clientY,
                        w: component.w,
                        h: component.h
                    };
                },
                onDocumentMove: function (event) {
                    if (!this.moveState) {
                        return;
                    }
                    var dx = Math.round((event.clientX - this.moveState.startX) / this.canvasScale);
                    var dy = Math.round((event.clientY - this.moveState.startY) / this.canvasScale);
                    var component = this.moveState.component;
                    if (this.moveState.mode === 'move') {
                        component.x = Math.max(0, this.moveState.x + dx);
                        component.y = Math.max(0, this.moveState.y + dy);
                    } else {
                        component.w = Math.max(80, this.moveState.w + dx);
                        component.h = Math.max(60, this.moveState.h + dy);
                    }
                    this.scheduleRender();
                },
                copyComponent: function () {
                    if (!this.selected) {
                        return;
                    }
                    var component = JSON.parse(JSON.stringify(this.selected));
                    component.id = component.type + '_' + Date.now();
                    component.x += 24;
                    component.y += 24;
                    this.config.components.push(component);
                    this.selectComponent(component);
                },
                deleteComponent: function () {
                    if (!this.selected) {
                        return;
                    }
                    var id = this.selected.id;
                    this.config.components = this.config.components.filter(function (item) {
                        return item.id !== id;
                    });
                    this.selected = null;
                },
                scheduleRender: function () {
                    var that = this;
                    clearTimeout(that.renderTimer);
                    that.renderTimer = setTimeout(function () {
                        that.renderComponents();
                    }, 40);
                },
                renderComponents: function () {
                    var that = this;
                    that.$nextTick(function () {
                        var targets = that.$el.querySelectorAll('.screen-render-target');
                        targets.forEach(function (target) {
                            var id = target.getAttribute('data-id');
                            var component = that.config.components.find(function (item) {
                                return item.id === id;
                            });
                            if (component && window.ScreenRenderer) {
                                window.ScreenRenderer.renderComponentContent(target, component);
                            }
                        });
                    });
                },
                save: function (preview) {
                    var that = this;
                    if (!that.form.title) {
                        that.$message.error('请输入大屏名称');
                        return;
                    }
                    that.httpPost("{:api_url('/screen/admin.Report/save')}", {
                        report_id: that.form.report_id,
                        title: that.form.title,
                        report_code: that.form.report_code,
                        description: that.form.description,
                        status: that.form.status,
                        sort: that.form.sort,
                        config: JSON.stringify(that.config)
                    }, function (res) {
                        if (!res.status) {
                            that.$message.error(res.msg);
                            return;
                        }
                        that.form.report_id = res.data.report_id;
                        that.form.report_code = res.data.report_code;
                        that.$message.success('保存成功');
                        if (preview) {
                            window.open("{:api_url('/screen/viewer/index')}?code=" + encodeURIComponent(that.form.report_code));
                        }
                    });
                }
            }
        });
    });
</script>
