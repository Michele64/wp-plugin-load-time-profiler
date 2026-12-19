=== Plugin Load Time Profiler ===
Contributors: michelechesi
Requires at least: 5.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.5
License: GPLv2 or later

测量每个插件的加载时间,并显示登录和后台中时间损耗在哪里。

== Description ==
激活时,插件会把自己移到加载顺序的第一位,并通过 plugin_loaded 钩子测量每个插件的加载耗时(包括引入的 PHP 文件数量)。请求还会被分解为多个阶段(插件之前、plugins_loaded、主题、init、wp_loaded、admin_init、rest)。已存储样本的中位数显示在 工具 → Load Time Profiler 中。其他功能:按插件的钩子测量、OPcache 状态、服务器基准测试(CPU、文件系统、数据库)以及导出为 JSON/CSV。

== Installation ==

1. 从 [GitHub 仓库](https://github.com/Michele64/wp-plugin-load-time-profiler/releases)下载最新的 ZIP
2. 通过 插件 → 安装插件 → 上传插件 上传并启用
3. 在 工具 → Load Time Profiler 中开启测量

更新会通过 GitHub 仓库自动推送。

== Changelog ==

= 1.6.5 =
* 修复：OPcache 状态中包含无法翻译的硬编码德语字符串（「MB von」），内存行现已完全可翻译。
* 将 "Requires at least" 提升至 WordPress 5.3，因为计时器通知使用了 wp_date()（自 WordPress 5.3 起可用）。
* 移除无效代码：mu_plugin_loaded 钩子对常规插件永远不会触发，因此 must-use 插件仅由 "before" 阶段覆盖。
* 移除了一个误入发布 ZIP 的空文件。
* CSV 导出：fputcsv() 现在显式传递 escape 参数（其默认值自 PHP 8.4 起已弃用）。

= 1.6.4 =
* 新增翻译:西班牙语、葡萄牙语(巴西)、荷兰语、波兰语、日语和简体中文(根据站点语言加载)。“查看详情”弹窗现在也会回退到相同语言(例如 de_AT 显示德语文本);“已测试到”更新为 WordPress 7.2。

= 1.6.3 =
* 导出现在会明确应用在结果中所做的选择(请求类型):导出按钮会标明该选择,有说明文字,文件名中也包含请求类型。

= 1.6.2 =
* 英语现为源语言(显示名称:Plugin Load Time Profiler);德语作为翻译 (de_DE) 提供。无法翻译的 OPcache 占位符(“未设置”“空”“无法读取”)现在也可翻译。

= 1.6.1 =
* 新增:首次安装时测量会自动开始(默认计时器为 1 小时)。更新会保留现有设置。

= 1.6.0 =
* 新增:可选择的测量计时器(5/15/30 分钟、1/3/24 小时或不限)。到期后,测量会自动关闭并不再占用资源;后台会显示提示。

更早版本的历史请参阅 [GitHub 提交历史](https://github.com/Michele64/wp-plugin-load-time-profiler/commits/main)。
