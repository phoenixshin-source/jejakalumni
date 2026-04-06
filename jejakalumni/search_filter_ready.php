<?php
/*
|--------------------------------------------------------------------------
| SNIPPET SEARCH / FILTER - PAKAI DI HALAMAN CARD ATAU LIST
|--------------------------------------------------------------------------
| Bungkus area list dengan data-search-group
| Item yang ingin difilter beri data-search-item
| Input pencarian beri data-search-input
| Select filter beri data-filter-select dan data-filter-key
*/
?>

<div class="search-box" data-search-group>
    <input type="text" data-search-input placeholder="Cari data...">

    <select data-filter-select data-filter-key="jenis">
        <option value="">Semua Jenis</option>
        <option value="bekerja">Bekerja</option>
        <option value="wirausaha">Wirausaha</option>
        <option value="kuliah">Kuliah</option>
        <option value="selesai_kuliah">Selesai Kuliah</option>
    </select>

    <div style="width: 100%; color: var(--muted);">
        Total hasil: <span data-result-count>0</span>
    </div>

    <div class="riw-empty" data-empty-state style="display:none; width:100%;">
        Tidak ada data yang cocok dengan pencarian.
    </div>
</div>

<!-- CONTOH ITEM -->
<article
    class="riw-card"
    data-search-item
    data-jenis="bekerja"
    data-search-text="pt teknologi software developer indonesia"
>
    <div class="riw-card-body">
        <h4>PT Teknologi</h4>
        <p>Software Developer</p>
    </div>
</article>
