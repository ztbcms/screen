SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS `cms_screen_report`;
CREATE TABLE `cms_screen_report` (
  `report_id` int(11) unsigned NOT NULL AUTO_INCREMENT COMMENT '大屏ID',
  `report_code` varchar(64) NOT NULL DEFAULT '' COMMENT '大屏编码',
  `title` varchar(128) NOT NULL DEFAULT '' COMMENT '大屏名称',
  `description` varchar(512) NOT NULL DEFAULT '' COMMENT '说明',
  `cover` varchar(255) NOT NULL DEFAULT '' COMMENT '封面',
  `config` mediumtext COMMENT '大屏配置JSON',
  `status` tinyint(1) unsigned NOT NULL DEFAULT '1' COMMENT '状态：0草稿 1发布',
  `sort` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '排序',
  `create_time` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
  `update_time` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`report_id`),
  UNIQUE KEY `uk_report_code` (`report_code`),
  KEY `idx_status` (`status`),
  KEY `idx_sort` (`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='数据大屏报表';

DROP TABLE IF EXISTS `cms_screen_datasource`;
CREATE TABLE `cms_screen_datasource` (
  `source_id` int(11) unsigned NOT NULL AUTO_INCREMENT COMMENT '数据源ID',
  `source_code` varchar(64) NOT NULL DEFAULT '' COMMENT '数据源编码',
  `name` varchar(128) NOT NULL DEFAULT '' COMMENT '数据源名称',
  `source_type` varchar(16) NOT NULL DEFAULT 'mock' COMMENT '类型：mock/json/api',
  `api_url` varchar(512) NOT NULL DEFAULT '' COMMENT '接口地址',
  `request_method` varchar(8) NOT NULL DEFAULT 'GET' COMMENT '请求方式',
  `request_params` text COMMENT '请求参数JSON',
  `response_path` varchar(128) NOT NULL DEFAULT '' COMMENT '响应数据路径',
  `static_data` mediumtext COMMENT '静态数据JSON',
  `refresh_seconds` int(11) unsigned NOT NULL DEFAULT '30' COMMENT '刷新秒数',
  `status` tinyint(1) unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用 1启用',
  `create_time` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
  `update_time` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`source_id`),
  UNIQUE KEY `uk_source_code` (`source_code`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='数据大屏数据源';
