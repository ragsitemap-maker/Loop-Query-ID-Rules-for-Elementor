# Loop Query ID Rules for Elementor

[English](README.md) | **繁體中文**

**[下載 WordPress 安裝包 · 0.6.6 ZIP](https://github.com/ragsitemap-maker/Loop-Query-ID-Rules-for-Elementor/releases/download/v0.6.6/loop-query-id-rules-for-elementor-0.6.6.zip)**  ·  [版本說明](https://github.com/ragsitemap-maker/Loop-Query-ID-Rules-for-Elementor/releases/tag/v0.6.6)

WordPress 6.0+  ·  PHP 7.4+

更新時保留原本的安裝目錄 `query-id-rules-for-elementor-loop-grid/`

Loop Query ID Rules for Elementor 是一個 WordPress 外掛，讓管理員不必為
每個 Elementor Loop Grid 或 Loop Carousel 維護個別 PHP snippet，也能建立並重複使用伺服器端
Query ID 規則。

每一筆已發布且啟用的規則會註冊一個 Elementor Query ID。規則可以在保留原有
Loop Grid 或 Loop Carousel 查詢條件的前提下，加入 taxonomy、ACF／自訂欄位條件、規則組合、
自訂欄位排序、Polylang 語言隔離，以及空結果顯示控制。

本 repository 用於發布外掛原始碼、說明文件及可安裝版本。
本專案並非 Elementor Ltd. 的官方產品，也未獲其背書。

## 外掛功能

- 從「工具 → Loop Query ID」建立可重複使用的 Query ID。
- 依 taxonomy Term ID 篩選一個或多個 post type。
- 支援 taxonomy 的 `IN`、`AND`、`NOT IN` operator。
- 支援固定 post meta 值，以及從目前頁面或目前 taxonomy archive term 讀取
  ACF／meta 值。
- 支援常用 `WP_Query` meta comparisons 與 serialized ACF array matching。
- 可組合既有規則，表達 `COMMON AND (RULE_A OR RULE_B)`。
- 可依自訂欄位排序，並設定穩定的 fallback order。
- 保留 Elementor Current Query 原有條件，不以外掛規則取代它。
- Polylang 啟用時，可將規則中的 taxonomy term 對應到目前語言。
- 初始 Loop Grid 或 Loop Carousel 最終結果為空時，可隱藏所在的 Nested Tabs 按鈕或指定的
  CSS target。

支援範圍為 Legacy Loop Grid／Loop Carousel（內部名稱 `loop-grid`／`loop-carousel`）的文章查詢，不含 Atomic Collection Loop 或 term 列表來源。Related source 的 fallback 查詢也遵守相同規則及排序。

## 不包含的功能

- 不提供訪客操作的 filter widget、下拉選單、checkbox list 或 AJAX filter UI。
- 不取代 Elementor 原生 Loop Grid 或 Loop Carousel query controls。
- 不自動翻譯任意 ACF 文字值。
- 空結果顯示控制不追蹤後續 AJAX filter、Load More 或分頁狀態。
- 不建立 persistent query cache。

## 系統需求

- WordPress 6.0 以上
- PHP 7.4 以上
- 具備 Loop Grid 或 Loop Carousel widget 的 Elementor Pro
- ACF 為選用相依
- Polylang 為選用相依

Elementor Pro 未啟用時仍可設定規則，但只有 Elementor Pro 執行對應 Loop Grid 或 Loop Carousel
Query ID 時才會套用規則。

## 安裝

1. 從 [GitHub Releases](https://github.com/ragsitemap-maker/Loop-Query-ID-Rules-for-Elementor/releases)
   下載最新可安裝 ZIP。
2. 在 WordPress 後台開啟「外掛 → 安裝外掛 → 上傳外掛」。
3. 上傳 ZIP 並啟用 **Loop Query ID Rules for Elementor**。
4. 前往「工具 → Loop Query ID」。

## 快速開始

1. 前往「工具 → Loop Query ID → Add Query ID Rule」。
2. 輸入容易辨識的規則標題。
3. 產生或輸入 Query ID。
4. 加入需要的 taxonomy 與／或 ACF／自訂欄位條件。
5. 視需要設定規則組合、排序或空結果顯示控制。
6. 啟用並發布規則。
7. 將 Query ID 貼到「Elementor Loop Grid 或 Loop Carousel → Query → Query ID」。

## 規則組合

如果「全部」TAB 需要重用兩個子規則，可以設定為：

```text
TAB_ALL 共用條件 AND (TAB_A 結果 OR TAB_B 結果)
```

所有 TAB 共用的條件直接設定在 `TAB_ALL`，再於 composition panel 選取
`TAB_A` 與 `TAB_B`。最終排序由 parent rule 控制。

只有 taxonomy 或只有 meta 的分支會編譯為對應的 WordPress query 結構；混合
taxonomy 與 meta 的分支則使用 ID-union fallback 與單次 request cache，依 REST 情境區段、目前 post／term 隔離；巢狀 REST 返回後會還原外層情境。

## 空結果顯示控制

新規則預設啟用空結果顯示控制。CSS selector 留空時，會自動隱藏包含該空白
Loop Grid 或 Loop Carousel 的 Elementor Nested Tabs 按鈕；也可以輸入 selector 改為隱藏其他
目標。判斷使用初始 widget 渲染後的最終查詢（含 Related fallback），不重跑查詢；中間查詢與 helper 不會改寫可見性。外掛會短暫
等待含有自動隱藏空結果 TAB 的 Nested Tabs 完成初始化，再啟用同一組完整
WordPress 查詢總數最大的可用 TAB，即使目前 selected TAB 本身不是空集合也會
比較。最大值並列時選 DOM 順序第一個；數量缺漏或有歧義時，若目前 TAB 可用就
維持不動，只有目前 TAB 被隱藏時才退回下一個可用 TAB。readiness retry 有明確
上限：每100ms一次，最多100次或10秒，不留下常駐observer、interval或event listener。

## Polylang

Polylang 啟用時，外掛會保留 Current Query 的目前語言，並可將規則中設定的
taxonomy Term ID 對應到目前語言。規則請儲存 canonical／預設語言 Term ID；
未翻譯的 post type 與 taxonomy 不會被改動。

## 授權

GPL-2.0-or-later

## Nested Tabs 按需渲染（0.6.6）

符合條件的 Nested Tabs 自動按需載入，沒有逐條勾選、總開關或批次設定。既有與新增 Query ID 都自動適用；0.6.0／0.6.1 的舊 lazy 勾選值不再控制行為，也不批次改寫原有規則。每面板須只有一個 direct 文章 Loop，整組共用相同 widget 類型與 Loop Item 模板，使用已啟用的查詢規則及空結果自動隱藏、留空 selector。未知／混合結構、Avoid Duplicates、alternate templates、動態查詢設定，以及後台／編輯器／預覽（含 TranslatePress）／REST／AJAX 均保持原生。一般登入前台與匿名適用相同資格。

初始原生查詢仍計算空結果與 exact total，原生初始首格與現有規則選中的面板先 SSR，只延後其他隱藏面板的卡片 PHP 渲染。零延後時保留原生文件 cache，也不載入 lazy script。有空結果時保留最大總數選取；沒有空結果時保持原生第一 Tab。未載入不會當成零結果。完整頁接續經同頁 GET 保留 page/archive/語言與權限，仍會處理該頁其他區域；不宣稱零初始查詢或固定加速比例。

卡片支援 Heading、Text Editor、Button、Image、Icon、Divider、Spacer 與 containers；Text Editor 腳本／shortcodes、第三方及巢狀 Loop 退回原生。所有群組共用一次完整頁請求，失敗可重試或開啟完整頁面；新載入內容沿原生 Elementor 初始化。停用恢復完整原生渲染，不改站點快取設定。空結果可見性仍不追蹤後續篩選或分頁變更。

快取頁可能使用合併或不同版本的整頁腳本網址，這些差異不會拒收合格的 Loop 回應。回應整頁的腳本不匯入或執行，目標 Loop 內含腳本仍會拒收。

首次 Tab 等待時只顯示動畫，沿用該 Loop 的 Elementor spinner 圖示、顏色與響應式間距，適用 Load More／Infinite Scroll。無原生圖示（含圖示清空、數字分頁與 Carousel）時顯示 CSS 圓環；載入文字保留給讀屏軟體。失敗／重試與無載入器時的完整頁連結仍可見。後續分頁及其 loader 由 Elementor 接手，不變更儲存的圖示設定與分頁模式。

已載入的面板直接顯示，不再次請求或顯示loader。切換共用背景請求，等待超過150ms才顯示提示；較快取得並準備完成的內容直接插入，避免loader閃一下。這不會延後請求或內容，也不把「伺服器有快取檔案」當作「瀏覽器已取得內容」。

首屏繪製後只發一次同網址的完整原生頁 GET，所有群組共用這份回應；切換其他 Tab 直接取用已準備好的 Loop，沿原生初始化。已載入 DOM 與 Load More 保留。不完整回應不存整頁快取；完整回應由 WP Fastest Cache 沿原有訪客排除、寫檔、讀檔與失效政策處理，其原生 preload 也取得完整頁。不新增 cache、queue 或設定，登入 HTML 不跨使用者共用。冷訪仍付出首屏加完整頁的渲染成本，不保證全部 Tab 準備完成的總時間縮短；query string、行動版與其他既有 cache 排除仍有效。
