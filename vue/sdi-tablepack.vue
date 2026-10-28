<template>
    <div>
    <b-overlay :show="loadingPage">
    <div class="main-box" v-if="isActive">
        <div class="main-box-body">
            <!-- clearfix: .block-title/.filter-block di-float; tanpa ini .ren-table (BFC via overflow) digeser ke kanan selebar judul
                 dan disempitkan (tabel "ber-indentasi" + kolom akhir terpotong) -->
            <div class="block no-bottom pt-3 clearfix">
                <div class="block-header">
                    <div class="float-start">
                        <div class="block-title" >
                            {{ title ? title : instance.split('_').join(' ').toUpperCase()}}
                            <!-- <button v-if="isHitungRekap" @click="hitungRekapKecamatan()" type="button" class="btn btn-sm btn-primary">Rekap Per Wilayah</button> -->
                            <button v-if="isHitungRekap" @click="hitungRekapDataKabupaten()" type="button" class="btn btn-sm btn-primary">Rekap Per Data</button>
                            <button v-if="isHitungRekap" @click="hitungRekapKelurahan()" type="button" class="btn btn-sm btn-primary">Hitung Formula Desa/Kelurahan</button>
                            <button v-if="isHitungRekapKec" @click="hitungRekapDataKecamatan()" type="button" class="btn btn-sm btn-primary">Rekap Per Data</button>
                            <!-- <button v-if="isHitungRekap" @click="hitungRekapKabupaten()" type="button" class="btn btn-sm btn-primary">Hitung Rekap Kabupaten</button> -->
                            <button v-if="isDatasetSnapshot" @click="snapshotDataset()" type="button" class="btn btn-sm btn-primary">Snapshot</button>
                        </div>
                    </div>
                    <div class="float-end filter-block">
                        <ren-search :instance="instance" :is-active="isActive && isSearch" :is-method="hybridSearch" :post-url="postUrl" :fields="hybridSearchFields"></ren-search>
                        <button v-if="filterPanel" type="button" class="btn btn-outline-primary position-relative me-1"
                                @click="openFilterPanel" title="Filter">
                            <i class="bi bi-funnel"></i> Filter
                            <span v-if="filterAktif" class="badge bg-danger ms-1">{{ filterAktif }}</span>
                        </button>
                        <ren-button v-if="showAdd" button-label="Tambah Data" v-show="!readonly && permission.canAdd" :instance="instance"></ren-button>
                    </div>
                </div>
            </div>
            <!-- M9: chip filter aktif (filter bersifat global per elemen → bisa berasal dari halaman lain; jangan tersembunyi) -->
            <div v-if="filterPanel && filterChips.length" class="d-flex flex-wrap align-items-center gap-1 mt-2">
                <span v-for="c in filterChips" :key="c.name" class="badge bg-light text-dark border fw-normal">
                    {{ c.label }}: {{ (c.teks || []).join(', ') }}
                    <a href="#" class="ms-1 text-muted text-decoration-none" title="Hapus filter ini" @click.prevent="hapusChip(c)">&times;</a>
                </span>
                <a href="#" class="small ms-2" @click.prevent="resetSemuaFilter">Reset semua</a>
            </div>
            <div class="ren-table table-responsive mt-3">
                <table :class="isClassTable">
                    <thead style="text-align: center; background: #efefef;" v-if="isFormNotTable">
                        <tr v-if="headers">
                            <th v-for="(val,key) in headers" v-bind:key="`header_${key}`"
                                :colspan="val['colspan']"  
                                :rowspan="val['rowspan']">
                                <center>{{ val['caption'] }}</center>
                            </th>
                            <th v-if="!readonly || approval"></th>
                        </tr>
                        <tr v-if="headers2">
                            <th v-for="(val,key) in headers2" v-bind:key="`header2_${key}`"
                                :colspan="val['colspan']"  
                                :rowspan="val['rowspan']">
                                <center>{{ val['caption'] }}</center>
                            </th>
                            <th v-if="!readonly || approval"></th>
                        </tr>
                        <tr>
                            <th v-if="isCollapsibleRow"></th>
                            <th>No</th>
                            <th style="vertical-align: middle;"  v-if="defaultCheckbox">
                                <b-form-checkbox
                                        v-model="allSelected"
                                        :disabled="headers && headers.length > 0">
                                </b-form-checkbox>
                            </th>
                            <th v-for="key in additionalColumns" v-bind:key="key"
                                @click="sortBy(key)"
                                :class="{ active: sortKey == key }" v-if="!headers && !headers2">{{ $options.filters.level_label(columnName(key)) }}
                                <!-- <span :class="sortOrders[key] > 0 ? 'fa fa-caret-up' : 'fa fa-caret-down'" v-if="!tagUrl && key !== 'download'"></span> -->
                            </th>
                            <th v-for="key in additionalColumns" v-if="headers || headers2" v-bind:key="key">
                                <center>{{ columnName(key) }}</center>
                            </th>
                            <th v-if="checkboxBersama">Induk</th>
                            <th v-if="!readonly && showDe"></th>
                            <th v-if="childComponent">
                            <span v-if="childComponent['type'] === 'checkbox'">
                                {{ $options.filters.capitalize(childComponent['instance']) }}
                            </span>
                            </th>
                            <th v-if="isSetactive || showPrintButton || showXlsButton || showSignedDownload || rowLinks.length"> Aksi </th>
                            <th v-if="approval">Approval</th>
                            <th v-if="isProdusenData"></th>
                            <th v-if="isDashboard"></th>
                            <th v-if="isNewHeaderColumn"></th>
                        </tr>
                    </thead>
                    
                    <tbody v-for="(entry, index) in filteredData" :class="{ 'is-selected': checked[entry['id']] }" v-bind:key="entry.id">
                    <tr :style="isGajiMinus(entry)">
               

                        <td style="text-align:center" v-if="defaultCheckbox">
                            <b-form-checkbox
                                    v-model="checked[entry['id']]"
                                    :value="entry['id']"
                                    @change="checkedRow(entry['id'], entry)"
                                    :disabled="isCheckbox(entry['checkbox']) && !selectable">
                            </b-form-checkbox>
                        </td>
                        <td v-if="isCollapsibleRow" class="text-center">
                            <i class="text-primary"
                                :class="{'fa fa-minus-circle': expandedRows.includes(entry.id),
                                    'fa fa-plus-circle': !expandedRows.includes(entry.id)}"
                               @click="toggleRow(entry.id)"
                               :data-test="`button-collapsible-${entry.id}`">
                            </i>
                        </td>
                        <td style="font-size: 14px; text-align: center;">{{ index + 1 }}</td>
                        <td v-for="(key, i) in columns" v-bind:key="i+1"
                            :class="{
                    'text-center': key ===  'status' || key === 'kode' || key === 'level_label' || key === 'id' || key === 'download' ||asBadges.includes(key)}">

                            <div v-if="isLevelEnd(entry)">
                                <span v-if="key !== 'status'">{{ entry[key] }}</span>
                            </div>
                            <div v-else>
                              <a v-if="recursive && (key === 'nama' || clickableCol.includes(key)) 
                                 && ( entry['nama'] !== 'Riil' && entry['nama'] !== 'riil' && entry['nama'] !== 'Rill' && entry['nama'] !== 'rill' )"
                                 @click="getChildren(entry['id'])"
                                 :class="{'cp text-info': key ===  'nama' || clickableCol.includes(key)}"
                                 :id="`recursive-link-${entry.id}`"
                                 :data-test="`recursive-link-${entry.id}`">{{ entry[key] }}</a>

                              <span v-else-if="recursive === true && key !== 'status' && !asBadges.includes(key)"
                                >{{ entry[key] }}</span>
                                <span v-else-if="!isNaN(parseFloat(entry[key])) && isFinite(entry[key]) && key != 'id'">
                                    {{ formatDecimal(entry[key]) }}
                                </span>
                              <span v-else-if="key !== 'status' && !asBadges.includes(key)" >{{ entry[key] }}</span>

                              <b-tooltip :target="`recursive-link-${entry.id}`" triggers="hover"
                                         v-if="recursive && childrenTooltip" placement="right">
                                Data ini memiliki {{entry['children']}} child(s)
                              </b-tooltip>
                            </div>

                            <!-- if row key == tag -->
                            <b-badge variant="primary"
                                     v-if="entry['tag'] && entry['tag']['field']==key"
                                     :variant="entry['tag']['color']">
                                {{ entry['tag']['caption'] }}
                            </b-badge>

                            <span v-for="(tags,dataset) in taggedData" v-if="isTaggedData">
                            <div class="tags">
                                 <span v-for="tag in tags" v-if="tagUrl==dataset">
                                    <bs4tagged
                                            v-if="tag.source_id == entry.id && key == dataset"
                                            :source_id="parseInt(entry['id'])"
                                            :tagged-data="tag"
                                            :tag-closeable="tagCloseable"
                                            v-bind:key="tag.target_id">
                                    </bs4tagged>
                                </span>

                                <template v-if="tagUrl != dataset">
                                    <span v-for="(tag, tag_i) in tags" v-bind:key="tag_i">
                                        <bs4tagged :source_id="parseInt(entry['id'])" :tagged-data="tag" v-if="tag['source_id'] == entry['id'] && key == dataset"></bs4tagged>
                                    </span>
                                </template>
                            </div>
                            </span>

                            <badges
                                :row="entry"
                                :row-key="key"
                                :is-form-status="isFormStatus"
                                :instance="instance"
                                :parent-id="parent"
                                :post-url="postUrl">     
                            </badges>

                            <column-telaah v-if="isColumnTelaah && key === 'telaah'" :items="entry['detail_telaah']" :get-url="getUrl"></column-telaah>
                        </td>
                        <td style="text-align:center" v-if="checkboxBersama">
                            <checkbox-bersama 
                                :row="entry" 
                                :get-url="getUrl" 
                                :instance="instance"
                                :checkbox-disabled="isCheckboxDisabled">
                            </checkbox-bersama>
                        </td>
                        <td v-if="!readonly && showDe" style="text-align:center" >
                            <b-dropdown id="dropdown-right" right  variant="primary" size="sm"
                                        :data-test="`button-action-${entry.id}`">
                                <template #button-content>
                                    <i class="fa fa-cog"></i>
                                </template>
                                <b-dropdown-item v-if="showEdit" href="#" @click="edit(entry['id'])" :disabled="!permission.canEdit"><i class="fa fa-edit" ></i> Ubah</b-dropdown-item>
                                <b-dropdown-item href="#" @click="del(entry['id'])" v-if="entry['children'] == 0 || !entry['children']" :disabled="!permission.canDelete"><i class="fa fa-trash"></i> Del</b-dropdown-item>
                                <b-dropdown-item href="#" @click="hasChildren(entry['children'])" v-if="entry['children'] > 0" :disabled="!permission.canDelete"><i class="fa fa-trash"></i> Hapus</b-dropdown-item>
                                <b-dropdown-item href="#" @click="setHistoryMetadata(entry)" v-if="isHistoryMetadata"><i class="fa fa-history"></i> History</b-dropdown-item>
                                
                                <b-dropdown-item href="#" @click="setSpasial(entry, 'kombinasi')" v-if="isSpasial && entry['jenis'] == 'Spasial' && entry['jenis_spasial'] == 'kombinasi'"><i class="fa fa-map"></i> Kombinasi</b-dropdown-item>
                                <b-dropdown-item href="#" @click="setSpasial(entry, 'lingkaran')" v-if="isSpasial && entry['jenis'] == 'Spasial' && entry['jenis_spasial'] == 'lingkaran'"><i class="fa fa-map"></i> Lingkaran</b-dropdown-item>
                                <b-dropdown-item href="#" @click="setSpasial(entry, 'tematik')" v-if="isSpasial && entry['jenis'] == 'Spasial' && entry['jenis_spasial'] == 'tematik'"><i class="fa fa-map"></i> Tematik</b-dropdown-item>

                                <b-dropdown-divider v-if="isHistoryTelaah || isToolsSelesai"></b-dropdown-divider>
                                 <b-dropdown-item v-if="entry['status'] == 'aktif' && isToolsSelesai" href="#" @click="setStatusSelesai(entry)"><i class="fa fa-check" ></i> <b>Selesai</b></b-dropdown-item>
                                <b-dropdown-item v-if="isHistoryTelaah" href="#" @click="getRowHistoryTelaah(entry['id'])"><i class="fa fa-calendar"></i><b>History Telaah</b></b-dropdown-item>
                            </b-dropdown>
                        </td>
                        <td v-if="isSetactive">
                            <setactive :id="entry['id']" :status="entry['status']" :post-url="postUrl" :instance="instance"></setactive>
                        </td>
                        <td v-if="childComponent && childComponent['type'] == 'dropdown'">
                            <bs4tagging
                                    :post-url="postUrl"
                                    :is-table2="isTableTagging2"
                                    :get-url="childComponent['instance']"
                                    :source_id="parseInt(entry['id'])"
                                    :instance="instance"
                                    v-if="showTagging(entry['level'],entry['id'])"
                                    :tag-limit="tagLimit"
                                    :tags="tags"
                                    :is-tag-wilayah="isTagWilayah"
                                    v-bind:key="entry.id" :tag-when="tagWhen"></bs4tagging>
                        </td>

                        <td v-if="childComponent && childComponent['type'] === 'checkbox'">
                            <gov2checkbox :post-url="postUrl" :source_id="parseInt(entry['id'])" :instance="instance"
                                         v-if="showTagging(entry['level'],entry['id'])" :tags="tags" :tag-url="tagUrl"
                                         :parent_id="parent" :tag-limit="tagLimit"></gov2checkbox>
                        </td>

                      <td v-if="showPrintButton || showXlsButton || showSignedDownload || rowLinks.length" class="text-center p-0">
                        <!-- row-links: tautan langsung per baris; <li><a> bukan b-dropdown-item karena bv.js mem-prevent klik (btn-download.vue);
                             `right` = menu rata kanan tombol (dropdown-menu-end) supaya tidak melebar keluar tabel di kolom terakhir -->
                        <b-dropdown size="sm" class="m-2" variant="primary" right v-if="rowLinks.length" :data-test="`button-links-${entry.id}`">
                            <template #button-content>
                                <i class="fa fa-link"></i>
                            </template>
                            <template v-for="(lnk, li) in rowLinks" :key="li">
                                <li><a class="dropdown-item" :target="lnk.target || '_blank'" :href="`${getUrl}/${lnk.cmd}/${entry.id}`">
                                    <i class="fa" :class="lnk.icon || 'fa-external-link'"></i>&nbsp;{{ lnk.caption }}
                                </a></li>
                            </template>
                        </b-dropdown>
                        <template v-if="print && Array.isArray(print) && print.length > 0">
                          
                                <b-dropdown size="sm" class="m-2" variant="primary" v-if="print.length > 1">
                                    <template #button-content>
                                        <i class="fa fa-print"></i> Print
                                    </template>

                                    <template v-for="(obj, obji) in print" :key="obji">
                                        <b-dropdown-item target="_blank" :href="`${getUrl}/${obj.hasOwnProperty('cmd') ? obj.cmd : 'print'}/${obj.type}/${entry.id}`">
                                            <i class="fa" :class="obj.hasOwnProperty('icon') ? `${obj.icon}` : 'fa-print'"></i> {{obj.caption}}</b-dropdown-item>
                                    </template>
                                </b-dropdown>
                              <b-badge v-else variant="primary" :href="`${getUrl}/print/${print[0].type}/${entry.id}`"
                                       target="_blank" class="me-1"><i class="fa fa-print"></i> {{ print[0].caption }}</b-badge>
                        </template>
                        <template v-else>
                          <b-badge v-if="showPrintButton" variant="primary" :href="`${getUrl}/print/${entry.id}`" target="_blank">
                            <i class="fa fa-print"></i> Print</b-badge>

                            <b-badge v-if="showXlsButton" variant="success" :href="`${getUrl}/xls/${entry.id}`" target="_blank">
                            <i class="fa fa-file-excel-o"></i> xls</b-badge>
                        </template>

                        <btn-signed-download :get-url="getUrl" :item="entry" v-if="showSignedDownload"></btn-signed-download>
                      </td>

                      <!-- APPROVAL -->
                    <td v-if="approval">
                        <approval
                            :get-url="getUrl"
                            :post-url="postUrl"
                            :item="entry"
                            :instance="instance"
                            :is-type-approval="isTypeApproval">
                        </approval>
                    </td>
                    <!-- END APPROVAL -->
                    
                    <td v-if="isProdusenData">
                        <b-dropdown id="dropdown-right" right  variant="primary" size="sm"
                                    :data-test="`button-action-${entry.id}`">
                            <template #button-content>
                                <i class="fa fa-cog"></i>
                            </template>
                            <b-dropdown-item
                                v-if="isUploadSpasial"
                                :disabled="entry['jenis'] != 'Spasial'"
                                @click="upload(entry)">
                                <i class="fa fa-upload"></i> Upload
                            </b-dropdown-item>
                            <b-dropdown-item
                                :disabled="entry['jenis'] != 'Spasial'"
                                @click="setMap(entry)">
                                <i class="fa fa-map"></i> Map
                            </b-dropdown-item>
                            <b-dropdown-item
                                @click="setHistory(entry)">
                                <i class="fa fa-table"></i> History
                            </b-dropdown-item>
                        </b-dropdown>
                    </td>
                    <td v-if="isDashboard"><a href="#" @click="setDetailDashboard(entry)">Detail</a></td>
                    <td v-if="isDownload">
                            <b-dropdown id="dropdown-right" right  variant="primary" size="sm"
                                        :data-test="`button-action-${entry.id}`">
                                <template #button-content>
                                    <i class="fa fa-cog"></i>
                                </template>
                                <!-- <template v-if="entry['jenis'] == 'Spasial'">
                                    <b-dropdown-item target="_blank" :href="getUrl + '/downloadFileKml/' + entry['id']">
                                        <i class="fa fa-download"></i> Download KML
                                    </b-dropdown-item>
                                </template>
                                <template v-else> -->
                                    <b-dropdown-item target="_blank" :href="'perdataset/downloadFileXls/' + entry['id']">
                                        <i class="fa fa-download"></i> Download XLS
                                    </b-dropdown-item>
                                <!-- </template> -->
                                <b-dropdown-item @click="setDetailPopUp(entry['id'])">
                                    <i class="fa fa-eye"></i> Metadata
                                </b-dropdown-item>
                            </b-dropdown>
                        </td>
                        <td v-if="isCustomToolbox">
                            <b-dropdown id="dropdown-right" right  variant="primary" size="sm"
                                        :data-test="`button-action-${entry.id}`">
                                <template #button-content>
                                    <i class="fa fa-cog"></i>
                                </template>
                                <b-dropdown-item v-if="isDetailPopUp" @click="setDetailPopUp(entry['id'])">
                                    <i class="fa fa-eye"></i> Metadata
                                </b-dropdown-item>
                                <b-dropdown-item v-if="isRekapPerData" @click="setRekapPerData(entry['id'])">
                                    <i class="fa fa-copy"></i> Rekap Semua
                                </b-dropdown-item>
                                <b-dropdown-item v-if="isRekapPerData" @click="setRekapKecamatanPerData(entry['id'])">
                                    <i class="fa fa-copy"></i> Rekap Kecamatan
                                </b-dropdown-item>
                                <b-dropdown-item v-if="isDownloadXls" target="_blank" :href="'perdataset/downloadFileXls/' + entry['id']">
                                    <i class="fa fa-download"></i> Download XLS
                                </b-dropdown-item>
                                <b-dropdown-item v-if="isRollbackData" @click="rollbackData(entry['id'])">
                                    <i class="fa fa-recycle"></i> Pulihkan Data
                                </b-dropdown-item>
                                <b-dropdown-item v-if="isToolboxEwalidata"  @click="dssdPush(entry['id'])" :disabled="!entry['kodeindikator']">
                                    <i class="fa fa-upload"></i> Push
                                </b-dropdown-item>
                                <b-dropdown-item v-if="isToolboxEwalidata" @click="dssdDisable(entry['id'])">
                                    <i class="fa fa-upload"></i> Disable
                                </b-dropdown-item>
                                <b-dropdown-item v-if="isPopUpChatGpt" @click="popUpChatGpt(entry['id'])">
                                    <i class="fa fa-list"></i> Chat
                                </b-dropdown-item>
                                <b-dropdown-item v-if="isDocument" @click="document(entry['id'])">
                                    <i class="fa fa-list"></i> Upsert
                                </b-dropdown-item>
                            </b-dropdown>
                        </td>
                    </tr>
                    <tr v-show="expandedRows.includes(entry.id) && isCollapsibleRow" class="row-detail">
                        <td :colspan="columns.length+2">
                            <b-spinner style="margin-left: 50%;" variant="info" label="Memuat..." v-if="loading && !rowDetails[`i${entry.id}`]"></b-spinner>
<!--                            <bulkcard :row="rowDetails[`i${entry.id}`]" v-if="!loading"></bulkcard>-->
                             <detail_card :row="rowDetails[`i${entry.id}`]" v-if="!loading && isCardDefault">
                             </detail_card>
                             <detail_wilayah :get-url="getUrl" :row="rowDetails[`i${entry.id}`]" v-else-if="!loading && isTypeDetail == 'wilayah'">
                            </detail_wilayah>
                            <detail-wilayah-crud :get-url="getUrl" :row="rowDetails[`i${entry.id}`]" v-else-if="isTypeDetail == 'wilayah-crud' && rowDetails[`i${entry.id}`]">
                           </detail-wilayah-crud>
                        </td>
                    </tr>
                    </tbody>
                    <!-- tfoot -->
                    <tfoot v-if="!isTotal && isFormNotTable" style="text-align: center; background: #efefef; text-transform: uppercase;">
                      <tr>
                            <th v-if="isCollapsibleRow"></th>
                            <th>No</th>
                          <th rowspan="2" style="vertical-align: middle;" v-if="defaultCheckbox">
                              <b-form-checkbox
                                      v-model="allSelected"
                                      :disabled="headers && headers.length > 0">
                              </b-form-checkbox>
                          </th>
                          <th  v-bind:key="key" rowspan="2" style="vertical-align: middle;" v-for="key in additionalColumns"
                              @click="sortBy(key)"
                              :class="{ active: sortKey == key }">{{ columnName(key) }}
                              <!-- <span :class="sortOrders[key] > 0 ? 'fa fa-caret-up' : 'fa fa-caret-down'" v-if="!tagUrl && key !== 'download'"></span> -->
                          </th>
                          <th v-if="checkboxBersama">Induk</th>
                          <th rowspan="2" v-if="!readonly && showDe"></th>
                          <th rowspan="2" v-if="childComponent">
                              <span v-if="childComponent['type'] == 'checkbox'">
                                  {{ $options.filters.capitalize(childComponent['instance']) }}
                              </span>
                          </th>
                          <th v-if="isSetactive || showPrintButton || showXlsButton || showSignedDownload || rowLinks.length">Aksi</th>
                          <th rowspan="2" v-if="approval">Approval</th>
                          <th v-if="isProdusenData"></th>
                        <th v-if="isDashboard"></th>
                        <th v-if="isNewHeaderColumn"></th>
                      </tr>

                    </tfoot>

                    <tfoot v-if="isTotal">
                    <tr>
                        <th class="text-center" :colspan="isTotalCaptionColspan">Total</th>
                        <template v-for="key in isTotal">
                          <th v-if="columns.includes(key)">
                            {{ $options.filters.numberFormat(countTotal(key)) }}
                          </th>
                          <th v-else></th>
                        </template>
<!--                        <th v-for="key in isTotal">-->
<!--                            {{ countTotal(key)}}-->
<!--                        </th>-->
                        <th v-if="!readonly"></th>
                    </tr>
                    </tfoot>
                    <!-- tfoot end-->
                </table>
            </div>

            <div class="row"></div>

            <!-- Footer flex (#11233): per page di kiri, slider scroll mengisi sisa ruang, pagination di kanan. -->
            <div class="table-footer d-flex align-items-center gap-3 flex-wrap">
                <div class="flex-shrink-0">
                    <ren-itemperpage :interval="interval" :instance="instance" v-if="isItemPerPage"></ren-itemperpage>
                </div>
                <div class="d-flex flex-grow-1">
                    <ren-scroll :instance="instance" :is-active="isActive" :scroll-interval="scrollInterval"></ren-scroll>
                </div>
                <div class="flex-shrink-0 ms-auto">
                    <ren-pagination
                        :is-active="isActive"
                        :records="records"
                        :scroll-interval="scrollInterval"
                        :item-per-page="itemPerPage"
                        :instance="instance"
                        v-if="isPagination">
                    </ren-pagination>
                </div>
            </div>
            <detail-pop-up :get-url="getUrl"></detail-pop-up>
            <!-- <b-row>&nbsp;</b-row> -->
        </div>
    </div>
    </b-overlay>
    </div>
</template>
<script>
    module.exports = {
        name: 'sdi-tablepack',
        props: {
            isActive: Boolean,
            getUrl: String,
            urlApproval: String,
            postUrl: String,
            tagUrl: String,
            tagsUrl: Array,
            columns: Array,
            filterKey: String,
            readonly: Boolean,
            recursive: Boolean,
            itemPerPage: Number,
            instance: {
                type: String,
                default: ""
            },
            levelEnd: {},
            instanceTo: {
                type: String,
                default: ""
            },
            childComponent: Object,
            selected: Number,
            tagCloseable: Boolean,
            showTaggingAtLevel: Array,
            tagLimit: Number,
            taggingId: Number,
            tagCaption: String,
            dynColName: {},
            linkOn: {},
            headers: {},
            headers2: {},
            isBordered: Boolean,
            isTotal: Array,
            wideTable: Boolean,
            isCollapsibleRow: Boolean,
            interval: Array,
            scrollInterval: Number,
            showColumnPenelaah: {
                type: Boolean,
                default: true
            },
            isBulkApproval: {
                type: Boolean,
                default: true
            },
            showAdd: {
                type: Boolean,
                default: true
            },
            showEdit: {
                type: Boolean,
                default: true
            },
            showDe: {
                type: Boolean,
                default: true
            },
            showBatal: {
                type: Boolean,
                default: false
            },
            drillup: Boolean,
            isSetactive: {
                type: Boolean,
                default: false
            },
            title: String,
            crudPermission: {
                type: Boolean,
                default: false
            },
            customColumnNames: {
                type: Object,
                default: null
            },
            isItemPerPage: {
                type: Boolean,
                default: true
            },
            isPagination: {
                type: Boolean,
                default: true
            },
            isSearch: {
              type: Boolean,
              default: true
            },
            isTable2: {
              type: Boolean,
              default: false
            },
            clickableCol: {
                type: Array,
                default: function () {
                    return [];
                }
            },
            selectable: {
                type: Boolean,
                default: false
            },
            tagWhen: {
                type: Array,
                default: function () {
                    return []
                }
            },
            childrenTooltip: {
                type: Boolean,
                default: true
            },
            disabledChildren: false,
            isFormNotTable: {
              type: Boolean,
              default: true
            },
            isCardDefault: {
              type: Boolean,
              default: true
            },
            showPrintButton: {
              type: Boolean,
              default: false
            },
            showXlsButton: {
              type: Boolean,
              default: false
            },
            print: {
              type: Array,
              default: function () {
                return []
              }
            },
            // tautan per baris (menu DCAT): [{cmd, caption, icon?, target?}] -> {getUrl}/{cmd}/{entry.id}; kosong = tidak dirender
            rowLinks: {
              type: Array,
              default: function () {
                return []
              }
            },
            defaultCheckbox: {
                type: Boolean,
                default: false
            },
            checkboxBersama: {
                type: Boolean,
                default: false
            },
            checkboxRow: {
                type: Boolean,
                default: false
            },
            isCheckboxDisabled: '',
            isTagWilayah: false,
            disableRowByUnit: false,
            isKementerianId: '',
            isTotalCaptionColspan: {
                type: Number,
                default: 1
            },
            approval: {
              type: Boolean,
              default: false
            },
            showApprovalAtLevels: Array,
            asBadges: {
                type: Array,
                default() {
                    return ['bhhk', 'sesma', 'kepala', 'bapek', 'status', 'telaah', 'action']
                }
            },
            isHistoryTelaah: {
              type: Boolean,
              default: false
            },
            // item "History" di toolbox baris -> modal vue/history-metadata.vue (log perubahan metadata + pulihkan)
            isHistoryMetadata: {
              type: Boolean,
              default: false
            },
            isToolsSelesai: {
              type: Boolean,
              default: false
            },
            filterPresensi: false,
            showSignedDownload: {
                type: Boolean,
                default: false
            },
            hybridSearch: {
                type: Boolean,
                default: false
            },
            hybridSearchFields: {
                type: Array,
                default () {
                    return ['nama']
                }
            },
            isProdusenData: false,
            isFormStatus: false,
            isTableTagging2: false,
            isColumnTelaah: {
              type: Boolean,
              default: false
            },
            isTypeApproval: String,
            // pola M9: filter di sidepanel (json/{mvc}_filter.json); menggantikan filter-search.vue yang sudah dihapus
            filterPanel: {
                type: Boolean,
                default: false
            },
            // null = filter per-instance; string (mis. '') = semua tablepack ber-scope sama berbagi satu filter
            // (halaman multi-instance kab/kec/kel: satu panel, satu sesi)
            filterScope: {
                type: String,
                default: null
            },
            isHitungRekap: false,
            isHitungRekapKec: false,
            isGetData: {
                type: Boolean,
                default: true
            },
            isDashboard: {
                type: Boolean,
                default: false
            },
            isDownload: {
                type: Boolean,
                default: false
            },
            isDownloadXls: {
                type: Boolean,
                default: false
            },
            isRollbackData: {
                type: Boolean,
                default: false
            },
            isToolboxEwalidata: {
                type: Boolean,
                default: false
            },
            isNewHeaderColumn: {
                type: Boolean,
                default: false
            },
            isDatasetSnapshot: {
                type: Boolean,
                default: false
            },
            isSpasial: {
                type: Boolean,
                default: false
            },
            isUploadSpasial: {
                type: Boolean,
                default: true
            },
            isDetailPopUp: {
                type: Boolean,
                default: false
            },
            isTypeDetail: String,
            isRekapPerData: {
                type: Boolean,
                default: false
            },
            isCustomToolbox: {
                type: Boolean,
                default: false
            },
            isPopUpChatGpt: {
              type: Boolean,
              default: false
            },
            isDocument: {
              type: Boolean,
              default: false
            },
        },
        components: {
            'bs4tagging': httpVueLoader('/sdi/vue/_bs4tagging.vue'),
            'bs4tagged': httpVueLoader('/sdi/vue/_bs4tagged.vue'),
            'gov2progress': httpVueLoader('/sdi/vue/_gov2progress.vue'),
            'gov2component': httpVueLoader('/sdi/vue/gov2component.vue'),
            'ren-search': httpVueLoader('/sdi/vue/ren-search.vue'),
            'ren-button': httpVueLoader('/sdi/vue/ren-button.vue'),
            'ren-pagination': httpVueLoader('/sdi/vue/ren-pagination.vue'),
            'ren-itemperpage': httpVueLoader('/sdi/vue/ren-itemperpage.vue'),
            'ren-scroll': httpVueLoader('/sdi/vue/ren-scroll.vue'),
            'badges': httpVueLoader('/sdi/vue/badges.vue'),
            'drillup': httpVueLoader('/sdi/vue/drillup.vue'),
            'detail_card': httpVueLoader('/sdi/vue/detail_card.vue'),
            'detail_wilayah': httpVueLoader('/sdi/vue/detail_wilayah.vue'),
            'detail-wilayah-crud': httpVueLoader('/sdi/vue/detail-wilayah-crud.vue'),
            'detail-pop-up': httpVueLoader('/sdi/vue/detail-pop-up.vue'),
            'card_ppk': httpVueLoader('/sdi/vue/card_ppk.vue'),
            'checkbox-bersama': httpVueLoader('/sdi/vue/checkbox-bersama.vue'),
            'approval': httpVueLoader('/sdi/vue/approval.vue'),
            'column-approved': httpVueLoader('/sdi/vue/column-approved.vue'),
            'column-rejected': httpVueLoader('/sdi/vue/column-rejected.vue'),
            'column-download': httpVueLoader('/sdi/vue/column-download.vue'),
            'column-pelaksana': httpVueLoader('/sdi/vue/column-pelaksana.vue'),
            'column-telaah': httpVueLoader('/sdi/vue/column-telaah.vue'),
            'btn-signed-download': httpVueLoader('/sdi/vue/btn-signed-download.vue')
        },
        data () {
            var sortOrders = {};
            this.columns.forEach(function (key) {
                sortOrders[key] = 1
            });
            return {
                filterAktif: 0,
                filterChips: [],
                loadingPage: false,
                gridData: [],
                records:0,
                sortKey: '',
                sortOrders: sortOrders,
                currentPage: '1',
                scroll: 1,
                parent: 0,
                taggedData: {},
                tags: [],
                checked: {},
                selectedRows: [],
                isFullPage: true,
                tableWidth: 500,
                allSelected: false,
                expandedRows: [],
                rowDetails: {},
                loading: true,
                pendingRequest: {},
                getDataCounter: 0,
                permission: {
                    canAdd: true,
                    canEdit: true,
                    canDelete: true,
                },
                listTelaah: []
            }
        },
        computed: {
            additionalColumns: function() {
                var col=this.columns;
                if (this.tagUrl && this.childComponent['type']=='dropdown') {col.push(this.tagUrl);}
                if (this.tagsUrl) {
                    for (let row in this.tagsUrl) {
                        col.push(this.tagsUrl[row]);
                    }
                }
                return col;
            },
            isTaggedData: function () {
                if (Object.keys(this.taggedData).length > 0) {return true;}
            },
            filteredData: function () {
                var currentPage = this.currentPage || '1'
                var sortKey = this.sortKey
                var filterKey = this.filterKey && this.filterKey.toLowerCase()
                var order = this.sortOrders[sortKey] || 1
                var data = this.gridData
                data=this.paging(data);
                
                if (filterKey) {
                    data = data.filter(function (row) {
                        return Object.keys(row).some(function (key) {
                            return String(row[key]).toLowerCase().indexOf(filterKey) > -1
                        })
                    })
                    data=this.paging(data);
                    this.pagination(data.length);
                    this.gotoPage(1);
                    eventBus.$emit('setCurrentPage',1);
                }
                if (sortKey) {
                    data = data.slice().sort(function (a, b) {
                        a = a[sortKey]
                        b = b[sortKey]
                        if (sortKey == 'id') {
                            return (b - a) * order;
                        } else {
                            return (a === b ? 0 : a > b ? 1 : -1) * order
                        }
                    })
                    data=this.paging(data);
                }
                if (currentPage) {
                    data = data.filter(function (row) {
                        return Object.keys(row).some(function (key) {
                            return String(row['page'])==currentPage
                        })
                    })
                }
                
                return data
            },
            isClassTable:function(){
                if(this.isFormNotTable == true){
                    return "table table-bordered table-hover";
                }else{
                    return "table";
                }
            },
            
        },
        filters: {
            capitalize: function (str) {
                let res = str;
                if (str) {
                    try {
                        res = str.charAt(0).toUpperCase() + str.slice(1)
                    } catch (e) {
                        res = str
                    }
                }
                return res;
            },
          currency: function (angka) {
            const number_string = angka.replace(/[^,\d]/g, '').toString();
            const number = number_string.split(',')[0].replace('.', '');
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(number)
          },
          level_label(str) {
              if (str) {
                const words = str.split('_');
                words.forEach((word, i) => {
                  words[i] = word.toUpperCase();
                })
                return words.join(' ')
              }
              return str;
          },
          numberFormat(str) {
            return new Intl.NumberFormat('id-ID').format(str)
          }
        },
        mounted() {
            this.$nextTick(function() {
                window.addEventListener('resize', this.setTableWidth);
            })
        },
        methods: {
            // pola M9: buka panel filter di sidepanel; hasilnya kembali lewat event gov2filter:applied
            openFilterPanel: function () {
                window.openFilterPanel({url: this.postUrl, instance: this.filterScopeValue(), title: 'Filter'});
            },
            // badge + chip saat halaman dibuka (filter global bisa sudah aktif dari halaman lain)
            loadFilterState: function () {
                if (!this.filterPanel || !this.postUrl) {
                    return;
                }
                axios.get(this.postUrl + '/filterFields', {params: {instance: this.filterScopeValue()}})
                    .then(response => {
                        var d = (response && response.data) || {};
                        this.filterAktif = d.aktif || 0;
                        this.filterChips = Array.isArray(d.chips) ? d.chips : [];
                    })
                    .catch(function () { /* badge/chip hanya pelengkap */ });
            },
            // hapus satu elemen: kirim ulang kondisi lengkap tanpa elemen itu
            hapusChip: function (chip) {
                var nilai = {}, teks = {};
                this.filterChips.forEach(function (c) {
                    if (c.name !== chip.name) {
                        nilai[c.name] = c.nilai;
                        teks[c.name] = c.teks || [];
                    }
                });
                this.kirimFilter({cmd: 'filterApply', data: {instance: this.filterScopeValue(), nilai: nilai, teks: teks}});
            },
            resetSemuaFilter: function () {
                this.kirimFilter({cmd: 'filterResetAll', data: {instance: this.filterScopeValue()}});
            },
            kirimFilter: function (payload) {
                axios.post(this.postUrl, payload)
                    .then(response => {
                        var d = (response && response.data) || {};
                        this.filterAktif = d.aktif || 0;
                        this.filterChips = Array.isArray(d.chips) ? d.chips : [];
                        if (this.isActive) {
                            eventBus.$emit(`refreshData${this.instance}`, -1);
                        }
                    })
                    .catch(err => eventBus.$emit('openNotif', sdiErr(err)));
            },
            filterScopeValue: function () {
                return this.filterScope !== null ? this.filterScope : (this.instance || '');
            },
            onFilterApplied: function (e) {
                var d = (e && e.detail) || {};
                if ((d.instance || '') !== this.filterScopeValue()) {
                    return;
                }
                // tanpa scope bersama, filter milik tablepack ber-url yang sama saja
                if (this.filterScope === null && d.url !== this.postUrl) {
                    return;
                }
                this.filterAktif = d.aktif || 0;
                this.filterChips = Array.isArray(d.chips) ? d.chips : [];
                // tablepack tak aktif (mis. tab kec/kel saat memilih kabupaten) tak perlu query berat
                if (this.isActive) {
                    eventBus.$emit(`refreshData${this.instance}`, -1);
                }
            },
            isCheckbox: function (data) {
                if (this.headers) {
                    return true;
                } else if (data) {
                    return false;
                } else {
                    return true;
                }
            },
            setWideTable: function () {
                if (this.wideTable) {
                    return this.tableWidth + 'px';
                } else {
                    return '100%';
                }
            },
            countTotal: function (key) {
                var total=0;
                this.filteredData.forEach(function (row) {
                    if (row[key]) {
                        let row_ = row[key].toString();
                        if (row_ && row_.endsWith(',00')) {
                            const splitted = row_.split(',')
                            row_ = splitted[0].replace('.', '');
                        }
                        total=parseInt(total)+parseInt(row_);
                    }
                });
                if (!isNaN(total)) {
                    eventBus.$emit('total'+key,total);
                    if (key === 'rp') {
                      return this.formatCurrency(total);
                    }
                    return total;
                } else {
                    eventBus.$emit('total'+key,this.filteredData.length);
                    return this.filteredData.length;
                }
            },
            isHeader: function(data) {
                if (this.headers && data==0) {
                    return 2;
                } else {
                    return 1;
                }
            },
            printLog: function (data) {
                console.log(data);
            },
            checkedRow: function (id=null, row=null) {
                if (id) {
                    if (this.checked.hasOwnProperty(id)) {
                        if (this.checked[id]) {
                            this.checked[id] = id
                            // this.checked[id] = null
                        } else {
                            this.checked[id] = null
                            // this.checked[id] = id
                        }
                    } else {
                        this.checked[id] = id
                    }
                }

                const selected_i = this.selectedRows.findIndex(el => {
                    if (el && row) {
                        if (el.hasOwnProperty('id') && row.hasOwnProperty('id')) {
                            return parseInt(el.id) == parseInt(row.id)
                        }
                    }
                })

                if (row) {
                    if (selected_i > -1) {
                        this.selectedRows.splice(selected_i, 1);
                    } else {
                        this.selectedRows.push(row);
                    }
                }

               
                eventBus.$emit('setChecked',this.checked);
                eventBus.$emit('setCheckedRow', row);
                eventBus.$emit('selected-rows', this.selectedRows);
            },
            resetChecked: function () {
                this.checked=[];
                this.checkedRow();
                this.selectedRows = [];
            },
            reload: function() {
                location.reload();
            },
            loadTags: function(data) {
                this.tags=Array.from(Object.keys(data), k=>data[k]);
            },
            getTags: function (tagUrl) {
                let url; // strict mode loader: tanpa deklarasi -> ReferenceError, daftar tag induk tak pernah terisi
                if (this.childComponent['parent_id']) {
                    url=tagUrl+'/table/1/'+this.childComponent['parent_id'];
                } else {
                    url=tagUrl+'/table/1/-1';
                }
                axios.get(url)
                    .then(response => this.loadTags(response.data))
                    .catch(error => eventBus.$emit('openNotif',sdiErr(error)));
            },
            showLink: function (source_id) {
                var isShow=true;
                if (this.tagsUrl && this.linkOn) {
                    for (let row in this.tagsUrl) {
                        if (this.tagsUrl[row] == this.linkOn['field']) {
                            for (let tags in this.taggedData[this.tagsUrl[row]]) {
                                if (this.taggedData[this.tagsUrl[row]][tags]['source_id']===source_id) {
                                    if (this.linkOn['field']) {
                                        if (this.taggingId == this.taggedData[this.tagsUrl[row]][tags]['target_id']) {
                                            isShow=true;
                                            break;
                                        } else {
                                            isShow=false;
                                        }
                                    } else {
                                        isShow=true;
                                        break;
                                    }
                                } else {
                                    isShow=false;
                                }
                            }
                        } else {
                            isShow=false
                        }
                    }
                } else {
                    isShow=true;
                }
                return isShow;
            },
            columnName: function (data) {
                let newColName=data.split('_').join(' ');
                if (this.dynColName && this.gridData.length > 0 && this.gridData[0]!=='empty') {
                    if (data === this.dynColName['col1']) {
                        newColName = this.gridData[0][this.dynColName['col2']];
                        if (newColName !== "" && typeof newColName !== 'undefined') {
                          newColName=newColName.charAt(0).toUpperCase() + newColName.slice(1);
                        }
                    } else {
                        newColName= newColName.charAt(0).toUpperCase() + newColName.slice(1);
                    }
                } else {
                    newColName = newColName.charAt(0).toUpperCase() + newColName.slice(1);
                }
                if (this.customColumnNames != null) {
                    if (this.customColumnNames.hasOwnProperty(data)) {
                      newColName = this.customColumnNames[data];
                    }
                }
                return newColName;
            },
            showTagging: function (level,source_id) {
                var isShow=true;
                if (this.childComponent) {
                    if (this.showTaggingAtLevel) {
                        if (this.showTaggingAtLevel.includes(parseInt(level))) {
                            isShow=true;
                        } else {
                            isShow=false;
                        }
                    } else if (this.tagsUrl) {
                        for (let row in this.tagsUrl) {
                            for (let tags in this.taggedData[this.tagsUrl[row]]) {
                                if (this.taggedData[this.tagsUrl[row]][tags]['source_id']===source_id) {
                                    if (this.taggingId) {
                                        if (this.taggingId == this.taggedData[this.tagsUrl[row]][tags]['target_id']) {
                                            isShow=true;
                                            break;
                                        } else {
                                            isShow=false;
                                        }
                                    } else {
                                        isShow=true;
                                        break;
                                    }
                                } else {
                                    isShow=false;
                                }
                            }
                        }
                    } else {
                        isShow=true;
                    }
                } else {
                    isShow=false;
                }
                return isShow;
            },
            getTaggedData: function (otherTag) {
                var config = {
                    headers: {
                        'Content-Type': 'application/json',
                        'Cache-Control' : 'no-cache'
                    }
                };
                let url;
                // Parent efektif: di level teratas this.parent = 0/-1 dan server meresolusi -1 lewat
                // {source}_id di sesi (kosong pada sesi baru -> wilayah_parent=0 -> chip kecamatan tak pernah tampil,
                // padahal tabelnya jatuh ke id kabupaten). Baris tabel sudah membawa parent_id -> pakai itu.
                let pid = this.parent;
                if (!(parseInt(pid) > 0) && this.gridData && this.gridData[0] && this.gridData[0].parent_id !== undefined) {
                    pid = this.gridData[0].parent_id;
                }
                if (otherTag) {
                    url=otherTag+'/getTags/'+pid;
                } else {
                    url=this.tagUrl+'/getTags/'+pid;
                }
                axios.get(url,config)
                    .then(response => this.loadTaggedData(response.data,otherTag))
                    .catch(error => this.onGetDataFail(sdiErr(error)));
            },
            loadTaggedData: function(data,otherTag) {
                // {"data":"empty"} (bukan array) -> [] , bukan ['empty','1']
                var _tags=Array.isArray(data) ? data : [];
                var _tagUrl=this.tagUrl;

                if (otherTag) {
                    this.taggedData={};
                    this.taggedData[otherTag]=_tags;
                } else {
                    if (this.taggedData[_tagUrl]) {
                        this.taggedData[_tagUrl]={}
                        this.taggedData[_tagUrl]=Object.assign(this.taggedData[_tagUrl], _tags);
                        var taggedData2=this.taggedData;
                        this.taggedData={};
                        this.taggedData=taggedData2;
                    } else {
                        this.taggedData={};
                        this.taggedData[_tagUrl]=_tags;
                    }
                }
            },
            scrolling: function (data) {
                this.setScroll(data);
                this.getData();
                this.gotoPage(1);
                eventBus.$emit('setCurrentPage',1);
            },
            setParent: function (data) {
                if (data) {
                    this.parent = data;
                    eventBus.$emit('parent'+this.instance,data);
                }
            },
            setScroll: function (data) {
                this.scroll = parseInt(data);
                eventBus.$emit('pageScroll'+this.instance,this.scroll);
            },
            paging: function (data) {
                var page = 1;
                var number = 1;
                for (let field in data) {
                    data[field]['page']=page;
                    var mod = number % this.itemPerPage;
                    if (mod==0) {page++;}
                    number++;
                }
                return data;
            },
            sortBy: function (key) {
                if (!this.tagUrl) {
                    this.sortKey = key;
                    this.sortOrders[key] = this.sortOrders[key] * -1
                }
            },
            gotoPage: function (page) {
                this.currentPage = parseInt(page);
                // console.log("table, pagination instance of " + this.instance)
            },
            errorMessage: function (errors) {
                console.log(errors);
            },
            pagination: function (records) {
                var pagination=[];
                this.records=records;
                pagination['records']=records;
                pagination['itemPerPage']=this.itemPerPage;
                eventBus.$emit('pagination',pagination);
                eventBus.$emit('setRows'+this.instance,this.records);
            },
            webgrid: function(id){
                var url = '/sdi/produsendata/webgrid/' + id;
                window.location.href = url;
            },
            upload: function(row){
                var params = {
                    'data': row,
                    'instance': this.instance
                }

                eventBus.$emit('set-upload-produsen-data', params);
            },
            setMap: function(row){
                var params = {
                    'data': row,
                    'instance': this.instance
                }

                eventBus.$emit('set-map', params);
            },
            setHistory: function(row){
                eventBus.$emit('set-history', row);
            },
            setHistoryMetadata: function(row){
                eventBus.$emit('set-history-metadata', row);
            },
            hitungRekapKabupaten: function(){
                eventBus.$emit('set-hitung-rekap-kabupaten');
            },
            hitungRekapKecamatan: function(){
                eventBus.$emit('set-hitung-rekap-kecamatan');
            },
            hitungRekapKelurahan: function(){
                eventBus.$emit('set-hitung-rekap-kelurahan');
            },
            hitungRekapDataKabupaten: function(){
                eventBus.$emit('set-hitung-rekap-data-kabupaten');
            },
            hitungRekapDataKecamatan: function(){
                eventBus.$emit('set-hitung-rekap-data-kecamatan');
            },
            snapshotDataset: function(){
                eventBus.$emit('set-snapshot');
            },
            setDetailDashboard: function(row){
                eventBus.$emit('setTableModal', row);
            },
            setDetailPopUp: function(row){
                eventBus.$emit('set-detail-pop-up', row);
            },
            setRekapPerData: function(row){
                eventBus.$emit('set-rekap-perdata', row);
            },
            setRekapKecamatanPerData: function(row){
                eventBus.$emit('set-rekap-kecamatan-perdata', row);
            },
            dssdPush: function(id){
                eventBus.$emit('dssd-push', id);
            },
            dssdDisable: function(id){
                eventBus.$emit('dssd-disable', id);
            },
            popUpChatGpt: function(id){
                eventBus.$emit('is-pop-up-chat-gpt', id);
            },
            document: function(id){
                
            },
            setSpasial: function(row, type){
                if(type == 'kombinasi'){
                    eventBus.$emit('set-spasial-kombinasi', row);
                }else if(type == 'lingkaran'){
                    eventBus.$emit('set-spasial-lingkaran', row);
                }else if(type == 'tematik'){
                    eventBus.$emit('set-spasial-tematik', row);
                }
            },
            rollbackData: function(id){
                var msg = "Data akan dipulihkan. Apakah anda yakin ?";
                if (window.confirm(msg)) {
                    axios.get(`${this.getUrl}/rollbackData/` + id)
                    .then(response => {
                        var data = response.data;

                        if(data){
                            eventBus.$emit('openNotif', data);
                            eventBus.$emit("refreshData" + this.instance);
                        }
                    })
                    .catch(err => {
                        eventBus.$emit('openNotif', sdiErr(err));
                    })
                }
            },
            edit: function (id) {
                // axios.get(this.getUrl+'/edit/'+parseInt(id))
                axios.get(this.getUrl+'/edit/'+id)
                    .then(response => {
                        if (response.hasOwnProperty('data')) {
                            if (response.data.hasOwnProperty('class')) {
                                const notification_classes = ['warning', 'danger', 'is-warning', 'is-danger', 'is-info', 'info', 'success', 'is-success'];
                                if (notification_classes.includes(response.data.class)) {
                                    eventBus.$emit('openNotif', response.data)
                                } else {
                                    eventBus.$emit('dataEdit',response.data);
                                    if (this.instance !== "") {
                                        eventBus.$emit('onInstance', this.instance);
                                    }
                                }
                            } else {
                                eventBus.$emit('dataEdit',response.data);
                                if (this.instance !== "") {
                                    eventBus.$emit('onInstance', this.instance);
                                }
                            }
                        } else {
                            const notif = {
                                'class': 'warning',
                                'callback': 'infoSnackbar',
                                'notification': 'Edit data is empty'
                            }
                            eventBus.$emit('openNotif', notif);
                        }
                    })
                    .catch(error => this.onGetDataFail(sdiErr(error)));
            },
            del: function (id) {
                eventBus.$emit('onInstance', this.instance);
                eventBus.$emit('dataDel', id);
            },
            hasChildren: function (data) {
                eventBus.$emit('hasChildren',parseInt(data));
            },
            sayUrl: function (url,listener) {
                let printUrl;
                let linger=url.indexOf('-1');
                let reset=url.indexOf('-2');
                if ( linger>0 || reset>0 ) {
                    printUrl="Invalid";
                } else {
//            printUrl=url.replace(this.instance+'/', "");
                    printUrl=url;
//            printUrl=url.replace(this.getUrl+'/', "");
                }
                if (listener) {
                    eventBus.$emit('printUrl'+listener,printUrl);
                } else {
                    eventBus.$emit('printUrl'+this.instance,printUrl);
                }
            },
            getData: function(id) {
                this.loadingPage = true;
                // const CancelToken = axios.CancelToken;
                let url;
                eventBus.$emit('loadingStart',this.instance);
                this.setParent(id);
                if (this.isTable2) {
                    if (this.parent) {url=this.getUrl+'/table2/'+this.scroll+'/'+this.parent;}
                    else if (this.recursive) {url=this.getUrl+'/table2/'+this.scroll+'/0';}
                    else {url=this.getUrl+'/table2/'+this.scroll+'/0';}
                }
                else {
                    if (this.parent) {url=this.getUrl+'/table/'+this.scroll+'/'+this.parent;}
                    else if (this.recursive) {url=this.getUrl+'/table/'+this.scroll+'/0';}
                    else {url=this.getUrl+'/table/'+this.scroll+'/0';} // /0: trailing slash di-301 Apache -> route {cmd}[/{id}] -> scroll null (500)
                }

                if (this.crudPermission) {
                    this.getCrudPermission(id);
                }
                
                this.sayUrl(url);
                // const requestName = `getData${this.instance}`;

                // if (!this.pendingRequest.hasOwnProperty(requestName))
                // {
                //     axios.get(url, {cancelToken: new CancelToken(c => {
                //             this.pendingRequest[requestName] = c;
                //         })})
                //         .then(response => {
                //             this.loadData(response.data);
                //         })
                //         .catch(error => {
                //             // this time we still do nothing
                //         });
                // } else {
                //     if (this.getDataCounter > 1)
                //     {
                //         this.pendingRequest[requestName]();
                //     }
                // }
                // console.log(url)
                axios.get(url)
                    .then(response => {
                        if(response.data){
                            this.loadData(response.data);
                        }
                    })
                    .catch(error => {
                        eventBus.$emit('openNotif', sdiErr(error));
                        this.loadingPage = false;
                    });
                    
                
            },
            loadData: async function(data) {
                // respons kosong = {"data":"empty","level":"1"} (bukan array): Array.from(...) menghasilkan ['empty','1'] dan
                // paging() lalu menulis 'page' ke string -> TypeError (strict mode SFC). Tabel kosong = gridData [].
                this.gridData = data['data'] === 'empty' ? [] : Array.from(Object.keys(data), k=>data[k]);

                if (data['data'] === 'empty') {
                    this.records=0;
                } else {
                    this.records=this.gridData.length;
                    if (this.tagUrl) {
                        this.getTaggedData();
                    }
                    if (this.tagsUrl) {
                        for (let row in this.tagsUrl) {
                            this.getTaggedData(this.tagsUrl[row]);
                        }
                    }
                }

                if (!this.isTotal) {
                    this.getTotalRecord(this.parent);
                    this.pagination(this.records);
                }else{
                    this.getTotalRecord(this.parent);
                }
                eventBus.$emit('loadingDone',this.instance);
                // const requestName = `getData${this.instance}`;
                // delete this.pendingRequest[requestName];
                // this.getDataCounter++;
                // console.log(data);

                if(this.isColumnTelaah){
                    // await this.loadTelaah(data);
                }

                this.loadingPage = false;
            },
            loadTelaah: async function(list) {
                var payload = {
                    cmd: 'getColumnTelaah',
                    data: list
                };

                await axios.post(this.getUrl, payload)
                .then(response => {
                    var data = response.data;

                    if (data) {
                        this.listTelaah = data;
                    }
                })
                .catch(err => {
                    eventBus.$emit('openNotif', sdiErr(err));
                });
            },
            getTotalRecord: function(id) {
                let url;
                if (this.recursive) {url=this.getUrl+'/count/'+id;}
                else {url=this.getUrl+'/count/0';} // /0: crudHandler::getCount(int) tolak null
                this.sayUrl(url,'count');

                // if (!localStorage[`count_${this.instance}`] || localStorage[`count_${this.instance}`] === 'false') {
                axios.get(url)
                    .then(response => this.onGetTotalRecordDone(response.data))
                    .catch(error => this.onGetDataFail(sdiErr(error)));
                // }
            },
            onGetTotalRecordDone: function(data) {
                eventBus.$emit('setTotalRecord'+this.instance,data);
                eventBus.$emit('loadingDone',this.instance);
                // localStorage[`count_${this.instance}`] = 'true';
            },
            getChildren: function (id) {
                 eventBus.$emit(`searchQuery${this.instance}`, '');
                
                if(this.disabledChildren === true){
                    if(id >= 0){
                        eventBus.$emit('disabledChildren', this.disabledChildren);
                    }else{
                        eventBus.$emit('disabledChildren', false);
                    }
                }

                this.setScroll(1);
                this.getData(id);

                eventBus.$emit('drillup',id);
                eventBus.$emit('refreshPath'+this.instance,id);

                axios.get(this.getUrl+'/children/'+id)
                    .then(response => eventBus.$emit('setLevel',response.data['level']))
                    .catch(error => this.onGetDataFail(sdiErr(error)));
                this.gotoPage(1);
                eventBus.$emit('setCurrentPage',1);

                // this.getDataCounter = 0;
            },
            onGetDataFail: function(data) {
                this.gridData=[];
                eventBus.$emit('loadingDone',this.instance);
                eventBus.$emit('openNotif',data);
            },
            setTableWidth: function  () {
                this.tableWidth=document.documentElement.clientWidth-220;
            },
            toggleRow: function (id) {
                const index = this.expandedRows.indexOf(id);

                let url;
                if (index > -1) {
                    this.expandedRows.splice(index, 1);
                } else {
                    eventBus.$emit(`loadingStart${this.instance}`);
                    this.loading = true;

                    this.expandedRows.push(id);
                    url = this.getUrl + '/detail/' + id;
                    var vm = this;

                    if (!this.rowDetails['i'+id]) {
                        axios.get(url)
                            .then(response => { 
                                if (response) {
                                    if (response.hasOwnProperty('data')) {
                                        if (response.data.hasOwnProperty('class') && response.data.hasOwnProperty('callback')) {
                                            eventBus.$emit('openNotif', response.data);

                                            if (response.data.class === 'danger' || response.data.class === 'warning') {
                                                this.expandedRows.splice(index, 1);
                                            }

                                        } else {
                                            vm.rowDetails['i'+id] = response.data
                                        }
                                    }
                                }
                                vm.loading=false;
                            })
                            .catch(error => {
                                if (error) {
                                    if (error.hasOwnProperty('response')) {
                                        if (error.response.hasOwnProperty('data')) {
                                            if (sdiErr(error).hasOwnProperty('class') && sdiErr(error).hasOwnProperty('callback')) {
                                                eventBus.$emit('openNotif', sdiErr(error));   
                                            }
                                        }
                                    }
                                }

                                this.expandedRows.splice(index, 1);
                                vm.loading=false;
                            });
                    }
                    else {
                        this.loading = false;
                    }
                    eventBus.$emit('loadingDone',this.instance);
                }
            },
            formatDecimal: function (row) {
                const number = Number(row);

                if (!isNaN(number)) {
                    const isDecimal = row.toString().includes('.');

                    if (isDecimal) {
                        return number.toLocaleString('id-ID', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        }).replace('.', ',');
                    } else {
                        return number.toLocaleString('id-ID').replace(',', '.');
                    }
                }

                return row;
            },

            formatInteger: function (inputString) {
                return parseInt(inputString)
            },
            getCrudPermission: function (id=0) {
                if (this.crudPermission)
                {
                    let url = `${this.getUrl}/permission`;
                    if (id > 0) {
                        url = `${url}?id=${id}`;
                    }
                    axios.get(url)
                        .then(res => {
                            if (res) {
                                if (res.hasOwnProperty('data')) {
                                    
                                    if (res.data.hasOwnProperty('class')) {
                                        eventBus.$emit('openNotif', res.data);
                                    }

                                    const permission = res.data;
                                    this.permission.canAdd = permission.canAdd;
                                    this.permission.canEdit = permission.canEdit;
                                    this.permission.canDelete = permission.canDelete;
                                }
                            }
                        })
                        .catch(err => {
                            console.log("Crud permission is active and you doesn't give me the data");
                        })
                }
            },
            formatCurrency: function (angka, prefix='IDR') {
                const number_string = angka.toString().replace(/[^,\d]/g, '').toString();
                const number = number_string.split(',')[0].replace('.', '');
                return new Intl.NumberFormat('id-ID', { style: 'currency', currency: prefix }).format(number)
            },
            isLevelEnd(row) {
                if (row && row.hasOwnProperty('level_label') && this.levelEnd !== "") {
                    if (Array.isArray(this.levelEnd)) {
                        return this.levelEnd.includes(row.level_label);
                    }
                    return row.level_label === this.levelEnd
                }
                return false;
            },
            getRowHistoryTelaah: function (id) {
                eventBus.$emit('getRowHistoryTelaah', id);
            },
            setStatusSelesai: function (row) {
                eventBus.$emit('setStatusSelesai', row);
            },
            setFilterPresensi: function() {
                eventBus.$emit('filter-presensi',0);
            },
            isGajiMinus: function(row){
                var bg = '';
                var total = row.gjpokok - row.total_potongan;
                
                if(total < 0 && row.level_label == 'gaji'){
                    bg = "background-color : rgb(255, 0, 0, 30%);"
                }
                return bg;
            }
        },
        created: function () {
            if(this.isActive && this.isGetData){
                if (this.recursive) {
                    let param = this.selected ? this.selected : -1;
                    this.getData(param);
                } else {
                    this.getData();
                }
            }
            // eventBus.$emit('refreshPath'+this.instance,-1);
            eventBus.$on('changepage' + this.instance, this.gotoPage);
            eventBus.$on('formFail', this.errorMessage);
            eventBus.$on('refreshData'+this.instance, this.getData);
            eventBus.$on('getChildren'+this.instance, this.getChildren);
            // eventBus.$on('getChildren', this.getChildren);
            eventBus.$on('scroll'+this.instance, this.scrolling);
            if (this.tagUrl) {
                this.getTaggedData();
            }
            if (this.tagsUrl) {
                for (let row in this.tagsUrl) {
                    this.getTaggedData(this.tagsUrl[row]);
                }
            }
            if (this.childComponent) {
                this.getTags(this.childComponent['instance']);
            }

            // this.getCrudPermission();
            eventBus.$on('refreshTags'+this.instance, this.getTaggedData);
            eventBus.$on('reload', this.reload);
            eventBus.$on('resetChecked', this.resetChecked);
            this.setTableWidth();
            if (this.filterPanel) {
                window.addEventListener('gov2filter:applied', this.onFilterApplied);
                if (this.isActive) {
                    this.loadFilterState();
                }
            }
        },
        // Vue 3 memanggil beforeUnmount, Vue 2/compat beforeDestroy — keduanya aman (removeEventListener idempoten)
        beforeUnmount: function () {
            window.removeEventListener('gov2filter:applied', this.onFilterApplied);
        },
        beforeDestroy: function () {
            window.removeEventListener('gov2filter:applied', this.onFilterApplied);
        },
        directives: {
            decimal: {
                update: function (el, binding) {
                    el.value = parseFloat(el.value).toFixed(2);
                    binding.value = el.value;
                }
            }
        },
        watch: {
            // tablepack yang baru aktif (mis. level wilayah berganti) memuat badge + chip filternya
            isActive: function (nv) {
                if (nv) {
                    this.loadFilterState();
                }
            },
            allSelected: function () {
                let selected = {};
                if (this.allSelected) {
                    this.filteredData.forEach(function (row) {
                        if (row.checkbox) {
                            selected[row.id]=row.id;
                        }
                    });
                    this.checked = selected;
                } else {
                    this.checked = {}
                }
                this.checkedRow();
            }
        }
    }
</script>

<style scoped>
    .cp {
        cursor: pointer;
    }
    a.text-info:hover {
      text-decoration: none !important;
    }
    td > i.text-primary {
        cursor: pointer;
        font-size: 18px;
    }
    .text-primary {
        color: #17a2b8 !important;
    }
    .row-detail {
        background-color: #f8f8f8;
    }
    tfoot {
        text-transform: uppercase;
        font-size : 14px;
    }

    thead > tr > th {
        font-size : 14px;
    }

    tbody > tr > td {
        font-weight: 500;
    }
    .is-selected {
        background-color: rgba(255, 127, 80, 0.6);
        
    }
    .custom-control-input:checked~.custom-control-label::before {
        color: #fff;
        border-color: darkorange;
        background-color: darkorange;
    }
    .custom-checkbox
    .custom-control-input:checked~
    .custom-control-label::after {
        background-color: darkorange;
    }
    .tags {
        -webkit-box-align: center;
        -ms-flex-align: center;
        align-items: center;
        display: -webkit-box;
        display: -ms-flexbox;
        display: flex;
        -ms-flex-wrap: wrap;
        flex-wrap: wrap;
        -webkit-box-pack: start;
        -ms-flex-pack: start;
        justify-content: flex-start;
    }
    .tags:last-child {
        margin-bottom: -.5rem;
    }
    .tags:last-child {
        margin-bottom: -.5rem;
    }

    .filter-block .form-group .search-icon {
        position: absolute;
        color: #707070;
        right: 8px;
        top: 8px;
    }


</style>
